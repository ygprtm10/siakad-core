<?php

namespace App\Filament\Academic\Resources\YudisiumValidations;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\YudisiumValidations\Pages\ListYudisiumValidations;
use App\Filament\Academic\Resources\YudisiumValidations\Pages\ViewYudisiumApplication;
use App\Models\Academic\YudisiumApplication;
use App\Models\User;
use App\Services\Academic\YudisiumService;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Native Filament 5 resource for SIM Akademik
 * Perkuliahan > Data Yudisium > Validasi Pengajuan Yudisium (slug: list-validasiyudisium).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (no Filament Cluster).
 */
class YudisiumValidationResource extends Resource
{
    protected static ?string $model = YudisiumApplication::class;

    protected static ?string $slug = 'list-validasiyudisium';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.data_yudisium';
    }

    public static function getNavigationLabel(): string
    {
        return __('yudisium.validation.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('yudisium.validation.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('yudisium.validation.plural_label');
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

    public static function canView(Model $record): bool
    {
        return self::canViewAny();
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
        return self::canManage();
    }

    /**
     * @return Builder<YudisiumApplication>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'student.studyProgram',
                'student.entryPeriod',
                'yudisiumPeriod.academicPeriod',
                'approvedByUser',
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('yudisium.validation.search_placeholder'))
            ->recordActionsColumnLabel(__('yudisium.validation.columns.actions'))
            ->columns([
                TextColumn::make('student.full_name')
                    ->label(__('yudisium.validation.columns.student'))
                    ->weight(FontWeight::Bold)
                    ->description(static fn (YudisiumApplication $record): string => (string) ($record->student?->nim ?? '-'))
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->whereHas('student', static function (Builder $q) use ($like): void {
                                $q->withoutUnitScope()
                                    ->where('full_name', 'like', $like)
                                    ->orWhere('nim', 'like', $like);
                            });
                        },
                    )
                    ->wrap(),

                TextColumn::make('program_and_entry')
                    ->label(__('yudisium.validation.columns.program_and_entry'))
                    ->state(static fn (YudisiumApplication $record): string => (string) ($record->student?->studyProgram?->formatted_name ?? '-'))
                    ->description(static fn (YudisiumApplication $record): string => $record->student !== null
                        ? app(YudisiumService::class)->formatStudentCohortLabel($record->student)
                        : '-')
                    ->wrap(),

                TextColumn::make('yudisiumPeriod.name')
                    ->label(__('yudisium.validation.columns.yudisium_period'))
                    ->state(static fn (YudisiumApplication $record): string => (string) ($record->yudisiumPeriod?->name ?? '-'))
                    ->description(static fn (YudisiumApplication $record): string => (string) ($record->yudisiumPeriod?->academicPeriod?->name ?? ''))
                    ->wrap(),

                TextColumn::make('verification_status')
                    ->label(__('yudisium.validation.columns.verification_status'))
                    ->formatStateUsing(static fn (?string $state): string => YudisiumService::verificationStatusLabel($state))
                    ->badge()
                    ->color(static fn (?string $state): string => YudisiumService::verificationStatusColor($state))
                    ->alignCenter(),

                IconColumn::make('is_participant')
                    ->label(__('yudisium.validation.columns.is_participant'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('yudisium.validation.filters.academic_period'))
                    ->placeholder(__('yudisium.validation.filters.all_periods'))
                    ->options(static fn (): array => app(YudisiumService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $periodId = $data['value'] ?? null;

                        if (! is_numeric($periodId) || (int) $periodId <= 0) {
                            return $query;
                        }

                        return $query->whereHas('yudisiumPeriod', static fn (Builder $q): Builder => $q
                            ->where('ref_academic_period_id', (int) $periodId));
                    }),

                SelectFilter::make('unit')
                    ->label(__('yudisium.validation.filters.unit'))
                    ->options(static fn (): array => app(YudisiumService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(YudisiumService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($unitKey === '') {
                            return $query;
                        }

                        $programIds = app(YudisiumService::class)->resolveLeafStudyProgramIds($unitKey);

                        if ($programIds === []) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query->whereHas('student', static fn (Builder $q): Builder => $q
                            ->withoutUnitScope()
                            ->whereIn('study_program_id', $programIds));
                    }),

                SelectFilter::make('yudisium_period_id')
                    ->label(__('yudisium.validation.filters.yudisium_period'))
                    ->placeholder(__('yudisium.validation.filters.all_yudisium_periods'))
                    ->options(static fn (): array => app(YudisiumService::class)->getYudisiumPeriodOptions())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('is_participant')
                    ->label(__('yudisium.validation.filters.participant'))
                    ->placeholder(__('yudisium.validation.filters.all_participants'))
                    ->options(static fn (): array => [
                        '1' => __('yudisium.validation.filters.is_participant_yes'),
                        '0' => __('yudisium.validation.filters.is_participant_no'),
                    ])
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if ($value === null || $value === '') {
                            return $query;
                        }

                        return $query->where('is_participant', (bool) ((int) $value));
                    }),

                SelectFilter::make('verification_status')
                    ->label(__('yudisium.validation.filters.status'))
                    ->placeholder(__('yudisium.validation.filters.all_statuses'))
                    ->options(static fn (): array => YudisiumService::verificationStatusOptions())
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('yudisium.actions.detail')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('yudisium.actions.delete'))
                    ->visible(static fn (): bool => self::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                    ->modalHeading(__('yudisium.validation.modals.delete.heading'))
                    ->modalDescription(__('yudisium.validation.modals.delete.description'))
                    ->successNotificationTitle(__('yudisium.validation.notifications.deleted')),
            ])
            ->toolbarActions([
                BulkAction::make('approve_selected')
                    ->label(__('yudisium.validation.actions.approve'))
                    ->color('success')
                    ->icon('heroicon-m-check')
                    ->visible(static fn (): bool => self::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedCheckCircle)
                    ->modalIconColor('success')
                    ->modalHeading(__('yudisium.validation.modals.approve.heading'))
                    ->modalDescription(__('yudisium.validation.modals.approve.description'))
                    ->modalContent(static fn (EloquentCollection|Collection $records): View => view(
                        'filament.academic.components.yudisium-selected-students-list',
                        [
                            'students' => self::formatSelectedApplicationStudentLabels($records),
                        ],
                    ))
                    ->modalSubmitActionLabel(__('yudisium.validation.modals.approve.submit'))
                    ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                    ->action(static function (EloquentCollection|Collection $records): void {
                        abort_unless(self::canManage(), 403);

                        $count = app(YudisiumService::class)->bulkApproveApplications($records, Auth::id());

                        Notification::make()
                            ->success()
                            ->title(__('yudisium.validation.notifications.approved', ['count' => $count]))
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkAction::make('cancel_approval_selected')
                    ->label(__('yudisium.validation.actions.cancel_approval'))
                    ->color('danger')
                    ->icon('heroicon-m-x-mark')
                    ->visible(static fn (): bool => self::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedXCircle)
                    ->modalIconColor('danger')
                    ->modalHeading(__('yudisium.validation.modals.cancel_approval.heading'))
                    ->modalDescription(__('yudisium.validation.modals.cancel_approval.description'))
                    ->modalContent(static fn (EloquentCollection|Collection $records): View => view(
                        'filament.academic.components.yudisium-selected-students-list',
                        [
                            'students' => self::formatSelectedApplicationStudentLabels($records),
                        ],
                    ))
                    ->modalSubmitActionLabel(__('yudisium.validation.modals.cancel_approval.submit'))
                    ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                    ->action(static function (EloquentCollection|Collection $records): void {
                        abort_unless(self::canManage(), 403);

                        $count = app(YudisiumService::class)->bulkCancelApproval($records);

                        Notification::make()
                            ->success()
                            ->title(__('yudisium.validation.notifications.approval_cancelled', ['count' => $count]))
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->emptyStateHeading(__('yudisium.validation.empty_table'));
    }

    /**
     * Format checked YudisiumApplication records into clean "{NIM} - {Nama}" display lines
     * for bulk confirmation modals (evaluated only when the modal opens).
     *
     * @param  EloquentCollection<int, YudisiumApplication>|Collection<int, YudisiumApplication>  $records
     * @return list<string>
     */
    private static function formatSelectedApplicationStudentLabels(EloquentCollection|Collection $records): array
    {
        if ($records instanceof EloquentCollection) {
            $records->loadMissing('student');
        }

        $labels = [];

        foreach ($records as $record) {
            if (! $record instanceof YudisiumApplication) {
                continue;
            }

            $nim = (string) ($record->student?->nim ?? '-');
            $name = (string) ($record->student?->full_name ?? '-');
            $labels[] = sprintf('%s - %s', $nim, $name);
        }

        return $labels;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListYudisiumValidations::route('/'),
            'view' => ViewYudisiumApplication::route('/{record}'),
        ];
    }
}
