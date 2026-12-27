<?php

namespace App\Filament\Academic\Resources\ShortSemesterParticipants;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\ShortSemesterParticipants\Pages\ListShortSemesterParticipants;
use App\Models\Academic\ShortSemesterParticipant;
use App\Models\Academic\ShortSemesterPeriod;
use App\Models\User;
use App\Services\Academic\ShortSemesterParticipantService;
use App\Services\Academic\ShortSemesterPeriodService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * 4th & final submenu under SIM Akademik Perkuliahan > Semester Pendek:
 * Generate Peserta Kelas Semester Pendek (slug: list-pesertapendek, sort: 4).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (NO Filament Cluster).
 */
class ShortSemesterParticipantResource extends Resource
{
    protected static ?string $model = ShortSemesterParticipant::class;

    protected static ?string $slug = 'list-pesertapendek';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.semester_pendek';
    }

    public static function getNavigationLabel(): string
    {
        return __('short_semester.participants.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('short_semester.participants.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('short_semester.participants.plural_label');
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canViewAny()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canManage(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canCreate()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * @return Builder<ShortSemesterParticipant>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'period',
                'student.studyProgram',
                'student.entryPeriod',
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->selectable()
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('short_semester.participants.search_placeholder'))
            ->recordActionsColumnLabel(__('short_semester.columns.actions'))
            ->columns([
                TextColumn::make('student_display')
                    ->label(__('short_semester.participants.columns.student'))
                    ->state(static fn (ShortSemesterParticipant $record): string => (string) ($record->student?->full_name ?: '-'))
                    ->description(static fn (ShortSemesterParticipant $record): string => (string) ($record->student?->nim ?: '-'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        $like = '%'.trim($search).'%';

                        return $query->whereHas('student', static function (Builder $studentQuery) use ($like): void {
                            $studentQuery->withoutUnitScope()
                                ->where(static function (Builder $inner) use ($like): void {
                                    $inner->where('nim', 'like', $like)
                                        ->orWhere('full_name', 'like', $like);
                                });
                        });
                    })
                    ->wrap(),

                TextColumn::make('study_program_display')
                    ->label(__('short_semester.participants.columns.study_program'))
                    ->state(static fn (ShortSemesterParticipant $record): string => $record->student?->studyProgram?->formatted_name ?: '-')
                    ->wrap(),

                TextColumn::make('offered_credits')
                    ->label(__('short_semester.participants.columns.offered_credits'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('submitted_krs_credits')
                    ->label(__('short_semester.participants.columns.submitted_krs_credits'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('semester_status')
                    ->label(__('short_semester.participants.columns.semester_status'))
                    ->state(static fn (ShortSemesterParticipant $record): string => ShortSemesterParticipantService::semesterStatusLabel($record->semester_status))
                    ->badge()
                    ->color(static fn (ShortSemesterParticipant $record): string => ShortSemesterParticipantService::semesterStatusColor($record->semester_status))
                    ->alignCenter(),

                TextColumn::make('payment_status')
                    ->label(__('short_semester.participants.columns.payment_status'))
                    ->state(static fn (ShortSemesterParticipant $record): string => ShortSemesterParticipantService::paymentStatusLabel($record->payment_status))
                    ->badge()
                    ->color(static fn (ShortSemesterParticipant $record): string => ShortSemesterParticipantService::paymentStatusColor($record->payment_status))
                    ->alignCenter(),

                TextColumn::make('krs_status')
                    ->label(__('short_semester.participants.columns.krs_status'))
                    ->state(static fn (ShortSemesterParticipant $record): string => ShortSemesterParticipantService::krsStatusLabel($record->krs_status))
                    ->badge()
                    ->color(static fn (ShortSemesterParticipant $record): string => ShortSemesterParticipantService::krsStatusColor($record->krs_status))
                    ->alignCenter(),

                TextColumn::make('contact_display')
                    ->label(__('short_semester.participants.columns.contact'))
                    ->state(static function (ShortSemesterParticipant $record): string {
                        $student = $record->student;

                        if ($student === null) {
                            return '-';
                        }

                        return (string) ($student->email ?: ($student->campus_email ?: ($student->personal_email ?: '-')));
                    })
                    ->description(static function (ShortSemesterParticipant $record): string {
                        $student = $record->student;

                        if ($student === null) {
                            return '-';
                        }

                        return (string) ($student->mobile_phone ?: ($student->phone ?: '-'));
                    })
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('short_semester_period_id')
                    ->label(__('short_semester.participants.filters.period'))
                    ->options(static fn (): array => app(ShortSemesterPeriodService::class)->getPeriodFilterOptions())
                    ->default(static fn (): ?int => app(ShortSemesterPeriodService::class)->resolveDefaultPeriodId())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('unit_key')
                    ->label(__('short_semester.participants.filters.unit'))
                    ->options(static fn (): array => app(ShortSemesterParticipantService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(ShortSemesterParticipantService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($unitKey === '') {
                            return $query;
                        }

                        $programIds = app(ShortSemesterParticipantService::class)->resolveLeafStudyProgramIds($unitKey);

                        if ($programIds === []) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query->whereHas('student', static fn (Builder $studentQuery): Builder => $studentQuery
                            ->withoutUnitScope()
                            ->whereIn('study_program_id', $programIds));
                    }),

                SelectFilter::make('entry_period_id')
                    ->label(__('short_semester.participants.filters.entry_period'))
                    ->placeholder(__('short_semester.filters.all'))
                    ->options(static fn (): array => app(ShortSemesterParticipantService::class)->getEntryPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;

                        if (! is_numeric($val) || (int) $val <= 0) {
                            return $query;
                        }

                        return $query->whereHas('student', static fn (Builder $studentQuery): Builder => $studentQuery
                            ->withoutUnitScope()
                            ->where('entry_period_id', (int) $val));
                    }),

                SelectFilter::make('krs_status')
                    ->label(__('short_semester.participants.filters.krs_status'))
                    ->placeholder(__('short_semester.participants.filters.choose_krs_status'))
                    ->options(static fn (): array => ShortSemesterParticipantService::krsStatusOptions())
                    ->native(false),

                SelectFilter::make('payment_status')
                    ->label(__('short_semester.participants.filters.payment_status'))
                    ->placeholder(__('short_semester.participants.filters.choose_payment_status'))
                    ->options(static fn (): array => ShortSemesterParticipantService::paymentStatusOptions())
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->toolbarActions([
                BulkAction::make('generateParticipantsAndStatus')
                    ->label(__('short_semester.participants.actions.generate_participants'))
                    ->icon('heroicon-m-bolt')
                    ->color('success')
                    ->visible(static fn (): bool => self::canManage())
                    ->disabled(static fn (HasTable $livewire): bool => $livewire instanceof ListShortSemesterParticipants
                        ? ! $livewire->isSelectedPeriodActive()
                        : true)
                    ->tooltip(static fn (HasTable $livewire): ?string => $livewire instanceof ListShortSemesterParticipants && ! $livewire->isSelectedPeriodActive()
                        ? __('short_semester.participants.tooltips.select_active_period', [
                            'period' => $livewire->activePeriodLabel,
                        ])
                        : null)
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedBolt)
                    ->modalHeading(__('short_semester.participants.modals.generate.heading'))
                    ->modalDescription(__('short_semester.participants.modals.generate.description'))
                    ->modalCancelActionLabel(__('short_semester.actions.cancel'))
                    ->deselectRecordsAfterCompletion()
                    ->action(static function (Collection $records, HasTable $livewire): void {
                        abort_unless(self::canManage(), 403);

                        $periodId = $livewire instanceof ListShortSemesterParticipants
                            ? $livewire->resolveSelectedPeriodId()
                            : app(ShortSemesterPeriodService::class)->resolveDefaultPeriodId();

                        $period = $periodId !== null
                            ? ShortSemesterPeriod::query()->find($periodId)
                            : null;

                        if (! $period instanceof ShortSemesterPeriod) {
                            Notification::make()
                                ->danger()
                                ->title(__('short_semester.courses.validation.period_required'))
                                ->send();

                            return;
                        }

                        try {
                            $result = app(ShortSemesterParticipantService::class)
                                ->generateClassParticipantsAndSemesterStatus($period, $records);

                            Notification::make()
                                ->color($result['generated'] > 0
                                    ? ($result['skipped'] > 0 ? 'warning' : 'success')
                                    : 'warning')
                                ->title(__('short_semester.participants.notifications.generate_result', [
                                    'generated' => $result['generated'],
                                    'enrollments' => $result['enrollments_created'],
                                    'skipped' => $result['skipped'],
                                ]))
                                ->send();
                        } catch (ValidationException $exception) {
                            $firstError = collect($exception->errors())->flatten()->first();

                            Notification::make()
                                ->danger()
                                ->title(is_string($firstError) && $firstError !== ''
                                    ? $firstError
                                    : $exception->getMessage())
                                ->send();
                        }
                    }),

                BulkAction::make('approveKrs')
                    ->label(__('short_semester.participants.actions.approve_krs'))
                    ->icon('heroicon-m-check-badge')
                    ->color('warning')
                    ->visible(static fn (): bool => self::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedCheckBadge)
                    ->modalHeading(__('short_semester.participants.modals.approve_krs.heading'))
                    ->modalDescription(static function (HasTable $livewire): string {
                        $selectedIds = property_exists($livewire, 'selectedTableRecords') && is_array($livewire->selectedTableRecords)
                            ? $livewire->selectedTableRecords
                            : [];

                        return app(ShortSemesterParticipantService::class)
                            ->formatSelectedStudentNamesForConfirmation($selectedIds);
                    })
                    ->modalCancelActionLabel(__('short_semester.actions.cancel'))
                    ->deselectRecordsAfterCompletion()
                    ->action(static function (Collection $records): void {
                        abort_unless(self::canManage(), 403);

                        $result = app(ShortSemesterParticipantService::class)->approveKrsForParticipants(
                            $records,
                            Auth::id() !== null ? (int) Auth::id() : null,
                        );

                        $notification = Notification::make()
                            ->color($result['approved'] > 0
                                ? ($result['skipped'] > 0 ? 'warning' : 'success')
                                : 'warning')
                            ->title(__('short_semester.participants.notifications.approve_krs_result', [
                                'approved' => $result['approved'],
                                'skipped' => $result['skipped'],
                            ]));

                        if ($result['skipped'] > 0) {
                            $notification->body(__('short_semester.participants.notifications.approve_krs_skipped_hint'));
                        }

                        $notification->send();
                    }),
            ])
            ->recordActions([
                Action::make('detail')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('short_semester.actions.detail'))
                    ->modalHeading(__('short_semester.participants.modals.detail.heading'))
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('short_semester.actions.close'))
                    ->modalContent(static fn (ShortSemesterParticipant $record): View => view(
                        'filament.academic.components.short-semester-participant-detail-modal',
                        [
                            'detail' => app(ShortSemesterParticipantService::class)
                                ->buildParticipantDetailViewData($record),
                        ],
                    )),
            ])
            ->emptyStateHeading(__('short_semester.participants.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShortSemesterParticipants::route('/'),
        ];
    }
}
