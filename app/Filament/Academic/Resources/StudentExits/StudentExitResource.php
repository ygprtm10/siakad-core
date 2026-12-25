<?php

namespace App\Filament\Academic\Resources\StudentExits;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudentExits\Pages\CreateCollectiveStudentExit;
use App\Filament\Academic\Resources\StudentExits\Pages\CreateStudentExit;
use App\Filament\Academic\Resources\StudentExits\Pages\EditStudentExit;
use App\Filament\Academic\Resources\StudentExits\Pages\ListStudentExits;
use App\Filament\Academic\Resources\StudentExits\Pages\ViewStudentExit;
use App\Models\Academic\StudentExit;
use App\Models\User;
use App\Services\Academic\SemesterStatusService;
use App\Services\Academic\StudentExitService;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Administrasi > Mahasiswa Keluar
 * (slug: list-mhskeluar, subtitle: Daftar Mahasiswa Keluar).
 *
 * Supports single exit, collective exit with 3-step workflow, Riwayat Kolektif modal,
 * dedicated View/Edit pages, and Batalkan Mahasiswa Keluar restoring active status.
 */
class StudentExitResource extends Resource
{
    protected static ?string $model = StudentExit::class;

    protected static ?string $slug = 'list-mhskeluar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserMinus;

    protected static ?int $navigationSort = 9;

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
        return __('academic.administrasi.student_exit.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.administrasi.student_exit.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.administrasi.student_exit.plural_label');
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

    public static function canCreate(): bool
    {
        return self::canManage();
    }

    public static function canEdit(Model $record): bool
    {
        return self::canManage();
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManage();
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
     * @return Builder<StudentExit>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['student.studyProgram', 'lastAcademicPeriod', 'batch', 'createdByUser']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('student_id')
                            ->label(__('academic.administrasi.student_exit.fields.student'))
                            ->placeholder(__('academic.administrasi.student_exit.placeholders.search_student'))
                            ->options(static fn (?StudentExit $record): array => app(StudentExitService::class)
                                ->getEligibleStudentOptions($record?->student_id))
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->required()
                            ->disabled(static fn (string $operation): bool => $operation === 'edit')
                            ->dehydrated(static fn (string $operation): bool => $operation !== 'edit')
                            ->afterStateUpdated(static function (mixed $state, Set $set): void {
                                if (! is_numeric($state) || (int) $state <= 0) {
                                    $set('study_program_display', '-');
                                    $set('last_period_display', '-');

                                    return;
                                }

                                $summary = app(StudentExitService::class)->resolveStudentSummary((int) $state);
                                $set('study_program_display', $summary['study_program']);
                                $set('last_period_display', $summary['last_period_name']);
                            })
                            ->columnSpanFull(),

                        TextInput::make('study_program_display')
                            ->label(__('academic.administrasi.student_exit.fields.study_program'))
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('-')
                            ->afterStateHydrated(static function (TextInput $component, ?StudentExit $record): void {
                                if ($record instanceof StudentExit) {
                                    $component->state(app(StudentExitService::class)->formatStudyProgramLabel($record->student));
                                }
                            }),

                        TextInput::make('last_period_display')
                            ->label(__('academic.administrasi.student_exit.fields.last_akm_period'))
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('-')
                            ->afterStateHydrated(static function (TextInput $component, ?StudentExit $record): void {
                                if ($record instanceof StudentExit) {
                                    $component->state((string) ($record->lastAcademicPeriod?->name ?: '-'));
                                }
                            }),

                        Select::make('exit_status')
                            ->label(__('academic.administrasi.student_exit.fields.exit_status'))
                            ->placeholder(__('academic.administrasi.student_exit.placeholders.select_exit_status'))
                            ->options(static fn (): array => StudentExitService::exitStatusOptions())
                            ->native(false)
                            ->required(),

                        TextInput::make('sk_number')
                            ->label(__('academic.administrasi.student_exit.fields.sk_number'))
                            ->maxLength(100)
                            ->nullable(),

                        DatePicker::make('sk_date')
                            ->label(__('academic.administrasi.student_exit.fields.sk_date'))
                            ->displayFormat('d-m-Y')
                            ->native(false)
                            ->nullable(),

                        DatePicker::make('exit_date')
                            ->label(__('academic.administrasi.student_exit.fields.exit_date'))
                            ->displayFormat('d-m-Y')
                            ->native(false)
                            ->required(),

                        Textarea::make('notes')
                            ->label(__('academic.administrasi.student_exit.fields.notes'))
                            ->rows(3)
                            ->nullable()
                            ->columnSpanFull(),

                        FileUpload::make('attachment_path')
                            ->label(__('academic.administrasi.student_exit.fields.attachment'))
                            ->disk('public')
                            ->directory('student-exits')
                            ->acceptedFileTypes(['image/jpeg', 'application/pdf'])
                            ->maxSize(5120)
                            ->helperText(__('academic.administrasi.student_exit.helpers.attachment'))
                            ->downloadable()
                            ->openable()
                            ->nullable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextEntry::make('student_identity')
                                    ->label(__('academic.administrasi.student_exit.fields.student'))
                                    ->state(static fn (StudentExit $record): string => sprintf(
                                        '%s - %s',
                                        (string) ($record->student?->nim ?? '-'),
                                        (string) ($record->student?->full_name ?? '-'),
                                    ))
                                    ->weight('bold')
                                    ->color('success')
                                    ->columnSpanFull(),

                                TextEntry::make('study_program_display')
                                    ->label(__('academic.administrasi.student_exit.fields.study_program'))
                                    ->state(static fn (StudentExit $record): string => app(StudentExitService::class)
                                        ->formatStudyProgramLabel($record->student)),

                                TextEntry::make('last_period_display')
                                    ->label(__('academic.administrasi.student_exit.fields.last_akm_period'))
                                    ->state(static fn (StudentExit $record): string => (string) ($record->lastAcademicPeriod?->name ?: '-')),

                                TextEntry::make('exit_status')
                                    ->label(__('academic.administrasi.student_exit.fields.exit_status'))
                                    ->formatStateUsing(static fn (mixed $state): string => StudentExitService::exitStatusLabel(is_string($state) ? $state : null))
                                    ->badge()
                                    ->color(static fn (mixed $state): string => StudentExitService::exitStatusColor(is_string($state) ? $state : null)),

                                TextEntry::make('sk_number')
                                    ->label(__('academic.administrasi.student_exit.fields.sk_number'))
                                    ->placeholder('-'),

                                TextEntry::make('sk_date')
                                    ->label(__('academic.administrasi.student_exit.fields.sk_date'))
                                    ->state(static fn (StudentExit $record): string => $record->sk_date !== null
                                        ? $record->sk_date->locale(app()->getLocale())->translatedFormat('d F Y')
                                        : '-'),

                                TextEntry::make('exit_date')
                                    ->label(__('academic.administrasi.student_exit.fields.exit_date'))
                                    ->state(static fn (StudentExit $record): string => $record->exit_date !== null
                                        ? $record->exit_date->locale(app()->getLocale())->translatedFormat('d F Y')
                                        : '-'),

                                TextEntry::make('notes')
                                    ->label(__('academic.administrasi.student_exit.fields.notes'))
                                    ->placeholder('-')
                                    ->columnSpanFull(),

                                TextEntry::make('attachment_link')
                                    ->label(__('academic.administrasi.student_exit.fields.attachment'))
                                    ->state(static function (StudentExit $record): string {
                                        $url = self::resolveAttachmentUrl($record);

                                        return $url !== null
                                            ? basename((string) $record->attachment_path)
                                            : '-';
                                    })
                                    ->url(static fn (StudentExit $record): ?string => self::resolveAttachmentUrl($record), shouldOpenInNewTab: true)
                                    ->color(static fn (StudentExit $record): string => self::resolveAttachmentUrl($record) !== null ? 'primary' : 'gray')
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('student.nim')
                    ->label(__('academic.administrasi.student_exit.columns.nim'))
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->whereHas('student', static fn (Builder $q): Builder => $q->withoutUnitScope()->where('nim', 'like', $like));
                        },
                    )
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->leftJoin('academic_students as se_nim_s', 'se_nim_s.id', '=', 'student_exits.student_id')
                            ->orderBy('se_nim_s.nim', $direction)
                            ->select('student_exits.*'),
                    )
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-weight: 600;']),

                TextColumn::make('student.full_name')
                    ->label(__('academic.administrasi.student_exit.columns.name'))
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->whereHas('student', static fn (Builder $q): Builder => $q->withoutUnitScope()->where('full_name', 'like', $like));
                        },
                    )
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->leftJoin('academic_students as se_name_s', 'se_name_s.id', '=', 'student_exits.student_id')
                            ->orderBy('se_name_s.full_name', $direction)
                            ->select('student_exits.*'),
                    )
                    ->wrap(),

                TextColumn::make('study_program_display')
                    ->label(__('academic.administrasi.student_exit.columns.study_program'))
                    ->state(static fn (StudentExit $record): string => app(StudentExitService::class)
                        ->formatStudyProgramLabel($record->student))
                    ->wrap(),

                TextColumn::make('exit_status')
                    ->label(__('academic.administrasi.student_exit.columns.student_status'))
                    ->formatStateUsing(static fn (mixed $state): string => StudentExitService::exitStatusLabel(is_string($state) ? $state : null))
                    ->badge()
                    ->color(static fn (mixed $state): string => StudentExitService::exitStatusColor(is_string($state) ? $state : null))
                    ->alignCenter(),

                TextColumn::make('lastAcademicPeriod.name')
                    ->label(__('academic.administrasi.student_exit.columns.exit_period'))
                    ->placeholder('-')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
            ])
            ->filters([
                SelectFilter::make('unit_filter')
                    ->label(__('academic.administrasi.student_exit.filters.unit'))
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

                SelectFilter::make('exit_status')
                    ->label(__('academic.administrasi.student_exit.filters.student_status'))
                    ->options(static fn (): array => StudentExitService::exitStatusOptions())
                    ->placeholder(__('academic.administrasi.student_exit.filters.all_statuses'))
                    ->native(false),

                SelectFilter::make('last_academic_period_id')
                    ->label(__('academic.administrasi.student_exit.filters.last_period'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getAcademicPeriodOptions())
                    ->placeholder(__('academic.administrasi.student_exit.filters.all_periods'))
                    ->searchable()
                    ->native(false),

                SelectFilter::make('entry_year')
                    ->label(__('academic.administrasi.student_exit.filters.entry_year'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getEntryYearOptions())
                    ->placeholder(__('academic.administrasi.student_exit.filters.all_entry_years'))
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $entryYear = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($entryYear === '') {
                            return $query;
                        }

                        $yearInt = (int) $entryYear;

                        return $query->whereHas('student', static function (Builder $q) use ($entryYear, $yearInt): void {
                            $q->withoutUnitScope()
                                ->where(static function (Builder $inner) use ($entryYear, $yearInt): void {
                                    $inner->where('cohort_year', $yearInt)
                                        ->orWhere('entry_period_code', 'like', $entryYear.'%');
                                });
                        });
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.administrasi.student_exit.actions.detail'))
                    ->tooltip(__('academic.administrasi.student_exit.actions.detail'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(static fn (StudentExit $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),
            ])
            ->emptyStateHeading(__('academic.administrasi.student_exit.empty_table'));
    }

    /**
     * Resolve downloadable public URL for an uploaded exit decree attachment.
     */
    public static function resolveAttachmentUrl(StudentExit $record): ?string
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
            'index' => ListStudentExits::route('/'),
            'create' => CreateStudentExit::route('/tambah'),
            'collective' => CreateCollectiveStudentExit::route('/tambah-kolektif'),
            'view' => ViewStudentExit::route('/{record}'),
            'edit' => EditStudentExit::route('/{record}/edit'),
        ];
    }
}
