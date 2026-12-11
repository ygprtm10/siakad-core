<?php

namespace App\Filament\Lecturer\Pages;

use App\Enums\StudyPlanStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\Lecturer;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\User;
use App\Services\Academic\StudyPlanService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Lecturer portal Academic Advising (PA) page for reviewing, approving, or requesting revisions on advisee KRS.
 */
class AcademicAdvisingPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('academic.lecturer_portal.advising.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.lecturer_portal.advising.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $lecturer = $this->getCurrentLecturer();

                return StudyPlan::query()
                    ->with(['student.studyProgram', 'academicPeriod', 'items.course', 'items.courseClass'])
                    ->whereHas('student', static function (Builder $query) use ($lecturer): void {
                        $query->withoutUnitScope()->where('advisor_lecturer_id', $lecturer?->getKey() ?? 0);
                    })
                    ->orderByDesc('id');
            })
            ->columns([
                TextColumn::make('academicPeriod.code')
                    ->label(__('academic.fields.academic_period'))
                    ->sortable(),
                TextColumn::make('student.nim')
                    ->label(__('admission.applicants.fields.nim'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.full_name')
                    ->label(__('admission.applicants.fields.full_name'))
                    ->searchable(),
                TextColumn::make('total_credits')
                    ->label(__('academic.study_plans.fields.total_credits'))
                    ->formatStateUsing(static fn (StudyPlan $record): string => sprintf('%d / %d SKS', $record->total_credits, $record->max_credits_allowed)),
                TextColumn::make('items_summary')
                    ->label(__('academic.study_plans.relations.items'))
                    ->state(static fn (StudyPlan $record): string => $record->items
                        ->map(static fn (StudyPlanItem $item): string => sprintf(
                            '%s (%s)',
                            $item->course?->code ?? '-',
                            $item->courseClass?->name ?? '-',
                        ))
                        ->implode(', ') ?: '-')
                    ->wrap(),
                TextColumn::make('status')
                    ->label(__('academic.study_plans.fields.status'))
                    ->badge(),
                TextColumn::make('rejection_note')
                    ->label(__('academic.study_plans.fields.rejection_note'))
                    ->placeholder('-')
                    ->limit(50),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('academic.study_plans.fields.status'))
                    ->options(StudyPlanStatus::class),
                SelectFilter::make('academic_period_id')
                    ->label(__('academic.fields.academic_period'))
                    ->relationship('academicPeriod', 'name')
                    ->preload(),
            ])
            ->recordActions([
                Action::make('approve_krs')
                    ->label(__('academic.actions.approve_krs'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(static fn (StudyPlan $record): bool => $record->status === StudyPlanStatus::Submitted)
                    ->requiresConfirmation()
                    ->action(static function (StudyPlan $record): void {
                        try {
                            /** @var User $actor */
                            $actor = Auth::user();
                            app(StudyPlanService::class)->approve($record, $actor);

                            Notification::make()
                                ->title(__('academic.notifications.study_plan_approved'))
                                ->success()
                                ->send();
                        } catch (AcademicException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('reject_krs')
                    ->label(__('academic.actions.reject_krs'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(static fn (StudyPlan $record): bool => $record->status === StudyPlanStatus::Submitted)
                    ->form([
                        Textarea::make('rejection_note')
                            ->label(__('academic.study_plans.fields.rejection_note'))
                            ->required()
                            ->rows(3),
                    ])
                    ->action(static function (StudyPlan $record, array $data): void {
                        try {
                            /** @var User $actor */
                            $actor = Auth::user();
                            app(StudyPlanService::class)->reject($record, $actor, (string) $data['rejection_note']);

                            Notification::make()
                                ->title(__('academic.notifications.study_plan_rejected'))
                                ->warning()
                                ->send();
                        } catch (AcademicException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }

    /**
     * Resolve the currently authenticated lecturer profile.
     */
    private function getCurrentLecturer(): ?Lecturer
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Lecturer::query()
            ->withoutUnitScope()
            ->where('user_id', $user->getKey())
            ->first();
    }
}
