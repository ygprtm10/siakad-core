<?php

namespace App\Filament\Academic\Resources\KmStudents;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\KmStudents\Pages\CreateKmStudent;
use App\Filament\Academic\Resources\KmStudents\Pages\EditKmStudent;
use App\Filament\Academic\Resources\KmStudents\Pages\ListKmStudents;
use App\Filament\Academic\Resources\KmStudents\Pages\ManageKmStudentGraduation;
use App\Filament\Academic\Resources\KmStudents\Pages\ManageKmStudentKrs;
use App\Filament\Academic\Resources\KmStudents\Pages\ViewKmStudent;
use App\Filament\Academic\Resources\KmStudents\Pages\ViewKmStudentKhs;
use App\Filament\Academic\Resources\KmStudents\Pages\ViewKmStudentSemesterHistory;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\KmStudent;
use App\Models\User;
use App\Services\Academic\KampusBerdampakService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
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
use Illuminate\Validation\Rules\Unique;

/**
 * SIM Akademik Kampus Berdampak > Mahasiswa (list-mahasiswakm).
 *
 * Exposes 5 left record sub-navigation tabs:
 * 1. Biodata (ViewKmStudent / EditKmStudent)
 * 2. KRS Mahasiswa (ManageKmStudentKrs)
 * 3. KHS Mahasiswa (ViewKmStudentKhs)
 * 4. Riwayat Semester (ViewKmStudentSemesterHistory)
 * 5. Kelulusan (ManageKmStudentGraduation)
 */
class KmStudentResource extends Resource
{
    protected static ?string $model = KmStudent::class;

    protected static ?string $slug = 'list-mahasiswakm';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.kampus_berdampak');
    }

    public static function getNavigationParentItem(): ?string
    {
        return null;
    }

    public static function getNavigationLabel(): string
    {
        return __('kampus_berdampak.students.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('kampus_berdampak.students.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('kampus_berdampak.students.plural_label');
    }

    public static function canManage(): bool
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

    public static function canViewAny(): bool
    {
        return self::canManage();
    }

    public static function canCreate(): bool
    {
        return self::canManage();
    }

    public static function canView(Model $record): bool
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
     * Register all 5 left record sub-navigation tabs.
     *
     * @return array<int, NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        $items = $page->generateNavigationItems([
            ViewKmStudent::class,
            ManageKmStudentKrs::class,
            ViewKmStudentKhs::class,
            ViewKmStudentSemesterHistory::class,
            ManageKmStudentGraduation::class,
        ]);

        if ($page instanceof EditKmStudent && isset($items[0])) {
            $items[0]->isActiveWhen(static fn (): bool => true);
        }

        return $items;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['entryAcademicPeriod', 'targetStudyProgram', 'plannedGraduationPeriod']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('kampus_berdampak.students.sections.biodata'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('nim')
                            ->label(__('kampus_berdampak.students.fields.nim'))
                            ->required()
                            ->maxLength(40)
                            ->unique(
                                table: KmStudent::class,
                                column: 'nim',
                                ignoreRecord: true,
                                modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule->where(
                                    'entry_academic_period_id',
                                    $get('entry_academic_period_id'),
                                ),
                            ),

                        TextInput::make('name')
                            ->label(__('kampus_berdampak.students.fields.name'))
                            ->required()
                            ->maxLength(180),

                        Select::make('gender')
                            ->label(__('kampus_berdampak.students.fields.gender'))
                            ->options(static fn (): array => KampusBerdampakService::genderOptions())
                            ->default('L')
                            ->native(false)
                            ->required(),

                        TextInput::make('birth_place')
                            ->label(__('kampus_berdampak.students.fields.birth_place'))
                            ->required()
                            ->maxLength(120),

                        DatePicker::make('birth_date')
                            ->label(__('kampus_berdampak.students.fields.birth_date'))
                            ->native(false)
                            ->displayFormat('d F Y')
                            ->required(),

                        Select::make('religion_code')
                            ->label(__('kampus_berdampak.students.fields.religion_code'))
                            ->options(static fn (): array => KampusBerdampakService::religionOptions())
                            ->searchable()
                            ->native(false)
                            ->required(),

                        TextInput::make('mother_name')
                            ->label(__('kampus_berdampak.students.fields.mother_name'))
                            ->required()
                            ->maxLength(180),

                        Select::make('entry_academic_period_id')
                            ->label(__('kampus_berdampak.students.fields.entry_academic_period'))
                            ->options(static fn (): array => app(KampusBerdampakService::class)->getAcademicPeriodOptions())
                            ->default(static fn (): ?int => app(KampusBerdampakService::class)->getActiveAcademicPeriod()?->getKey())
                            ->searchable()
                            ->native(false)
                            ->required(),

                        Select::make('target_study_program_id')
                            ->label(__('kampus_berdampak.students.fields.target_study_program'))
                            ->options(static fn (): array => app(KampusBerdampakService::class)->getStudyProgramOptions())
                            ->searchable()
                            ->native(false)
                            ->required(),

                        Select::make('planned_graduation_period_id')
                            ->label(__('kampus_berdampak.students.fields.planned_graduation_period'))
                            ->options(static fn (): array => app(KampusBerdampakService::class)->getAcademicPeriodOptions())
                            ->searchable()
                            ->native(false)
                            ->nullable(),

                        Select::make('status')
                            ->label(__('kampus_berdampak.students.fields.status'))
                            ->options(static fn (): array => KampusBerdampakService::studentStatusOptions())
                            ->default(KmStudent::STATUS_ACTIVE)
                            ->native(false)
                            ->required(),
                    ]),

                Section::make(__('kampus_berdampak.students.sections.origin_education'))
                    ->columns(2)
                    ->schema([
                        Select::make('origin_type')
                            ->label(__('kampus_berdampak.students.fields.origin_type'))
                            ->options(static fn (): array => KampusBerdampakService::originTypeOptions())
                            ->default(KmStudent::ORIGIN_DOMESTIC)
                            ->native(false)
                            ->required(),

                        TextInput::make('origin_university_code')
                            ->label(__('kampus_berdampak.students.fields.origin_university_code'))
                            ->maxLength(40),

                        TextInput::make('origin_university_name')
                            ->label(__('kampus_berdampak.students.fields.origin_university_name'))
                            ->required()
                            ->maxLength(255),

                        TextInput::make('origin_study_program_code')
                            ->label(__('kampus_berdampak.students.fields.origin_study_program_code'))
                            ->maxLength(40),

                        TextInput::make('origin_study_program_name')
                            ->label(__('kampus_berdampak.students.fields.origin_study_program_name'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),

                Section::make(__('kampus_berdampak.students.sections.administration'))
                    ->columns(2)
                    ->schema([
                        Select::make('nationality_code')
                            ->label(__('kampus_berdampak.students.fields.nationality_code'))
                            ->options(static fn (): array => app(KampusBerdampakService::class)->getCountryOptions())
                            ->default('IDN')
                            ->searchable()
                            ->native(false)
                            ->required(),

                        TextInput::make('nik')
                            ->label(__('kampus_berdampak.students.fields.nik'))
                            ->required()
                            ->maxLength(32),

                        TextInput::make('passport_number')
                            ->label(__('kampus_berdampak.students.fields.passport_number'))
                            ->maxLength(40),

                        TextInput::make('nisn')
                            ->label(__('kampus_berdampak.students.fields.nisn'))
                            ->required()
                            ->maxLength(20),

                        Select::make('province_code')
                            ->label(__('kampus_berdampak.students.fields.province_code'))
                            ->options(static fn (): array => app(KampusBerdampakService::class)->getProvinceOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(static function (Set $set): void {
                                $set('city_code', null);
                                $set('district_code', null);
                            })
                            ->required(),

                        Select::make('city_code')
                            ->label(__('kampus_berdampak.students.fields.city_code'))
                            ->options(static function (Get $get): array {
                                $options = app(KampusBerdampakService::class)->getCityOptions($get('province_code'));
                                $current = trim((string) ($get('city_code') ?? ''));
                                if ($current !== '' && ! array_key_exists($current, $options)) {
                                    $options[$current] = (string) ($get('city_name') ?: $current);
                                }

                                return $options;
                            })
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(static function (Set $set): void {
                                $set('district_code', null);
                            })
                            ->required(),

                        Select::make('district_code')
                            ->label(__('kampus_berdampak.students.fields.district_code'))
                            ->options(static function (Get $get): array {
                                $options = app(KampusBerdampakService::class)->getDistrictOptions($get('city_code'));
                                $current = trim((string) ($get('district_code') ?? ''));
                                if ($current !== '' && ! array_key_exists($current, $options)) {
                                    $options[$current] = (string) ($get('district_name') ?: $current);
                                }

                                return $options;
                            })
                            ->searchable()
                            ->native(false)
                            ->required(),

                        TextInput::make('village')
                            ->label(__('kampus_berdampak.students.fields.village'))
                            ->required()
                            ->maxLength(150),

                        TextInput::make('hamlet')
                            ->label(__('kampus_berdampak.students.fields.hamlet'))
                            ->maxLength(150),

                        Textarea::make('address')
                            ->label(__('kampus_berdampak.students.fields.address'))
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make(__('kampus_berdampak.students.sections.contact'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('phone')
                            ->label(__('kampus_berdampak.students.fields.phone'))
                            ->maxLength(40),

                        TextInput::make('email')
                            ->label(__('kampus_berdampak.students.fields.email'))
                            ->email()
                            ->required()
                            ->maxLength(180),

                        Toggle::make('is_email_verified')
                            ->label(__('kampus_berdampak.students.fields.is_email_verified'))
                            ->default(false),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('kampus_berdampak.students.sections.biodata'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('nim')->label(__('kampus_berdampak.students.fields.nim')),
                        TextEntry::make('name')->label(__('kampus_berdampak.students.fields.name')),
                        TextEntry::make('gender')
                            ->label(__('kampus_berdampak.students.fields.gender'))
                            ->formatStateUsing(static fn (?string $state): string => KampusBerdampakService::genderOptions()[(string) $state] ?? (string) ($state ?? '-')),
                        TextEntry::make('birth_place')->label(__('kampus_berdampak.students.fields.birth_place')),
                        TextEntry::make('birth_date')
                            ->label(__('kampus_berdampak.students.fields.birth_date'))
                            ->date('d F Y'),
                        TextEntry::make('religion_code')
                            ->label(__('kampus_berdampak.students.fields.religion_code'))
                            ->formatStateUsing(static fn (?string $state): string => KampusBerdampakService::religionOptions()[(string) $state] ?? (string) ($state ?? '-')),
                        TextEntry::make('mother_name')->label(__('kampus_berdampak.students.fields.mother_name')),
                        TextEntry::make('entryAcademicPeriod.name')
                            ->label(__('kampus_berdampak.students.fields.entry_academic_period'))
                            ->placeholder('-'),
                        TextEntry::make('targetStudyProgram.formatted_name')
                            ->label(__('kampus_berdampak.students.fields.target_study_program'))
                            ->placeholder('-'),
                        TextEntry::make('plannedGraduationPeriod.name')
                            ->label(__('kampus_berdampak.students.fields.planned_graduation_period'))
                            ->placeholder('-'),
                        TextEntry::make('status_label')
                            ->label(__('kampus_berdampak.students.fields.status'))
                            ->badge()
                            ->color(static fn (KmStudent $record): string => $record->status_color),
                    ]),

                Section::make(__('kampus_berdampak.students.sections.origin_education'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('origin_type_label')->label(__('kampus_berdampak.students.fields.origin_type')),
                        TextEntry::make('origin_university_code')
                            ->label(__('kampus_berdampak.students.fields.origin_university_code'))
                            ->placeholder('-'),
                        TextEntry::make('origin_university_name')->label(__('kampus_berdampak.students.fields.origin_university_name')),
                        TextEntry::make('origin_study_program_code')
                            ->label(__('kampus_berdampak.students.fields.origin_study_program_code'))
                            ->placeholder('-'),
                        TextEntry::make('origin_study_program_name')
                            ->label(__('kampus_berdampak.students.fields.origin_study_program_name'))
                            ->columnSpanFull(),
                    ]),

                Section::make(__('kampus_berdampak.students.sections.administration'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('nationality_code')->label(__('kampus_berdampak.students.fields.nationality_code')),
                        TextEntry::make('nik')->label(__('kampus_berdampak.students.fields.nik')),
                        TextEntry::make('passport_number')
                            ->label(__('kampus_berdampak.students.fields.passport_number'))
                            ->placeholder('-'),
                        TextEntry::make('nisn')->label(__('kampus_berdampak.students.fields.nisn')),
                        TextEntry::make('province_name')
                            ->label(__('kampus_berdampak.students.fields.province_code'))
                            ->formatStateUsing(static fn (?string $state, KmStudent $record): string => $state ?: (string) $record->province_code),
                        TextEntry::make('city_name')
                            ->label(__('kampus_berdampak.students.fields.city_code'))
                            ->formatStateUsing(static fn (?string $state, KmStudent $record): string => $state ?: (string) $record->city_code),
                        TextEntry::make('district_name')
                            ->label(__('kampus_berdampak.students.fields.district_code'))
                            ->formatStateUsing(static fn (?string $state, KmStudent $record): string => $state ?: (string) $record->district_code),
                        TextEntry::make('village')->label(__('kampus_berdampak.students.fields.village')),
                        TextEntry::make('hamlet')
                            ->label(__('kampus_berdampak.students.fields.hamlet'))
                            ->placeholder('-'),
                        TextEntry::make('address')
                            ->label(__('kampus_berdampak.students.fields.address'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),

                Section::make(__('kampus_berdampak.students.sections.contact'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('phone')
                            ->label(__('kampus_berdampak.students.fields.phone'))
                            ->placeholder('-'),
                        TextEntry::make('email')->label(__('kampus_berdampak.students.fields.email')),
                        IconEntry::make('is_email_verified')
                            ->label(__('kampus_berdampak.students.fields.is_email_verified'))
                            ->boolean(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('kampus_berdampak.students.search_placeholder'))
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->filters([
                SelectFilter::make('target_study_program_id')
                    ->label(__('kampus_berdampak.students.filters.target_study_program'))
                    ->placeholder(__('kampus_berdampak.students.all_option'))
                    ->options(static fn (): array => app(KampusBerdampakService::class)->getStudyProgramOptions())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('origin_type')
                    ->label(__('kampus_berdampak.students.filters.origin_type'))
                    ->placeholder(__('kampus_berdampak.students.all_option'))
                    ->options(static fn (): array => KampusBerdampakService::originTypeOptions())
                    ->native(false),

                SelectFilter::make('entry_academic_period_id')
                    ->label(__('kampus_berdampak.students.filters.entry_period'))
                    ->placeholder(__('kampus_berdampak.students.all_option'))
                    ->options(static fn (): array => app(KampusBerdampakService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('is_email_verified')
                    ->label(__('kampus_berdampak.students.filters.email_status'))
                    ->placeholder(__('kampus_berdampak.students.all_option'))
                    ->options([
                        '1' => __('kampus_berdampak.email_statuses.verified'),
                        '0' => __('kampus_berdampak.email_statuses.unverified'),
                    ])
                    ->native(false),

                SelectFilter::make('status')
                    ->label(__('kampus_berdampak.students.filters.status'))
                    ->placeholder(__('kampus_berdampak.students.all_option'))
                    ->options(static fn (): array => KampusBerdampakService::studentStatusOptions())
                    ->native(false),

                SelectFilter::make('planned_graduation_period_id')
                    ->label(__('kampus_berdampak.students.filters.planned_graduation_period'))
                    ->placeholder(__('kampus_berdampak.students.all_option'))
                    ->options(static fn (): array => app(KampusBerdampakService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->modifyFormFieldUsing(static fn (Select $field): Select => $field->helperText(
                        __('kampus_berdampak.students.active_period_helper', [
                            'period' => app(KampusBerdampakService::class)->getActiveAcademicPeriodLabel(),
                        ]),
                    )),
            ])
            ->columns([
                TextColumn::make('nim')
                    ->label(__('kampus_berdampak.students.columns.nim'))
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),

                TextColumn::make('name')
                    ->label(__('kampus_berdampak.students.columns.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('origin_university_name')
                    ->label(__('kampus_berdampak.students.columns.origin_university'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('origin_study_program_name')
                    ->label(__('kampus_berdampak.students.columns.origin_study_program'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('entryAcademicPeriod.name')
                    ->label(__('kampus_berdampak.students.columns.entry_period'))
                    ->placeholder('-'),

                TextColumn::make('targetStudyProgram.formatted_name')
                    ->label(__('kampus_berdampak.students.columns.target_study_program'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('status_label')
                    ->label(__('kampus_berdampak.students.columns.status'))
                    ->badge()
                    ->color(static fn (KmStudent $record): string => $record->status_color),
            ])
            ->recordActionsColumnLabel(__('kampus_berdampak.students.columns.actions'))
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('kampus_berdampak.actions.detail'))
                    ->url(static fn (KmStudent $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('kampus_berdampak.actions.delete'))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('kampus_berdampak.students.modals.delete_heading'))
                    ->modalDescription(__('kampus_berdampak.students.modals.delete_description'))
                    ->modalCancelActionLabel(__('kampus_berdampak.actions.cancel'))
                    ->visible(static fn (KmStudent $record): bool => self::canDelete($record)),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()
                    ->label(__('kampus_berdampak.actions.delete'))
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->requiresConfirmation()
                    ->modalHeading(__('kampus_berdampak.students.modals.bulk_delete_heading'))
                    ->modalDescription(__('kampus_berdampak.students.modals.bulk_delete_description'))
                    ->modalCancelActionLabel(__('kampus_berdampak.actions.cancel'))
                    ->visible(static fn (): bool => self::canManage()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKmStudents::route('/'),
            'create' => CreateKmStudent::route('/tambah'),
            'view' => ViewKmStudent::route('/{record}'),
            'edit' => EditKmStudent::route('/{record}/edit'),
            'krs' => ManageKmStudentKrs::route('/{record}/krs'),
            'khs' => ViewKmStudentKhs::route('/{record}/khs'),
            'semester-history' => ViewKmStudentSemesterHistory::route('/{record}/riwayat-semester'),
            'graduation' => ManageKmStudentGraduation::route('/{record}/kelulusan'),
        ];
    }
}
