<?php

namespace App\Filament\Academic\Resources\StudyLeaveApprovals;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudyLeaveApprovals\Pages\ListStudyLeaveApprovals;
use App\Models\Academic\StudentStudyLeave;
use App\Models\User;
use App\Services\Academic\SemesterStatusService;
use App\Services\Academic\StudentAcademicRecordsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Administrasi > Berhenti Studi
 * (slug: set-berhentistudi).
 *
 * Reuses student_study_leaves and StudentAcademicRecordsService::updateStudyLeaveApproval()
 * so approving a request automatically synchronizes student_semester_statuses.status.
 */
class StudyLeaveApprovalResource extends Resource
{
    protected static ?string $model = StudentStudyLeave::class;

    protected static ?string $slug = 'set-berhentistudi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPauseCircle;

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.administrasi';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.administrasi.study_leave_approval.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.administrasi.study_leave_approval.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.administrasi.study_leave_approval.plural_label');
    }

    public static function canCreate(): bool
    {
        return false;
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

    /**
     * @return Builder<StudentStudyLeave>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['student.studyProgram', 'academicPeriod', 'reviewer']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('student_identity')
                    ->label(__('academic.administrasi.study_leave_approval.columns.student'))
                    ->state(static fn (StudentStudyLeave $record): string => sprintf(
                        '%s - %s',
                        (string) ($record->student?->nim ?? '-'),
                        (string) ($record->student?->full_name ?? '-'),
                    ))
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->whereHas('student', static function (Builder $q) use ($like): void {
                                $q->withoutUnitScope()
                                    ->where(static function (Builder $inner) use ($like): void {
                                        $inner->where('nim', 'like', $like)
                                            ->orWhere('full_name', 'like', $like);
                                    });
                            });
                        },
                    )
                    ->wrap(),

                TextColumn::make('academicPeriod.name')
                    ->label(__('academic.administrasi.study_leave_approval.columns.period'))
                    ->placeholder('-')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('requested_status')
                    ->label(__('academic.administrasi.study_leave_approval.columns.requested_type'))
                    ->formatStateUsing(static fn (mixed $state): string => self::requestedStatusLabel((string) $state))
                    ->wrap(),

                TextColumn::make('current_academic_status')
                    ->label(__('academic.administrasi.study_leave_approval.columns.academic_status'))
                    ->formatStateUsing(static function (mixed $state): string {
                        $options = SemesterStatusService::semesterStatusOptions();

                        return $options[(string) $state] ?? (filled($state) ? (string) $state : '-');
                    })
                    ->alignCenter(),

                TextColumn::make('approval_status')
                    ->label(__('academic.administrasi.study_leave_approval.columns.status'))
                    ->formatStateUsing(static fn (mixed $state): string => __('academic.administrasi.study_leave_approval.statuses.'.(string) $state))
                    ->badge()
                    ->color(static fn (mixed $state): string => match ((string) $state) {
                        StudentStudyLeave::APPROVAL_APPROVED => 'success',
                        StudentStudyLeave::APPROVAL_REJECTED => 'danger',
                        StudentStudyLeave::APPROVAL_CANCELLED => 'gray',
                        default => 'warning',
                    })
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('academic.administrasi.study_leave_approval.filters.period'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(SemesterStatusService::class)->resolveDefaultAcademicPeriodId())
                    ->placeholder(__('academic.administrasi.study_leave_approval.filters.all_periods'))
                    ->searchable()
                    ->native(false),

                SelectFilter::make('unit_filter')
                    ->label(__('academic.administrasi.study_leave_approval.filters.study_program'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(SemesterStatusService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) && trim($data['value']) !== ''
                            ? trim($data['value'])
                            : app(SemesterStatusService::class)->resolveDefaultUnitKey();

                        $programIds = app(SemesterStatusService::class)->resolveLeafStudyProgramIds($unitKey);

                        if ($programIds === []) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query->whereHas('student', static fn (Builder $q): Builder => $q
                            ->withoutUnitScope()
                            ->whereIn('study_program_id', $programIds));
                    }),

                SelectFilter::make('approval_status')
                    ->label(__('academic.administrasi.study_leave_approval.filters.status'))
                    ->options(static fn (): array => [
                        StudentStudyLeave::APPROVAL_PENDING => __('academic.administrasi.study_leave_approval.statuses.pending'),
                        StudentStudyLeave::APPROVAL_APPROVED => __('academic.administrasi.study_leave_approval.statuses.approved'),
                        StudentStudyLeave::APPROVAL_REJECTED => __('academic.administrasi.study_leave_approval.statuses.rejected'),
                        StudentStudyLeave::APPROVAL_CANCELLED => __('academic.administrasi.study_leave_approval.statuses.cancelled'),
                    ])
                    ->placeholder(__('academic.administrasi.study_leave_approval.filters.all_statuses'))
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->recordActions([
                // 1. Cyan Eye: Detail read-only modal
                Action::make('detail')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.administrasi.study_leave_approval.actions.detail'))
                    ->tooltip(__('academic.administrasi.study_leave_approval.actions.detail'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->modalHeading(__('academic.administrasi.study_leave_approval.modals.detail.heading'))
                    ->modalWidth('xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('academic.administrasi.study_leave_approval.actions.close'))
                    ->infolist(static fn (StudentStudyLeave $record): array => [
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextEntry::make('student_label')
                                    ->label(__('academic.administrasi.study_leave_approval.columns.student'))
                                    ->state(sprintf(
                                        '%s - %s',
                                        (string) ($record->student?->nim ?? '-'),
                                        (string) ($record->student?->full_name ?? '-'),
                                    ))
                                    ->weight('bold'),

                                TextEntry::make('study_program_label')
                                    ->label(__('academic.administrasi.study_leave_approval.filters.study_program'))
                                    ->state(self::formatStudyProgram($record)),

                                TextEntry::make('period_label')
                                    ->label(__('academic.administrasi.study_leave_approval.columns.period'))
                                    ->state((string) ($record->academicPeriod?->name ?: '-')),

                                TextEntry::make('requested_status_label')
                                    ->label(__('academic.administrasi.study_leave_approval.columns.requested_type'))
                                    ->state(self::requestedStatusLabel((string) $record->requested_status)),

                                TextEntry::make('academic_status_label')
                                    ->label(__('academic.administrasi.study_leave_approval.columns.academic_status'))
                                    ->state(SemesterStatusService::semesterStatusOptions()[(string) $record->current_academic_status] ?? (string) $record->current_academic_status),

                                TextEntry::make('requested_at_label')
                                    ->label(__('academic.administrasi.study_leave_approval.modals.detail.requested_at'))
                                    ->state($record->requested_at !== null
                                        ? $record->requested_at->locale(app()->getLocale())->translatedFormat('d M Y')
                                        : '-'),

                                TextEntry::make('approval_status_label')
                                    ->label(__('academic.administrasi.study_leave_approval.columns.status'))
                                    ->state(__('academic.administrasi.study_leave_approval.statuses.'.(string) $record->approval_status))
                                    ->badge()
                                    ->color(match ((string) $record->approval_status) {
                                        StudentStudyLeave::APPROVAL_APPROVED => 'success',
                                        StudentStudyLeave::APPROVAL_REJECTED => 'danger',
                                        StudentStudyLeave::APPROVAL_CANCELLED => 'gray',
                                        default => 'warning',
                                    }),

                                TextEntry::make('reviewer_label')
                                    ->label(__('academic.administrasi.study_leave_approval.modals.detail.reviewed_by'))
                                    ->state($record->reviewer !== null
                                        ? sprintf(
                                            '%s (%s)',
                                            (string) $record->reviewer->name,
                                            $record->reviewed_at !== null
                                                ? $record->reviewed_at->locale(app()->getLocale())->translatedFormat('d M Y H:i')
                                                : '-',
                                        )
                                        : '-'),
                            ]),

                        TextEntry::make('reason_text')
                            ->label(__('academic.administrasi.study_leave_approval.modals.detail.reason'))
                            ->state(filled($record->reason) ? (string) $record->reason : '-')
                            ->columnSpanFull(),

                        TextEntry::make('attachment_link')
                            ->label(__('academic.administrasi.study_leave_approval.modals.detail.attachment'))
                            ->state(static function () use ($record): string {
                                $url = self::resolveAttachmentUrl($record);

                                return $url !== null
                                    ? __('academic.administrasi.study_leave_approval.modals.detail.download_attachment')
                                    : '-';
                            })
                            ->url(static fn (): ?string => self::resolveAttachmentUrl($record), shouldOpenInNewTab: true)
                            ->color(static fn (): string => self::resolveAttachmentUrl($record) !== null ? 'primary' : 'gray')
                            ->columnSpanFull(),
                    ]),

                // 2. Green Check: Setujui
                Action::make('approve')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.administrasi.study_leave_approval.actions.approve'))
                    ->tooltip(__('academic.administrasi.study_leave_approval.actions.approve'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(static fn (StudentStudyLeave $record): bool => self::canManage()
                        && (string) $record->approval_status === StudentStudyLeave::APPROVAL_PENDING
                        && ! $record->is_cancelled)
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedCheckCircle)
                    ->modalHeading(__('academic.administrasi.study_leave_approval.modals.approve.heading'))
                    ->modalDescription(__('academic.administrasi.study_leave_approval.modals.approve.description'))
                    ->modalSubmitActionLabel(__('academic.administrasi.study_leave_approval.actions.approve'))
                    ->modalCancelActionLabel(__('academic.administrasi.study_leave_approval.actions.cancel_modal'))
                    ->action(static function (StudentStudyLeave $record): void {
                        app(StudentAcademicRecordsService::class)->updateStudyLeaveApproval(
                            $record,
                            StudentStudyLeave::APPROVAL_APPROVED,
                            Auth::id(),
                        );

                        Notification::make()
                            ->success()
                            ->title(__('academic.administrasi.study_leave_approval.notifications.approved'))
                            ->send();
                    }),

                // 3. Red X: Tolak
                Action::make('reject')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.administrasi.study_leave_approval.actions.reject'))
                    ->tooltip(__('academic.administrasi.study_leave_approval.actions.reject'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(static fn (StudentStudyLeave $record): bool => self::canManage()
                        && (string) $record->approval_status === StudentStudyLeave::APPROVAL_PENDING
                        && ! $record->is_cancelled)
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedXCircle)
                    ->modalHeading(__('academic.administrasi.study_leave_approval.modals.reject.heading'))
                    ->modalDescription(__('academic.administrasi.study_leave_approval.modals.reject.description'))
                    ->modalSubmitActionLabel(__('academic.administrasi.study_leave_approval.actions.reject'))
                    ->modalCancelActionLabel(__('academic.administrasi.study_leave_approval.actions.cancel_modal'))
                    ->action(static function (StudentStudyLeave $record): void {
                        app(StudentAcademicRecordsService::class)->updateStudyLeaveApproval(
                            $record,
                            StudentStudyLeave::APPROVAL_REJECTED,
                            Auth::id(),
                        );

                        Notification::make()
                            ->success()
                            ->title(__('academic.administrasi.study_leave_approval.notifications.rejected'))
                            ->send();
                    }),

                // 4. Gray Undo: Batalkan
                Action::make('cancel')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.administrasi.study_leave_approval.actions.cancel'))
                    ->tooltip(__('academic.administrasi.study_leave_approval.actions.cancel'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('gray')
                    ->visible(static fn (StudentStudyLeave $record): bool => self::canManage()
                        && (string) $record->approval_status === StudentStudyLeave::APPROVAL_PENDING
                        && ! $record->is_cancelled)
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedXCircle)
                    ->modalHeading(__('academic.administrasi.study_leave_approval.modals.cancel.heading'))
                    ->modalDescription(__('academic.administrasi.study_leave_approval.modals.cancel.description'))
                    ->modalSubmitActionLabel(__('academic.administrasi.study_leave_approval.actions.cancel'))
                    ->modalCancelActionLabel(__('academic.administrasi.study_leave_approval.actions.cancel_modal'))
                    ->action(static function (StudentStudyLeave $record): void {
                        app(StudentAcademicRecordsService::class)->updateStudyLeaveApproval(
                            $record,
                            StudentStudyLeave::APPROVAL_CANCELLED,
                            Auth::id(),
                        );

                        Notification::make()
                            ->success()
                            ->title(__('academic.administrasi.study_leave_approval.notifications.cancelled'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('academic.administrasi.study_leave_approval.empty_table'));
    }

    /**
     * Resolve localized label for requested study leave type.
     */
    public static function requestedStatusLabel(string $status): string
    {
        return match ($status) {
            StudentStudyLeave::REQUESTED_LEAVE => __('academic.administrasi.study_leave_approval.requested_types.leave'),
            StudentStudyLeave::REQUESTED_WITHDRAWN => __('academic.administrasi.study_leave_approval.requested_types.withdrawn'),
            StudentStudyLeave::REQUESTED_TRANSFER => __('academic.administrasi.study_leave_approval.requested_types.transfer'),
            default => $status !== '' ? $status : '-',
        };
    }

    /**
     * Format study program display string for detail modal.
     */
    public static function formatStudyProgram(StudentStudyLeave $record): string
    {
        $program = $record->student?->studyProgram;
        if ($program === null) {
            return '-';
        }

        $degree = trim((string) ($program->degree_level ?? ''));
        $name = trim((string) ($program->name ?? ''));

        return $degree !== '' && $name !== ''
            ? sprintf('%s - %s', $degree, $name)
            : ($name !== '' ? $name : '-');
    }

    /**
     * Resolve public storage URL for an uploaded study leave attachment, if present.
     */
    public static function resolveAttachmentUrl(StudentStudyLeave $record): ?string
    {
        if (blank($record->attachment_path)) {
            return null;
        }

        $normalized = ltrim(str_replace('\\', '/', (string) $record->attachment_path), '/');

        return Storage::disk('public')->exists($normalized)
            ? asset('storage/'.$normalized)
            : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudyLeaveApprovals::route('/'),
        ];
    }
}
