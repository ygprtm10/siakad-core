<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Services\Academic\LectureClassRosterService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;

/**
 * Record Sub-Navigation Page inside LectureClassResource:
 * Peserta Kelas ({record}/peserta-kelas).
 *
 * Displays enrolled students with header + Tambah ActionGroup (Satu Peserta modal &
 * Banyak Peserta page), class-wide Aksi ActionGroup (Generate Kelompok modal), and
 * table toolbarActions BulkActionGroup (Pindah Kelas, Set Kelompok, Batalkan Kelompok, Hapus).
 */
class ManageLectureClassParticipants extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = LectureClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected string $view = 'filament.academic.pages.lecture-classes.manage-lecture-class-participants';

    /**
     * Logic-free hydrated summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.class_participants.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.class_data.class_participants.title');
    }

    public function getSubheading(): ?string
    {
        return __('academic.class_data.class_participants.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_participants.navigation_label');
    }

    /**
     * Authorize access using the parent LectureClassResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof LectureClass) {
            return false;
        }

        return LectureClassResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $this->refreshSummary();
    }

    /**
     * Determine whether the authenticated user can modify class participants.
     */
    public function canManage(): bool
    {
        return $this->record instanceof LectureClass
            && LectureClassResource::canEdit($this->record);
    }

    /**
     * Register all header actions unconditionally and toggle visibility via ->visible(...).
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.class_data.class_participants.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LectureClassResource::getUrl('index')),

            ActionGroup::make([
                Action::make('addSingleParticipant')
                    ->label(__('academic.class_data.class_participants.actions.add_single'))
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->modalHeading(__('academic.class_data.class_participants.add_single_modal.heading'))
                    ->modalWidth('lg')
                    ->modalSubmitActionLabel(__('academic.class_data.class_participants.add_single_modal.submit'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                    ->modalCancelActionLabel(__('academic.class_data.class_participants.actions.cancel'))
                    ->schema([
                        Select::make('student_id')
                            ->label(__('academic.class_data.class_participants.add_single_modal.student_label'))
                            ->placeholder(__('academic.class_data.class_participants.add_single_modal.student_placeholder'))
                            ->searchable()
                            ->native(false)
                            ->options(fn (): array => $this->record instanceof LectureClass
                                ? app(LectureClassRosterService::class)->searchAvailableStudentsForClass($this->record)
                                : [])
                            ->getSearchResultsUsing(fn (string $search): array => $this->record instanceof LectureClass
                                ? app(LectureClassRosterService::class)->searchAvailableStudentsForClass($this->record, $search)
                                : [])
                            ->getOptionLabelUsing(static fn (mixed $value): ?string => app(LectureClassRosterService::class)->getStudentOptionLabel($value))
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        abort_unless($this->canManage(), 403);

                        /** @var LectureClass $class */
                        $class = $this->record;

                        $result = app(LectureClassRosterService::class)->addStudentsToClass(
                            $class,
                            [(int) ($data['student_id'] ?? 0)],
                        );

                        $this->refreshSummary();

                        if ($result['added'] > 0 && $result['skipped_existing'] === 0 && $result['skipped_capacity'] === 0) {
                            Notification::make()
                                ->success()
                                ->title(__('academic.class_data.class_participants.notifications.added_clean', $result))
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->color($result['added'] > 0 ? 'warning' : 'danger')
                            ->title($result['added'] > 0
                                ? __('academic.class_data.class_participants.notifications.added', $result)
                                : __('academic.class_data.class_participants.notifications.none_added', $result))
                            ->send();
                    }),

                Action::make('addMultipleParticipants')
                    ->label(__('academic.class_data.class_participants.actions.add_multiple'))
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->url(fn (): string => LectureClassResource::getUrl('add-participants', ['record' => $this->record])),
            ])
                ->label(__('academic.class_data.class_participants.actions.add_group'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->button()
                ->visible(fn (): bool => $this->canManage()),

            ActionGroup::make([
                Action::make('generateGroups')
                    ->label(__('academic.class_data.class_participants.actions.generate_groups'))
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->modalHeading(__('academic.class_data.class_participants.generate_group_modal.heading'))
                    ->modalWidth('lg')
                    ->modalSubmitActionLabel(__('academic.class_data.class_participants.generate_group_modal.submit'))
                    ->modalSubmitAction(function (Action $action): Action {
                        $allowed = $this->canGenerateGroups();

                        return $action
                            ->color('success')
                            ->icon(Heroicon::OutlinedCheck)
                            ->disabled(! $allowed);
                    })
                    ->modalCancelActionLabel(__('academic.class_data.class_participants.actions.cancel'))
                    ->schema(fn (): array => [
                        Callout::make(__('academic.class_data.class_participants.group_blocked.generate_banner'))
                            ->danger()
                            ->visible(fn (): bool => ! $this->canGenerateGroups()),

                        Select::make('group_count')
                            ->label(__('academic.class_data.class_participants.generate_group_modal.group_count'))
                            ->options(self::groupNumberOptions())
                            ->default(1)
                            ->native(false)
                            ->disabled(fn (): bool => ! $this->canGenerateGroups())
                            ->required(),

                        Select::make('order_by')
                            ->label(__('academic.class_data.class_participants.generate_group_modal.order_by'))
                            ->placeholder(__('academic.class_data.class_participants.generate_group_modal.order_placeholder'))
                            ->options([
                                'nim' => __('academic.class_data.class_participants.generate_group_modal.order_options.nim'),
                                'name' => __('academic.class_data.class_participants.generate_group_modal.order_options.name'),
                                'random' => __('academic.class_data.class_participants.generate_group_modal.order_options.random'),
                            ])
                            ->native(false)
                            ->disabled(fn (): bool => ! $this->canGenerateGroups())
                            ->required(),
                    ])
                    ->action(function (array $data, Action $action): void {
                        abort_unless($this->canManage(), 403);

                        /** @var LectureClass $class */
                        $class = $this->record;

                        try {
                            $result = app(LectureClassRosterService::class)->generateGroups(
                                $class,
                                (int) ($data['group_count'] ?? 1),
                                (string) ($data['order_by'] ?? 'nim'),
                            );
                        } catch (InvalidArgumentException $exception) {
                            Notification::make()
                                ->danger()
                                ->title($exception->getMessage())
                                ->send();

                            $action->halt();

                            return;
                        }

                        $this->refreshSummary();

                        Notification::make()
                            ->success()
                            ->title(__('academic.class_data.class_participants.notifications.groups_generated', $result))
                            ->send();
                    }),
            ])
                ->label(__('academic.class_data.class_participants.actions.actions_group'))
                ->icon(Heroicon::OutlinedWrenchScrewdriver)
                ->color('warning')
                ->button()
                ->visible(fn (): bool => $this->canManage()),
        ];
    }

    /**
     * Native Filament 5 participants table with toolbarActions BulkActionGroup.
     */
    public function table(Table $table): Table
    {
        /** @var LectureClass $class */
        $class = $this->record;
        $meetingCount = max(1, (int) ($class->meeting_count ?: 16));

        return $table
            ->query(fn (): Builder => LectureClassEnrollment::query()
                ->where('lecture_class_id', $class->getKey())
                ->with(['studyProgram', 'student.studyProgram']))
            ->defaultSort('student_nim', 'asc')
            ->columns([
                TextColumn::make('row_number')
                    ->label(__('academic.class_data.class_participants.columns.no'))
                    ->rowIndex()
                    ->alignCenter(),

                TextColumn::make('student_nim')
                    ->label(__('academic.class_data.class_participants.columns.nim'))
                    ->sortable()
                    ->searchable()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-family: monospace; font-weight: 600;']),

                TextColumn::make('student_name')
                    ->label(__('academic.class_data.class_participants.columns.student_name'))
                    ->sortable()
                    ->searchable()
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width: 9rem; max-width: 15rem; white-space: normal; overflow-wrap: break-word;']),

                TextColumn::make('study_program_display')
                    ->label(__('academic.class_data.class_participants.columns.study_program'))
                    ->state(static fn (LectureClassEnrollment $record): string => (string) (
                        $record->studyProgram?->formatted_name
                        ?? $record->student?->studyProgram?->formatted_name
                        ?? '-'
                    ))
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width: 9rem; max-width: 14rem; white-space: normal; overflow-wrap: break-word;']),

                TextColumn::make('entry_year')
                    ->label(__('academic.class_data.class_participants.columns.entry_year'))
                    ->alignCenter()
                    ->placeholder('-')
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('group_number')
                    ->label(__('academic.class_data.class_participants.columns.group'))
                    ->alignCenter()
                    ->badge()
                    ->color('info')
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('krs_status')
                    ->label(__('academic.class_data.class_participants.columns.krs_status'))
                    ->alignCenter()
                    ->badge()
                    ->formatStateUsing(static fn (?string $state): string => $state === LectureClassEnrollment::KRS_STATUS_PENDING
                        ? __('academic.class_data.class_participants.krs_statuses.pending')
                        : __('academic.class_data.class_participants.krs_statuses.approved'))
                    ->color(static fn (?string $state): string => $state === LectureClassEnrollment::KRS_STATUS_PENDING
                        ? 'warning'
                        : 'success')
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('attendance_ratio')
                    ->label(__('academic.class_data.class_participants.columns.attendance'))
                    ->alignCenter()
                    ->state(static fn (LectureClassEnrollment $record): string => sprintf(
                        '%d / %d',
                        (int) $record->attended_sessions_count,
                        $meetingCount,
                    ))
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('attendance_pct')
                    ->label(__('academic.class_data.class_participants.columns.attendance_pct'))
                    ->alignEnd()
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) ($state ?? 0), 2, '.', ''))
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.class_data.class_participants.actions.delete'))
                    ->tooltip(__('academic.class_data.class_participants.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->modalHeading(__('academic.class_data.class_participants.delete_modal.heading'))
                    ->modalDescription(__('academic.class_data.class_participants.delete_modal.description'))
                    ->modalSubmitActionLabel(__('academic.class_data.class_participants.actions.delete'))
                    ->after(function (): void {
                        /** @var LectureClass $owningClass */
                        $owningClass = $this->record;
                        app(LectureClassRosterService::class)->syncEnrolledCount($owningClass);
                        $this->refreshSummary();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('moveClass')
                        ->label(__('academic.class_data.class_participants.actions.move_class'))
                        ->icon(Heroicon::OutlinedArrowsRightLeft)
                        ->modalHeading(__('academic.class_data.class_participants.move_modal.heading'))
                        ->modalWidth('xl')
                        ->modalSubmitActionLabel(__('academic.class_data.class_participants.move_modal.submit'))
                        ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                        ->modalCancelActionLabel(__('academic.class_data.class_participants.move_modal.close'))
                        ->modalCancelAction(static fn (Action $action): Action => $action->color('info'))
                        ->schema([
                            Select::make('target_class_id')
                                ->label(__('academic.class_data.class_participants.move_modal.target_class'))
                                ->placeholder(__('academic.class_data.class_participants.move_modal.target_placeholder'))
                                ->options(fn (): array => $this->record instanceof LectureClass
                                    ? app(LectureClassRosterService::class)->getTargetClassOptionsForMove($this->record)
                                    : [])
                                ->searchable()
                                ->native(false)
                                ->required(),

                            Callout::make(__('academic.class_data.class_participants.move_modal.info_heading'))
                                ->description(new HtmlString(self::buildMoveInfoBulletsHtml()))
                                ->info(),
                        ])
                        ->action(function (Collection $records, array $data, Action $action): void {
                            abort_unless($this->canManage(), 403);

                            /** @var LectureClass $sourceClass */
                            $sourceClass = $this->record;
                            $targetClassId = is_numeric($data['target_class_id'] ?? null)
                                ? (int) $data['target_class_id']
                                : 0;

                            $targetClass = LectureClass::query()
                                ->withoutUnitScope()
                                ->find($targetClassId);

                            if (! $targetClass instanceof LectureClass) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('academic.class_data.class_participants.move_errors.target_not_found'))
                                    ->send();

                                $action->halt();

                                return;
                            }

                            try {
                                $result = app(LectureClassRosterService::class)->moveEnrollmentsToClass(
                                    $sourceClass,
                                    $targetClass,
                                    $records,
                                );
                            } catch (InvalidArgumentException $exception) {
                                Notification::make()
                                    ->danger()
                                    ->title($exception->getMessage())
                                    ->send();

                                $action->halt();

                                return;
                            }

                            $this->refreshSummary();

                            $hasSkipped = $result['skipped_existing'] > 0 || $result['skipped_capacity'] > 0;

                            Notification::make()
                                ->color($result['moved'] > 0 ? ($hasSkipped ? 'warning' : 'success') : 'danger')
                                ->title($hasSkipped
                                    ? __('academic.class_data.class_participants.notifications.moved', $result)
                                    : __('academic.class_data.class_participants.notifications.moved_clean', $result))
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('setGroup')
                        ->label(__('academic.class_data.class_participants.actions.set_group'))
                        ->icon(Heroicon::OutlinedTag)
                        ->modalHeading(__('academic.class_data.class_participants.set_group_modal.heading'))
                        ->modalWidth('md')
                        ->modalSubmitActionLabel(__('academic.class_data.class_participants.set_group_modal.submit'))
                        ->modalSubmitAction(function (Action $action): Action {
                            $allowed = $this->canSetGroups();

                            return $action
                                ->color('success')
                                ->icon(Heroicon::OutlinedCheck)
                                ->disabled(! $allowed);
                        })
                        ->modalCancelActionLabel(__('academic.class_data.class_participants.actions.cancel'))
                        ->schema([
                            Callout::make(__('academic.class_data.class_participants.group_blocked.set_banner'))
                                ->danger()
                                ->visible(fn (): bool => ! $this->canSetGroups()),

                            Select::make('group_number')
                                ->label(__('academic.class_data.class_participants.set_group_modal.group_number'))
                                ->options(self::groupNumberOptions())
                                ->default(1)
                                ->native(false)
                                ->disabled(fn (): bool => ! $this->canSetGroups())
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data, Action $action): void {
                            abort_unless($this->canManage(), 403);

                            /** @var LectureClass $owningClass */
                            $owningClass = $this->record;
                            $groupNumber = (int) ($data['group_number'] ?? 1);

                            try {
                                $count = app(LectureClassRosterService::class)->setGroupForEnrollments(
                                    $owningClass,
                                    $records,
                                    $groupNumber,
                                );
                            } catch (InvalidArgumentException $exception) {
                                Notification::make()
                                    ->danger()
                                    ->title($exception->getMessage())
                                    ->send();

                                $action->halt();

                                return;
                            }

                            Notification::make()
                                ->success()
                                ->title(__('academic.class_data.class_participants.notifications.group_set', [
                                    'group' => $groupNumber,
                                    'count' => $count,
                                ]))
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('unsetGroup')
                        ->label(__('academic.class_data.class_participants.actions.unset_group'))
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalIcon(Heroicon::OutlinedXCircle)
                        ->modalHeading(__('academic.class_data.class_participants.unset_group_modal.heading'))
                        ->modalDescription(__('academic.class_data.class_participants.unset_group_modal.description'))
                        ->modalCancelActionLabel(__('academic.class_data.class_participants.unset_group_modal.cancel'))
                        ->modalSubmitActionLabel(__('academic.class_data.class_participants.unset_group_modal.confirm'))
                        ->action(function (Collection $records, Action $action): void {
                            abort_unless($this->canManage(), 403);

                            /** @var LectureClass $owningClass */
                            $owningClass = $this->record;

                            try {
                                $count = app(LectureClassRosterService::class)->unsetGroups($owningClass, $records);
                            } catch (InvalidArgumentException $exception) {
                                Notification::make()
                                    ->danger()
                                    ->title($exception->getMessage())
                                    ->send();

                                $action->halt();

                                return;
                            }

                            Notification::make()
                                ->success()
                                ->title(__('academic.class_data.class_participants.notifications.group_unset', [
                                    'count' => $count,
                                ]))
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    DeleteBulkAction::make()
                        ->label(__('academic.class_data.class_participants.actions.delete'))
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading(__('academic.class_data.class_participants.delete_modal.bulk_heading'))
                        ->modalDescription(__('academic.class_data.class_participants.delete_modal.bulk_description'))
                        ->modalSubmitActionLabel(__('academic.class_data.class_participants.actions.delete'))
                        ->after(function (): void {
                            /** @var LectureClass $owningClass */
                            $owningClass = $this->record;
                            app(LectureClassRosterService::class)->syncEnrolledCount($owningClass);
                            $this->refreshSummary();
                        }),
                ])
                    ->label(__('academic.class_data.class_participants.actions.selected_actions'))
                    ->visible(fn (): bool => $this->canManage()),
            ])
            ->emptyStateHeading(__('academic.class_data.class_participants.empty.participants'));
    }

    /**
     * Check whether Generate Kelompok is permitted for the current class.
     */
    private function canGenerateGroups(): bool
    {
        if (! $this->record instanceof LectureClass) {
            return false;
        }

        return app(LectureClassRosterService::class)->canModifyGroups($this->record, true)['allowed'];
    }

    /**
     * Check whether Set Kelompok is permitted for the current class.
     */
    private function canSetGroups(): bool
    {
        if (! $this->record instanceof LectureClass) {
            return false;
        }

        return app(LectureClassRosterService::class)->canModifyGroups($this->record, false)['allowed'];
    }

    /**
     * Reload summary strip statistics from the database.
     */
    private function refreshSummary(): void
    {
        /** @var LectureClass $class */
        $class = $this->record;
        $class->refresh();
        $this->record = $class;

        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($class);
    }

    /**
     * Build group number select options 1..10.
     *
     * @return array<int, string>
     */
    private static function groupNumberOptions(): array
    {
        $options = [];

        for ($i = 1; $i <= 10; $i++) {
            $options[$i] = (string) $i;
        }

        return $options;
    }

    /**
     * Build the localized 4-bullet Informasi callout list for Pindahkan Peserta Kelas.
     */
    private static function buildMoveInfoBulletsHtml(): string
    {
        $bullets = [
            __('academic.class_data.class_participants.move_modal.info_bullets.only_ungrouped'),
            __('academic.class_data.class_participants.move_modal.info_bullets.capacity_checked'),
            __('academic.class_data.class_participants.move_modal.info_bullets.attendance_migrated'),
            __('academic.class_data.class_participants.move_modal.info_bullets.count_synced'),
        ];

        $items = array_map(
            static fn (string $text): string => '<li>'.e($text).'</li>',
            $bullets,
        );

        return '<ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.25rem;">'.implode('', $items).'</ul>';
    }
}
