<?php

namespace App\Filament\Resources\Academic\StudyPlans;

use App\Enums\StudyPlanStatus;
use App\Exceptions\AcademicException;
use App\Filament\Resources\Academic\StudyPlans\Pages\ListStudyPlans;
use App\Filament\Resources\Academic\StudyPlans\Pages\ViewStudyPlan;
use App\Filament\Resources\Academic\StudyPlans\RelationManagers\ItemsRelationManager;
use App\Models\Academic\StudyPlan;
use App\Models\User;
use App\Services\Academic\StudyPlanService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Admin monitoring resource for student Study Plans (KRS), scoped by study program unit scope.
 */
class StudyPlanResource extends Resource
{
    protected static ?string $model = StudyPlan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.study_plans.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.study_plans.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.study_plans.plural_label');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['student.studyProgram', 'academicPeriod', 'approver']);
        $user = Auth::user();

        if ($user instanceof User && ! $user->hasFullUnitAccess()) {
            $scopedIds = $user->assignedStudyProgramIds();

            $query->whereHas('student', static function (Builder $studentQuery) use ($scopedIds): void {
                $studentQuery->withoutUnitScope()->whereIn('study_program_id', $scopedIds);
            });
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.study_plans.sections.summary'))
                ->columns(2)
                ->schema([
                    TextInput::make('student_nim')
                        ->label(__('admission.applicants.fields.nim'))
                        ->formatStateUsing(static fn (?StudyPlan $record): string => (string) ($record?->student?->nim ?? '-'))
                        ->disabled(),
                    TextInput::make('student_name')
                        ->label(__('admission.applicants.fields.full_name'))
                        ->formatStateUsing(static fn (?StudyPlan $record): string => (string) ($record?->student?->full_name ?? '-'))
                        ->disabled(),
                    TextInput::make('period_name')
                        ->label(__('academic.fields.academic_period'))
                        ->formatStateUsing(static fn (?StudyPlan $record): string => (string) ($record?->academicPeriod?->name ?? '-'))
                        ->disabled(),
                    TextInput::make('total_credits')
                        ->label(__('academic.study_plans.fields.total_credits'))
                        ->disabled(),
                    TextInput::make('max_credits_allowed')
                        ->label(__('academic.study_plans.fields.max_credits_allowed'))
                        ->disabled(),
                    TextInput::make('status')
                        ->label(__('academic.study_plans.fields.status'))
                        ->formatStateUsing(static fn (?StudyPlan $record): string => $record?->status?->getLabel() ?? '-')
                        ->disabled(),
                    Textarea::make('rejection_note')
                        ->label(__('academic.study_plans.fields.rejection_note'))
                        ->columnSpanFull()
                        ->disabled(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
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
                TextColumn::make('student.studyProgram.code')
                    ->label(__('academic.fields.study_program')),
                TextColumn::make('total_credits')
                    ->label(__('academic.study_plans.fields.total_credits'))
                    ->formatStateUsing(static fn (StudyPlan $record): string => sprintf('%d / %d', $record->total_credits, $record->max_credits_allowed)),
                TextColumn::make('status')
                    ->label(__('academic.study_plans.fields.status'))
                    ->badge(),
                TextColumn::make('approver.name')
                    ->label(__('academic.study_plans.fields.approved_by'))
                    ->placeholder('-'),
                TextColumn::make('approved_at')
                    ->label(__('academic.study_plans.fields.approved_at'))
                    ->dateTime()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('academic.fields.academic_period'))
                    ->relationship('academicPeriod', 'name')
                    ->preload(),
                SelectFilter::make('status')
                    ->label(__('academic.study_plans.fields.status'))
                    ->options(StudyPlanStatus::class),
            ])
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
                Action::make('print_krs_pdf')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.actions.print_krs_pdf'))
                    ->label(__('academic.actions.print_krs_pdf'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->visible(static fn (StudyPlan $record): bool => $record->status === StudyPlanStatus::Approved)
                    ->url(static fn (StudyPlan $record): string => route('documents.krs.pdf', ['studyPlan' => $record->getKey()]))
                    ->openUrlInNewTab(),
                Action::make('approve')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.actions.approve_krs'))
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
                Action::make('reject')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.actions.reject_krs'))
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

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudyPlans::route('/'),
            'view' => ViewStudyPlan::route('/{record}'),
        ];
    }
}
