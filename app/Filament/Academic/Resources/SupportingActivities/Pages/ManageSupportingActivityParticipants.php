<?php

namespace App\Filament\Academic\Resources\SupportingActivities\Pages;

use App\Filament\Academic\Resources\SupportingActivities\SupportingActivityResource;
use App\Models\Academic\Student;
use App\Models\Academic\SupportingActivity;
use App\Models\Academic\SupportingActivityParticipant;
use App\Services\Academic\SupportingActivityService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Record Sub-Navigation Tab 2 (Peserta) for SupportingActivityResource ({record}/peserta).
 */
class ManageSupportingActivityParticipants extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = SupportingActivityResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected string $view = 'filament.academic.pages.supporting-activities.manage-participants';

    /**
     * Logic-free Activity Summary Strip payload.
     *
     * @var array<string, string>
     */
    public array $summaryViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('supporting_activity.subnav.participants');
    }

    public function getTitle(): string|Htmlable
    {
        return __('supporting_activity.participants.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('supporting_activity.participants.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('supporting_activity.subnav.participants');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof SupportingActivity && SupportingActivityResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var SupportingActivity $activity */
        $activity = $this->record;
        $this->summaryViewData = app(SupportingActivityService::class)->buildActivitySummaryHeader($activity);
    }

    public function canManage(): bool
    {
        return $this->record instanceof SupportingActivity
            && SupportingActivityResource::canEdit($this->record);
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('supporting_activity.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => SupportingActivityResource::getUrl('index', panel: 'academic')),

            Action::make('addParticipant')
                ->label(__('supporting_activity.actions.add'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(fn (): bool => $this->canManage())
                ->modalHeading(__('supporting_activity.participants.modals.create_heading'))
                ->modalWidth('lg')
                ->modalSubmitActionLabel(__('supporting_activity.actions.save'))
                ->modalCancelActionLabel(__('supporting_activity.actions.cancel'))
                ->schema(fn (): array => $this->participantFormSchema())
                ->action(function (array $data): void {
                    abort_unless($this->canManage(), 403);

                    /** @var SupportingActivity $activity */
                    $activity = $this->record;

                    try {
                        app(SupportingActivityService::class)->saveParticipant($activity, $data);
                    } catch (ValidationException $exception) {
                        $message = collect($exception->errors())->flatten()->first();

                        Notification::make()
                            ->danger()
                            ->title(is_string($message) ? $message : __('supporting_activity.validation.student_required'))
                            ->send();

                        throw $exception;
                    }

                    $this->resetTable();

                    Notification::make()
                        ->success()
                        ->title(__('supporting_activity.participants.notifications.created'))
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        /** @var SupportingActivity $activity */
        $activity = $this->record;
        $periodId = (int) $activity->ref_academic_period_id;

        return $table
            ->query(fn (): Builder => SupportingActivityParticipant::query()
                ->where('supporting_activity_id', (int) $activity->getKey())
                ->with(['student.studyProgram', 'student.semesterStatuses'])
                ->orderByDesc('is_leader')
                ->orderBy('id'))
            ->recordActionsColumnLabel(__('supporting_activity.participants.columns.actions'))
            ->columns([
                TextColumn::make('student.nim')
                    ->label(__('supporting_activity.participants.columns.nim'))
                    ->searchable()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-weight: 600;']),

                TextColumn::make('student.full_name')
                    ->label(__('supporting_activity.participants.columns.student_name'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('cohort_display')
                    ->label(__('supporting_activity.participants.columns.cohort'))
                    ->state(static function (SupportingActivityParticipant $record): string {
                        $student = $record->student;
                        if (! $student instanceof Student) {
                            return '-';
                        }

                        if ($student->cohort_year !== null) {
                            return (string) $student->cohort_year;
                        }

                        $code = (string) ($student->entry_period_code ?? '');

                        return strlen($code) >= 4 ? substr($code, 0, 4) : '-';
                    })
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('semester_display')
                    ->label(__('supporting_activity.participants.columns.semester'))
                    ->state(static function (SupportingActivityParticipant $record) use ($periodId): string {
                        $student = $record->student;
                        if (! $student instanceof Student) {
                            return '-';
                        }

                        return (string) app(SupportingActivityService::class)
                            ->resolveStudentSemesterForPeriod($student, $periodId);
                    })
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('study_program_display')
                    ->label(__('supporting_activity.participants.columns.study_program'))
                    ->state(static fn (SupportingActivityParticipant $record): string => (string) ($record->student?->studyProgram?->formatted_name ?? '-'))
                    ->wrap(),

                IconColumn::make('has_conversion_grade')
                    ->label(__('supporting_activity.participants.columns.has_conversion_grade'))
                    ->state(static function (SupportingActivityParticipant $record) use ($periodId): bool {
                        $student = $record->student;
                        if (! $student instanceof Student) {
                            return false;
                        }

                        return app(SupportingActivityService::class)
                            ->hasConversionGradeForPeriod($student, $periodId);
                    })
                    ->boolean()
                    ->alignCenter(),

                IconColumn::make('is_leader')
                    ->label(__('supporting_activity.participants.columns.is_leader'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->recordActions([
                Action::make('gradeConversion')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-cog-6-tooth')
                    ->label(__('supporting_activity.participants.actions.grade_conversion'))
                    ->tooltip(__('supporting_activity.participants.actions.grade_conversion'))
                    ->visible(static fn (SupportingActivityParticipant $record): bool => $record->student instanceof Student)
                    ->url(static function (SupportingActivityParticipant $record) use ($periodId): string {
                        /** @var Student $student */
                        $student = $record->student;

                        return app(SupportingActivityService::class)
                            ->resolveStudentConversionUrl($student, $periodId);
                    })
                    ->openUrlInNewTab(),

                Action::make('editParticipant')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-pencil-square')
                    ->label(__('supporting_activity.actions.edit'))
                    ->tooltip(__('supporting_activity.actions.edit'))
                    ->visible(fn (): bool => $this->canManage())
                    ->modalHeading(__('supporting_activity.participants.modals.edit_heading'))
                    ->modalWidth('lg')
                    ->modalSubmitActionLabel(__('supporting_activity.actions.save'))
                    ->modalCancelActionLabel(__('supporting_activity.actions.cancel'))
                    ->fillForm(static fn (SupportingActivityParticipant $record): array => [
                        'student_id' => (int) $record->student_id,
                        'is_leader' => (bool) $record->is_leader,
                    ])
                    ->schema(fn (SupportingActivityParticipant $record): array => $this->participantFormSchema($record))
                    ->action(function (SupportingActivityParticipant $record, array $data): void {
                        abort_unless($this->canManage(), 403);

                        /** @var SupportingActivity $activity */
                        $activity = $this->record;

                        try {
                            app(SupportingActivityService::class)->saveParticipant($activity, $data, $record);
                        } catch (ValidationException $exception) {
                            $message = collect($exception->errors())->flatten()->first();

                            Notification::make()
                                ->danger()
                                ->title(is_string($message) ? $message : __('supporting_activity.validation.student_required'))
                                ->send();

                            throw $exception;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('supporting_activity.participants.notifications.updated'))
                            ->send();
                    }),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->label(__('supporting_activity.actions.delete'))
                    ->tooltip(__('supporting_activity.actions.delete'))
                    ->visible(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('supporting_activity.participants.modals.delete_heading'))
                    ->modalDescription(__('supporting_activity.participants.modals.delete_description'))
                    ->modalCancelActionLabel(__('supporting_activity.actions.cancel'))
                    ->successNotificationTitle(__('supporting_activity.participants.notifications.deleted')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('supporting_activity.actions.bulk_delete'))
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalIcon(Heroicon::OutlinedTrash)
                        ->modalCancelActionLabel(__('supporting_activity.actions.cancel'))
                        ->visible(fn (): bool => $this->canManage()),
                ]),
            ])
            ->emptyStateHeading(__('supporting_activity.participants.empty_table'));
    }

    /**
     * Native Filament 5 modal schema for adding or editing a participant.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    private function participantFormSchema(?SupportingActivityParticipant $editing = null): array
    {
        /** @var SupportingActivity $activity */
        $activity = $this->record;

        $excludeIds = SupportingActivityParticipant::query()
            ->where('supporting_activity_id', (int) $activity->getKey())
            ->when($editing instanceof SupportingActivityParticipant, static fn (Builder $q): Builder => $q->whereKeyNot($editing->getKey()))
            ->pluck('student_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        return [
            Select::make('student_id')
                ->label(__('supporting_activity.participants.fields.student'))
                ->placeholder(__('supporting_activity.participants.fields.student_placeholder'))
                ->searchable()
                ->options(static fn (): array => app(SupportingActivityService::class)
                    ->searchStudentOptions(null, 40, $excludeIds))
                ->getSearchResultsUsing(static fn (string $search): array => app(SupportingActivityService::class)
                    ->searchStudentOptions($search, 40, $excludeIds))
                ->getOptionLabelUsing(static fn (mixed $value): ?string => app(SupportingActivityService::class)
                    ->getStudentOptionLabel($value))
                ->native(false)
                ->required(),

            Checkbox::make('is_leader')
                ->label(__('supporting_activity.participants.fields.is_leader'))
                ->default(false),
        ];
    }
}
