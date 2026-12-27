<?php

namespace App\Filament\Academic\Resources\YudisiumParticipants;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\YudisiumParticipants\Pages\CreateYudisiumParticipant;
use App\Filament\Academic\Resources\YudisiumParticipants\Pages\EditYudisiumParticipant;
use App\Filament\Academic\Resources\YudisiumParticipants\Pages\ListYudisiumParticipants;
use App\Filament\Academic\Resources\YudisiumParticipants\Pages\ViewYudisiumParticipant;
use App\Filament\Academic\Resources\YudisiumParticipants\Pages\ViewYudisiumParticipantHistory;
use App\Models\Academic\Student;
use App\Models\Academic\YudisiumApplication;
use App\Models\User;
use App\Services\Academic\YudisiumParticipantService;
use App\Services\Academic\YudisiumService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

/**
 * Native Filament 5 resource for SIM Akademik
 * Perkuliahan > Data Yudisium > Daftar Yudisium / Tambah Peserta (slug: list-yudisium).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (no Filament Cluster),
 * sorted at position 5 right after Penomoran Dokumen (4).
 *
 * Deferred to next prompt:
 * - Row `Detail` Eye button (`ViewYudisiumParticipant` / `EditYudisiumParticipant`)
 * - `Histori Perubahan` audit tab on participant detail page
 */
class YudisiumParticipantResource extends Resource
{
    protected static ?string $model = YudisiumApplication::class;

    protected static ?string $slug = 'list-yudisium';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 5;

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
        return __('yudisium.participants.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('yudisium.participants.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('yudisium.participants.plural_label');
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
        return self::canManage();
    }

    public static function canEdit(Model $record): bool
    {
        return self::canManage();
    }

    public static function canView(Model $record): bool
    {
        return self::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManage();
    }

    /**
     * Scoped strictly to confirmed yudisium participants (is_participant = true).
     *
     * @return Builder<YudisiumApplication>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->join('academic_students', 'academic_students.id', '=', 'yudisium_applications.student_id')
            ->select('yudisium_applications.*')
            ->with([
                'student.studyProgram',
                'student.entryPeriod',
                'student.semesterStatuses.academicPeriod',
                'yudisiumPeriod.academicPeriod',
            ])
            ->where('yudisium_applications.is_participant', true);
    }

    /**
     * Avoid ambiguous unqualified "id" on /{record}, /{record}/edit, and /{record}/histori
     * route model binding (Filament applies where(getRouteKeyName(), $key)).
     *
     * @return Builder<YudisiumApplication>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'student.studyProgram',
                'student.entryPeriod',
                'student.semesterStatuses.academicPeriod',
                'yudisiumPeriod.academicPeriod',
            ])
            ->where('yudisium_applications.is_participant', true);
    }

    public static function form(Schema $schema): Schema
    {
        $bullets = __('yudisium.participants.form.info_callout_bullets');
        $bulletHtml = implode('', array_map(
            static fn (string $item): string => '<li>'.e($item).'</li>',
            is_array($bullets) ? $bullets : [],
        ));
        $infoDescription = new HtmlString(sprintf(
            '<p>%s</p><ul style="margin-top: 0.35rem; list-style-type: disc; padding-left: 1.25rem;">%s</ul>',
            e(__('yudisium.participants.form.info_callout_intro')),
            $bulletHtml,
        ));

        return $schema
            ->columns(1)
            ->components([
                Callout::make(__('yudisium.participants.form.info_callout_title'))
                    ->info()
                    ->icon(Heroicon::OutlinedInformationCircle)
                    ->description($infoDescription),

                Callout::make(__('yudisium.participants.form.warning_callout_title'))
                    ->warning()
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->description(__('yudisium.participants.form.warning_callout_body')),

                Section::make(__('yudisium.participants.form.section_title'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Group::make([
                            Select::make('student_id')
                                ->label(__('yudisium.participants.form.fields.student_id'))
                                ->placeholder(__('yudisium.participants.form.fields.student_placeholder'))
                                ->searchable()
                                ->native(false)
                                ->disabled(static fn (string $operation): bool => $operation === 'edit')
                                ->dehydrated(true)
                                ->options(static fn (): array => app(YudisiumParticipantService::class)->searchStudentOptions('', 50))
                                ->getSearchResultsUsing(static fn (string $search): array => app(YudisiumParticipantService::class)->searchStudentOptions($search, 50))
                                ->getOptionLabelUsing(static function (mixed $value): ?string {
                                    if (! is_numeric($value)) {
                                        return null;
                                    }
                                    $student = Student::query()->withoutUnitScope()->with('studyProgram')->find((int) $value);

                                    return $student instanceof Student
                                        ? app(YudisiumParticipantService::class)->formatStudentOptionLabel($student)
                                        : null;
                                })
                                ->required(),

                            TextInput::make('student_status_display')
                                ->label(__('yudisium.participants.columns.student_status'))
                                ->disabled()
                                ->dehydrated(false)
                                ->visible(static fn (string $operation): bool => $operation === 'edit'),

                            Select::make('yudisium_period_id')
                                ->label(__('yudisium.participants.form.fields.yudisium_period_id'))
                                ->placeholder(__('yudisium.participants.form.fields.yudisium_period_placeholder'))
                                ->options(static fn (): array => app(YudisiumService::class)->getYudisiumPeriodOptions())
                                ->default(static fn (): ?int => app(YudisiumService::class)->resolveDefaultActiveYudisiumPeriodId())
                                ->searchable()
                                ->native(false)
                                ->required(),

                            DatePicker::make('graduation_date')
                                ->label(__('yudisium.participants.form.fields.graduation_date'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->native(false),

                            DatePicker::make('sk_date')
                                ->label(__('yudisium.participants.form.fields.sk_date'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->native(false),

                            TextInput::make('sk_number')
                                ->label(__('yudisium.participants.form.fields.sk_number'))
                                ->maxLength(120),

                            DatePicker::make('diploma_date')
                                ->label(__('yudisium.participants.form.fields.diploma_date'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->native(false),

                            TextInput::make('diploma_number')
                                ->label(__('yudisium.participants.form.fields.diploma_number'))
                                ->maxLength(120),

                            DatePicker::make('transcript_date')
                                ->label(__('yudisium.participants.form.fields.transcript_date'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->native(false),
                        ]),

                        Group::make([
                            TextInput::make('transcript_number')
                                ->label(__('yudisium.participants.form.fields.transcript_number'))
                                ->maxLength(120),

                            TextInput::make('skpi_number')
                                ->label(__('yudisium.participants.form.fields.skpi_number'))
                                ->maxLength(120),

                            DatePicker::make('skpi_date')
                                ->label(__('yudisium.participants.form.fields.skpi_date'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->native(false),

                            TextInput::make('pisn_number')
                                ->label(__('yudisium.participants.form.fields.pisn_number'))
                                ->maxLength(120),

                            Checkbox::make('is_diploma_collected')
                                ->label(__('yudisium.participants.form.fields.is_diploma_collected'))
                                ->default(false)
                                ->live()
                                ->afterStateUpdated(static function (mixed $state, Set $set): void {
                                    if (! (bool) $state) {
                                        $set('diploma_collected_at', null);
                                    }
                                }),

                            DatePicker::make('diploma_collected_at')
                                ->label(__('yudisium.participants.form.fields.diploma_collected_at'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->native(false)
                                ->disabled(static fn (Get $get): bool => ! (bool) $get('is_diploma_collected'))
                                ->dehydrateStateUsing(static fn (mixed $state, Get $get): mixed => (bool) $get('is_diploma_collected') ? $state : null),

                            TextInput::make('semester_display')
                                ->label(__('yudisium.participants.form.fields.semester'))
                                ->disabled()
                                ->dehydrated(false)
                                ->visible(static fn (string $operation): bool => $operation === 'edit'),

                            TextInput::make('credits_display')
                                ->label(__('yudisium.participants.form.fields.passed_credits'))
                                ->disabled()
                                ->dehydrated(false)
                                ->visible(static fn (string $operation): bool => $operation === 'edit'),

                            TextInput::make('ipk_display')
                                ->label(__('yudisium.participants.form.fields.passed_ipk'))
                                ->disabled()
                                ->dehydrated(false)
                                ->visible(static fn (string $operation): bool => $operation === 'edit'),
                        ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('academic_students.nim', 'asc')
            ->searchPlaceholder(__('yudisium.participants.search_placeholder'))
            ->recordActionsColumnLabel(__('yudisium.participants.columns.actions'))
            ->columns([
                TextColumn::make('yudisium_period_label')
                    ->label(__('yudisium.participants.columns.yudisium_period'))
                    ->state(static fn (YudisiumApplication $record): string => app(YudisiumParticipantService::class)
                        ->formatYudisiumPeriodColumnLabel($record->yudisiumPeriod))
                    ->wrap(),

                TextColumn::make('student.full_name')
                    ->label(__('yudisium.participants.columns.student_name'))
                    ->weight(FontWeight::Bold)
                    ->description(static fn (YudisiumApplication $record): string => (string) ($record->student?->nim ?? '-'))
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        $like = '%'.trim($search).'%';

                        return $query->where(static function (Builder $inner) use ($like): void {
                            $inner->where('academic_students.full_name', 'like', $like)
                                ->orWhere('academic_students.nim', 'like', $like)
                                ->orWhere('yudisium_applications.sk_number', 'like', $like)
                                ->orWhere('yudisium_applications.diploma_number', 'like', $like)
                                ->orWhere('yudisium_applications.pisn_number', 'like', $like);
                        });
                    })
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query->orderBy('academic_students.full_name', $direction))
                    ->wrap(),

                TextColumn::make('program_and_entry')
                    ->label(__('yudisium.participants.columns.program_and_entry'))
                    ->state(static fn (YudisiumApplication $record): string => (string) ($record->student?->studyProgram?->formatted_name ?? '-'))
                    ->description(static fn (YudisiumApplication $record): string => $record->student instanceof Student
                        ? app(YudisiumService::class)->formatStudentCohortLabel($record->student)
                        : '-')
                    ->wrap(),

                TextColumn::make('student_status_badge')
                    ->label(__('yudisium.participants.columns.student_status'))
                    ->state(static fn (YudisiumApplication $record): string => app(YudisiumParticipantService::class)
                        ->resolveStudentStatusDisplay($record->student)['label'])
                    ->badge()
                    ->color(static fn (YudisiumApplication $record): string => app(YudisiumParticipantService::class)
                        ->resolveStudentStatusDisplay($record->student)['color'])
                    ->alignCenter(),

                TextColumn::make('sk_number')
                    ->label(__('yudisium.participants.columns.sk_number'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('diploma_and_pisn')
                    ->label(__('yudisium.participants.columns.diploma_and_pisn'))
                    ->state(static function (YudisiumApplication $record): string {
                        if (filled($record->diploma_number)) {
                            return (string) $record->diploma_number;
                        }

                        if (filled($record->pisn_number)) {
                            return (string) $record->pisn_number;
                        }

                        return '-';
                    })
                    ->description(static fn (YudisiumApplication $record): ?string => filled($record->diploma_number) && filled($record->pisn_number)
                        ? 'PISN: '.(string) $record->pisn_number
                        : null)
                    ->wrap(),

                TextColumn::make('semester_metric')
                    ->label(__('yudisium.participants.columns.semester'))
                    ->state(static fn (YudisiumApplication $record): string => $record->student instanceof Student
                        ? (string) app(YudisiumParticipantService::class)->resolveStudentMetrics($record->student)['semester']
                        : '-')
                    ->alignCenter(),

                TextColumn::make('credits_metric')
                    ->label(__('yudisium.participants.columns.credits'))
                    ->state(static fn (YudisiumApplication $record): string => $record->student instanceof Student
                        ? (string) app(YudisiumParticipantService::class)->resolveStudentMetrics($record->student)['credits']
                        : '-')
                    ->alignCenter(),

                TextColumn::make('ipk_metric')
                    ->label(__('yudisium.participants.columns.ipk'))
                    ->state(static fn (YudisiumApplication $record): string => $record->student instanceof Student
                        ? app(YudisiumParticipantService::class)->resolveStudentMetrics($record->student)['ipk_formatted']
                        : '-')
                    ->alignCenter(),

                TextColumn::make('graduation_predicate')
                    ->label(__('yudisium.participants.columns.predicate'))
                    ->state(static function (YudisiumApplication $record): string {
                        if (filled($record->graduation_predicate)) {
                            return (string) $record->graduation_predicate;
                        }

                        return $record->student instanceof Student
                            ? app(YudisiumParticipantService::class)->resolveStudentMetrics($record->student)['predicate']
                            : '-';
                    })
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('yudisium_period_id')
                    ->label(__('yudisium.participants.filters.yudisium_period'))
                    ->placeholder(__('yudisium.participants.filters.choose_all'))
                    ->options(static fn (): array => app(YudisiumService::class)->getYudisiumPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $periodId = $data['value'] ?? null;

                        if (! is_numeric($periodId) || (int) $periodId <= 0) {
                            return $query;
                        }

                        return $query->where('yudisium_applications.yudisium_period_id', (int) $periodId);
                    }),

                SelectFilter::make('unit_key')
                    ->label(__('yudisium.participants.filters.study_program'))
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

                        return $query->whereIn('academic_students.study_program_id', $programIds);
                    }),

                SelectFilter::make('entry_year')
                    ->label(__('yudisium.participants.filters.entry_year'))
                    ->placeholder(__('yudisium.participants.filters.choose_all'))
                    ->options(static fn (): array => app(YudisiumParticipantService::class)->getEntryYearOptions())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $year = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($year === '') {
                            return $query;
                        }

                        $yearInt = is_numeric($year) ? (int) $year : null;
                        $prefix = $year.'%';

                        return $query->where(static function (Builder $inner) use ($yearInt, $prefix): void {
                            if ($yearInt !== null) {
                                $inner->where('academic_students.cohort_year', $yearInt)
                                    ->orWhere('academic_students.entry_period_code', 'like', $prefix);
                            } else {
                                $inner->where('academic_students.entry_period_code', 'like', $prefix);
                            }
                        });
                    }),

                SelectFilter::make('student_status')
                    ->label(__('yudisium.participants.filters.student_status'))
                    ->placeholder(__('yudisium.participants.filters.choose_all'))
                    ->options(static fn (): array => app(YudisiumParticipantService::class)->getStudentStatusFilterOptions())
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $status = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($status === '') {
                            return $query;
                        }

                        return $query->where('academic_students.status', $status);
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->toolbarActions([
                DeleteBulkAction::make()
                    ->label(__('yudisium.actions.delete'))
                    ->color('danger')
                    ->visible(static fn (): bool => self::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('yudisium.participants.modals.bulk_delete.heading'))
                    ->modalDescription(__('yudisium.participants.modals.bulk_delete.description'))
                    ->modalCancelActionLabel(__('yudisium.actions.cancel')),
            ])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('yudisium.actions.detail'))
                    ->url(static fn (YudisiumApplication $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('yudisium.actions.delete'))
                    ->visible(static fn (YudisiumApplication $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('yudisium.participants.modals.delete.heading'))
                    ->modalDescription(__('yudisium.participants.modals.delete.description'))
                    ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                    ->successNotificationTitle(__('yudisium.participants.notifications.deleted')),
            ])
            ->emptyStateHeading(__('yudisium.participants.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListYudisiumParticipants::route('/'),
            'create' => CreateYudisiumParticipant::route('/tambah'),
            'view' => ViewYudisiumParticipant::route('/{record}'),
            'edit' => EditYudisiumParticipant::route('/{record}/edit'),
            'history' => ViewYudisiumParticipantHistory::route('/{record}/histori'),
        ];
    }
}
