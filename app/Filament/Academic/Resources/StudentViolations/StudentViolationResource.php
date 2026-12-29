<?php

namespace App\Filament\Academic\Resources\StudentViolations;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudentViolations\Pages\CreateStudentViolation;
use App\Filament\Academic\Resources\StudentViolations\Pages\EditStudentViolation;
use App\Filament\Academic\Resources\StudentViolations\Pages\ListStudentViolations;
use App\Filament\Academic\Resources\StudentViolations\Pages\ViewStudentViolation;
use App\Models\Reference\AcademicPeriod;
use App\Models\StudentAffairs\StudentViolation;
use App\Models\User;
use App\Services\Academic\StudentViolationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * 4th submenu under SIM Akademik Kemahasiswaan > Pelanggaran:
 * Daftar Pelanggaran (slug: list-pelanggaranmhs, sort: 4, heading: Pelanggaran Mahasiswa).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (NO Filament Cluster).
 */
class StudentViolationResource extends Resource
{
    protected static ?string $model = StudentViolation::class;

    protected static ?string $slug = 'list-pelanggaranmhs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.kemahasiswaan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.kemahasiswaan.pelanggaran';
    }

    public static function getNavigationLabel(): string
    {
        return __('student_violation.violations.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('student_violation.violations.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('student_violation.violations.plural_label');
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

    public static function canView(Model $record): bool
    {
        return self::canViewAny();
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

    /**
     * @return Builder<StudentViolation>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'student',
                'academicPeriod',
                'violationType',
                'violationGroup.educationLevel',
                'sanction',
                'validator',
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('student_violation.violations.sections.main'))
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                Select::make('student_id')
                                    ->label(__('student_violation.violations.fields.student'))
                                    ->placeholder(__('student_violation.violations.fields.student_placeholder'))
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->options(static fn (): array => app(StudentViolationService::class)->searchStudentOptions())
                                    ->getSearchResultsUsing(static fn (string $search): array => app(StudentViolationService::class)->searchStudentOptions($search))
                                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(StudentViolationService::class)->getStudentOptionLabel($value))
                                    ->required(),

                                Select::make('student_violation_type_id')
                                    ->label(__('student_violation.violations.fields.violation_type'))
                                    ->placeholder(__('student_violation.violations.fields.violation_type_placeholder'))
                                    ->options(static fn (): array => app(StudentViolationService::class)->getViolationTypeOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(static function (Set $set): void {
                                        $set('student_violation_group_id', null);
                                        $set('student_violation_sanction_id', null);
                                        $set('points', 0);
                                    })
                                    ->required(),

                                Select::make('ref_academic_period_id')
                                    ->label(__('student_violation.violations.fields.academic_period'))
                                    ->options(static fn (): array => app(StudentViolationService::class)->getAcademicPeriodOptions())
                                    ->default(static fn (): ?int => app(StudentViolationService::class)->resolveDefaultAcademicPeriodId())
                                    ->searchable()
                                    ->native(false)
                                    ->required(),

                                TextInput::make('name')
                                    ->label(__('student_violation.violations.fields.name'))
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('location')
                                    ->label(__('student_violation.violations.fields.location'))
                                    ->required()
                                    ->maxLength(255),

                                DatePicker::make('violation_date')
                                    ->label(__('student_violation.violations.fields.violation_date'))
                                    ->displayFormat('d-m-Y')
                                    ->format('Y-m-d')
                                    ->native(false)
                                    ->required(),
                            ]),

                        Group::make()
                            ->schema([
                                Select::make('student_violation_group_id')
                                    ->label(__('student_violation.violations.fields.violation_group'))
                                    ->placeholder(__('student_violation.violations.fields.violation_group_placeholder'))
                                    ->options(static function (Get $get): array {
                                        $typeId = $get('student_violation_type_id');
                                        if (! is_numeric($typeId) || (int) $typeId <= 0) {
                                            return [];
                                        }

                                        return app(StudentViolationService::class)->getViolationGroupOptions((int) $typeId);
                                    })
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(static function (Set $set, mixed $state): void {
                                        $set('points', app(StudentViolationService::class)->resolveGroupPoints($state));
                                    })
                                    ->required(),

                                TextInput::make('points')
                                    ->label(__('student_violation.violations.fields.points'))
                                    ->numeric()
                                    ->default(0)
                                    ->disabled()
                                    ->dehydrated(true),

                                Select::make('student_violation_sanction_id')
                                    ->label(__('student_violation.violations.fields.sanction'))
                                    ->placeholder(__('student_violation.violations.fields.sanction_placeholder'))
                                    ->options(static function (Get $get): array {
                                        $typeId = $get('student_violation_type_id');
                                        if (! is_numeric($typeId) || (int) $typeId <= 0) {
                                            return [];
                                        }

                                        return app(StudentViolationService::class)->getViolationSanctionOptions((int) $typeId);
                                    })
                                    ->searchable()
                                    ->native(false)
                                    ->required(),

                                FileUpload::make('supporting_file_path')
                                    ->label(__('student_violation.violations.fields.supporting_file'))
                                    ->disk('public')
                                    ->directory('student-violations')
                                    ->acceptedFileTypes([
                                        'image/jpeg',
                                        'application/pdf',
                                        '.jpg',
                                        '.jpeg',
                                        '.pdf',
                                    ])
                                    ->maxSize(2048)
                                    ->downloadable()
                                    ->openable()
                                    ->helperText(__('student_violation.violations.fields.supporting_file_helper'))
                                    ->nullable(),

                                Checkbox::make('is_valid')
                                    ->label(__('student_violation.violations.fields.is_valid'))
                                    ->default(false)
                                    ->inline(false),
                            ]),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('student_violation.violations.sections.main'))
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                TextEntry::make('student_display')
                                    ->label(__('student_violation.violations.fields.student'))
                                    ->state(static fn (StudentViolation $record): string => $record->student !== null
                                        ? sprintf('%s - %s', (string) $record->student->nim, (string) $record->student->full_name)
                                        : '-')
                                    ->weight(FontWeight::SemiBold),

                                TextEntry::make('violationType.name')
                                    ->label(__('student_violation.violations.fields.violation_type'))
                                    ->badge()
                                    ->color('warning')
                                    ->placeholder('-'),

                                TextEntry::make('academicPeriod.name')
                                    ->label(__('student_violation.violations.fields.academic_period'))
                                    ->placeholder('-'),

                                TextEntry::make('name')
                                    ->label(__('student_violation.violations.fields.name'))
                                    ->weight(FontWeight::SemiBold),

                                TextEntry::make('location')
                                    ->label(__('student_violation.violations.fields.location'))
                                    ->placeholder('-'),

                                TextEntry::make('violation_date')
                                    ->label(__('student_violation.violations.fields.violation_date'))
                                    ->state(static fn (StudentViolation $record): string => AcademicPeriod::formatLocalizedDate($record->violation_date, fullMonth: true) ?? '-'),
                            ]),

                        Group::make()
                            ->schema([
                                TextEntry::make('violationGroup.name')
                                    ->label(__('student_violation.violations.fields.violation_group'))
                                    ->placeholder('-'),

                                TextEntry::make('points')
                                    ->label(__('student_violation.violations.fields.points'))
                                    ->numeric()
                                    ->weight(FontWeight::SemiBold),

                                TextEntry::make('sanction.name')
                                    ->label(__('student_violation.violations.fields.sanction'))
                                    ->placeholder('-'),

                                TextEntry::make('supporting_file_path')
                                    ->label(__('student_violation.violations.fields.supporting_file'))
                                    ->state(static fn (StudentViolation $record): ?string => filled($record->supporting_file_path)
                                        ? basename((string) $record->supporting_file_path)
                                        : null)
                                    ->url(static fn (StudentViolation $record): ?string => filled($record->supporting_file_path)
                                        ? Storage::disk('public')->url((string) $record->supporting_file_path)
                                        : null, shouldOpenInNewTab: true)
                                    ->color('primary')
                                    ->placeholder('-'),

                                IconEntry::make('is_valid')
                                    ->label(__('student_violation.violations.fields.is_valid'))
                                    ->boolean(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->selectable()
            ->defaultSort('violation_date', 'desc')
            ->searchPlaceholder(__('student_violation.violations.search_placeholder'))
            ->recordActionsColumnLabel(__('student_violation.columns.actions'))
            ->columns([
                TextColumn::make('academicPeriod.name')
                    ->label(__('student_violation.violations.columns.period'))
                    ->sortable()
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('student.nim')
                    ->label(__('student_violation.violations.columns.nim'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('student.full_name')
                    ->label(__('student_violation.violations.columns.student_name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('name')
                    ->label(__('student_violation.violations.columns.violation'))
                    ->description(static fn (StudentViolation $record): string => (string) ($record->violationGroup?->name ?? ''))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('sanction.name')
                    ->label(__('student_violation.violations.columns.sanction'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('violation_date')
                    ->label(__('student_violation.violations.columns.date'))
                    ->state(static fn (StudentViolation $record): string => AcademicPeriod::formatLocalizedDate($record->violation_date) ?? '-')
                    ->sortable()
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('points')
                    ->label(__('student_violation.violations.columns.points'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),

                IconColumn::make('is_valid')
                    ->label(__('student_violation.violations.columns.valid'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('student_violation.violations.filters.period'))
                    ->placeholder(__('student_violation.violations.filters.all_periods'))
                    ->options(static fn (): array => app(StudentViolationService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(StudentViolationService::class)->resolveDefaultAcademicPeriodId())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('student_violation_type_id')
                    ->label(__('student_violation.violations.filters.type'))
                    ->placeholder(__('student_violation.violations.filters.select_type'))
                    ->options(static fn (): array => app(StudentViolationService::class)->getViolationTypeOptions())
                    ->native(false),

                SelectFilter::make('student_violation_group_id')
                    ->label(__('student_violation.violations.filters.group'))
                    ->placeholder(__('student_violation.violations.filters.select_group'))
                    ->options(static fn (): array => app(StudentViolationService::class)->getViolationGroupOptions())
                    ->searchable()
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->toolbarActions([
                DeleteBulkAction::make()
                    ->label(__('student_violation.actions.delete'))
                    ->color('danger')
                    ->visible(static fn (): bool => self::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('student_violation.violations.modals.bulk_delete.heading'))
                    ->modalDescription(__('student_violation.violations.modals.bulk_delete.description'))
                    ->modalCancelActionLabel(__('student_violation.actions.cancel')),
            ])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('student_violation.actions.detail'))
                    ->url(static fn (StudentViolation $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                Action::make('delete')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('student_violation.actions.delete'))
                    ->visible(static fn (StudentViolation $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('student_violation.violations.modals.delete.heading'))
                    ->modalDescription(__('student_violation.violations.modals.delete.description'))
                    ->modalCancelActionLabel(__('student_violation.actions.cancel'))
                    ->action(static function (StudentViolation $record): void {
                        abort_unless(self::canDelete($record), 403);

                        app(StudentViolationService::class)->deleteViolation($record);

                        Notification::make()
                            ->success()
                            ->title(__('student_violation.violations.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('student_violation.violations.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentViolations::route('/'),
            'create' => CreateStudentViolation::route('/tambah'),
            'view' => ViewStudentViolation::route('/{record}'),
            'edit' => EditStudentViolation::route('/{record}/edit'),
        ];
    }
}
