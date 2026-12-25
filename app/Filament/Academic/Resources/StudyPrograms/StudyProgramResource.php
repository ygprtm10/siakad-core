<?php

namespace App\Filament\Academic\Resources\StudyPrograms;

use App\Filament\Academic\Resources\StudyPrograms\Pages\CreateStudyProgram;
use App\Filament\Academic\Resources\StudyPrograms\Pages\EditStudyProgram;
use App\Filament\Academic\Resources\StudyPrograms\Pages\ListStudyPrograms;
use App\Filament\Academic\Resources\StudyPrograms\Pages\ViewStudyProgram;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\Reference\StudyProgram;
use App\Services\Academic\AcademicOfficialSuggestionService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

/**
 * Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perguruan Tinggi
 * for managing study programs (ref_study_programs), automatically unit-scoped.
 */
class StudyProgramResource extends Resource
{
    protected static ?string $model = StudyProgram::class;

    protected static ?string $slug = 'list-prodi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.data_pelengkap');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.university_profile.nav_parent');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.higher_education.study_programs.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.study_programs.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.study_programs.plural_label');
    }

    /**
     * Combine university education level options with standard PDDikti degree levels.
     *
     * @return array<string, string>
     */
    public static function degreeLevelOptions(): array
    {
        $defaults = [
            'D3' => 'D3 - Diploma 3',
            'D4' => 'D4 - Diploma 4',
            'S1' => 'S1 - Strata 1',
            'S2' => 'S2 - Strata 2',
            'S3' => 'S3 - Strata 3',
            'Profesi' => 'Profesi',
        ];

        $fromDatabase = RefUniversityEducationLevel::query()
            ->orderBy('degree_code')
            ->get()
            ->mapWithKeys(static fn (RefUniversityEducationLevel $level): array => [
                $level->degree_code => $level->display_label,
            ])
            ->all();

        return array_merge($defaults, $fromDatabase);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.higher_education.study_programs.sections.identity'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                Select::make('faculty_id')
                                    ->label(__('academic.higher_education.study_programs.fields.faculty'))
                                    ->relationship('faculty', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->native(false)
                                    ->required(),
                                TextInput::make('code')
                                    ->label(__('academic.higher_education.study_programs.fields.code'))
                                    ->required()
                                    ->maxLength(20)
                                    ->unique(ignoreRecord: true),
                                TextInput::make('name')
                                    ->label(__('academic.higher_education.study_programs.fields.name'))
                                    ->required()
                                    ->maxLength(150),
                                TextInput::make('name_en')
                                    ->label(__('academic.higher_education.study_programs.fields.name_en'))
                                    ->required()
                                    ->maxLength(180),
                                TextInput::make('short_name')
                                    ->label(__('academic.higher_education.study_programs.fields.short_name'))
                                    ->required()
                                    ->maxLength(80),
                                Select::make('degree_level')
                                    ->label(__('academic.higher_education.study_programs.fields.degree_level'))
                                    ->options(static fn (): array => self::degreeLevelOptions())
                                    ->default('S1')
                                    ->searchable()
                                    ->native(false)
                                    ->required(),
                                Select::make('established_period_id')
                                    ->label(__('academic.higher_education.study_programs.fields.established_period'))
                                    ->options(static fn (): array => AcademicPeriod::query()
                                        ->orderByDesc('code')
                                        ->get()
                                        ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                                            (int) $period->getKey() => sprintf('%s — %s', $period->code, $period->name),
                                        ])
                                        ->all())
                                    ->searchable()
                                    ->preload()
                                    ->native(false),
                                TextInput::make('establishment_permit_number')
                                    ->label(__('academic.higher_education.study_programs.fields.establishment_permit_number'))
                                    ->maxLength(100),
                                DatePicker::make('establishment_permit_date')
                                    ->label(__('academic.higher_education.study_programs.fields.establishment_permit_date'))
                                    ->native(false)
                                    ->displayFormat('d M Y'),
                            ]),
                        Group::make()
                            ->schema([
                                TextInput::make('degree_title')
                                    ->label(__('academic.higher_education.study_programs.fields.degree_title'))
                                    ->maxLength(120),
                                TextInput::make('degree_short_title')
                                    ->label(__('academic.higher_education.study_programs.fields.degree_short_title'))
                                    ->maxLength(40),
                                TextInput::make('degree_title_en')
                                    ->label(__('academic.higher_education.study_programs.fields.degree_title_en'))
                                    ->maxLength(120),
                                TextInput::make('degree_short_title_en')
                                    ->label(__('academic.higher_education.study_programs.fields.degree_short_title_en'))
                                    ->maxLength(40),
                                Radio::make('is_active')
                                    ->label(__('academic.higher_education.study_programs.fields.is_active'))
                                    ->options([
                                        1 => __('academic.higher_education.status.active'),
                                        0 => __('academic.higher_education.status.inactive'),
                                    ])
                                    ->default(1)
                                    ->inline()
                                    ->formatStateUsing(static fn (mixed $state): int => ($state === null || (bool) $state) ? 1 : 0)
                                    ->dehydrateStateUsing(static fn (mixed $state): bool => (bool) $state),
                                Radio::make('is_active_in_spmb')
                                    ->label(__('academic.higher_education.study_programs.fields.is_active_in_spmb'))
                                    ->options([
                                        1 => __('academic.higher_education.status.active'),
                                        0 => __('academic.higher_education.status.inactive'),
                                    ])
                                    ->default(1)
                                    ->inline()
                                    ->formatStateUsing(static fn (mixed $state): int => ($state === null || (bool) $state) ? 1 : 0)
                                    ->dehydrateStateUsing(static fn (mixed $state): bool => (bool) $state),
                                Toggle::make('is_lptk_registered')
                                    ->label(__('academic.higher_education.study_programs.fields.is_lptk_registered'))
                                    ->default(false),
                            ]),
                    ]),

                Section::make(__('academic.higher_education.study_programs.sections.officials'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->columns(2)
                    ->schema([
                        TextInput::make('head_of_program_name')
                            ->label(__('academic.higher_education.study_programs.fields.head_of_program_name'))
                            ->maxLength(150)
                            ->datalist(static fn (): array => app(AcademicOfficialSuggestionService::class)->getNameSuggestions()),
                        TextInput::make('secretary_of_program_name')
                            ->label(__('academic.higher_education.study_programs.fields.secretary_of_program_name'))
                            ->maxLength(150)
                            ->datalist(static fn (): array => app(AcademicOfficialSuggestionService::class)->getNameSuggestions()),
                    ]),

                Section::make(__('academic.higher_education.study_programs.sections.academic_info'))
                    ->icon(Heroicon::OutlinedBookOpen)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                TextInput::make('min_graduation_credits')
                                    ->label(__('academic.higher_education.study_programs.fields.min_graduation_credits'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(300)
                                    ->default(144)
                                    ->required(),
                                TextInput::make('min_graduation_gpa')
                                    ->label(__('academic.higher_education.study_programs.fields.min_graduation_gpa'))
                                    ->numeric()
                                    ->step(0.01)
                                    ->minValue(0)
                                    ->maxValue(4)
                                    ->default(2.00)
                                    ->required(),
                                Radio::make('is_thesis_required')
                                    ->label(__('academic.higher_education.study_programs.fields.is_thesis_required'))
                                    ->options([
                                        1 => __('academic.higher_education.status.yes'),
                                        0 => __('academic.higher_education.status.no'),
                                    ])
                                    ->default(1)
                                    ->inline()
                                    ->formatStateUsing(static fn (mixed $state): int => ($state === null || (bool) $state) ? 1 : 0)
                                    ->dehydrateStateUsing(static fn (mixed $state): bool => (bool) $state),
                                Select::make('thesis_type')
                                    ->label(__('academic.higher_education.study_programs.fields.thesis_type'))
                                    ->options(static fn (): array => StudyProgram::thesisTypeOptions())
                                    ->default('Skripsi')
                                    ->native(false)
                                    ->required(),
                                TextInput::make('transfer_credit_rule')
                                    ->label(__('academic.higher_education.study_programs.fields.transfer_credit_rule'))
                                    ->maxLength(150),
                            ]),
                        Group::make()
                            ->schema([
                                Select::make('max_thesis_supervisors')
                                    ->label(__('academic.higher_education.study_programs.fields.max_thesis_supervisors'))
                                    ->options([
                                        1 => '1',
                                        2 => '2',
                                        3 => '3',
                                        4 => '4',
                                        5 => '5',
                                    ])
                                    ->default(2)
                                    ->native(false)
                                    ->required(),
                                Select::make('max_thesis_examiners')
                                    ->label(__('academic.higher_education.study_programs.fields.max_thesis_examiners'))
                                    ->options([
                                        1 => '1',
                                        2 => '2',
                                        3 => '3',
                                        4 => '4',
                                        5 => '5',
                                        6 => '6',
                                    ])
                                    ->default(3)
                                    ->native(false)
                                    ->required(),
                                Select::make('previous_ips_period_mode')
                                    ->label(__('academic.higher_education.study_programs.fields.previous_ips_period_mode'))
                                    ->options(static fn (): array => StudyProgram::previousIpsPeriodModeOptions())
                                    ->default('active_period')
                                    ->native(false),
                                Radio::make('has_custom_grading_scale')
                                    ->label(__('academic.higher_education.study_programs.fields.has_custom_grading_scale'))
                                    ->options([
                                        1 => __('academic.higher_education.status.active'),
                                        0 => __('academic.higher_education.status.inactive'),
                                    ])
                                    ->default(0)
                                    ->inline()
                                    ->formatStateUsing(static fn (mixed $state): int => (bool) $state ? 1 : 0)
                                    ->dehydrateStateUsing(static fn (mixed $state): bool => (bool) $state),
                            ]),
                    ]),

                Section::make(__('academic.higher_education.study_programs.sections.accreditation'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->columns(2)
                    ->schema([
                        Select::make('accreditation_agency')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_agency'))
                            ->options(static fn (): array => StudyProgram::accreditationAgencyOptions())
                            ->searchable()
                            ->native(false),
                        Select::make('accreditation_rank')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_rank'))
                            ->options(static fn (): array => StudyProgram::accreditationRankOptions())
                            ->native(false),
                        TextInput::make('accreditation_score')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_score'))
                            ->maxLength(20),
                        TextInput::make('accreditation_decree_number')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_decree_number'))
                            ->maxLength(100),
                        DatePicker::make('accreditation_decree_date')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_decree_date'))
                            ->native(false)
                            ->displayFormat('d M Y'),
                        DatePicker::make('accreditation_valid_from')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_valid_from'))
                            ->native(false)
                            ->displayFormat('d M Y'),
                        DatePicker::make('accreditation_valid_until')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_valid_until'))
                            ->native(false)
                            ->displayFormat('d M Y'),
                        FileUpload::make('accreditation_certificate_path')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_certificate_path'))
                            ->helperText(__('academic.higher_education.study_programs.fields.accreditation_certificate_helper'))
                            ->disk('public')
                            ->directory('study-programs/accreditation')
                            ->visibility('public')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                            ->maxSize(2048)
                            ->downloadable()
                            ->openable()
                            ->columnSpanFull(),
                    ]),

                Section::make(__('academic.higher_education.study_programs.sections.contact'))
                    ->icon(Heroicon::OutlinedPhone)
                    ->columns(2)
                    ->schema([
                        Textarea::make('address')
                            ->label(__('academic.higher_education.study_programs.fields.address'))
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('phone')
                            ->label(__('academic.higher_education.study_programs.fields.phone'))
                            ->tel()
                            ->maxLength(50),
                        TextInput::make('email')
                            ->label(__('academic.higher_education.study_programs.fields.email'))
                            ->email()
                            ->maxLength(120),
                        TextInput::make('website')
                            ->label(__('academic.higher_education.study_programs.fields.website'))
                            ->url()
                            ->maxLength(180)
                            ->columnSpanFull(),
                    ]),

                Section::make(__('academic.higher_education.study_programs.sections.information'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->columns(1)
                    ->schema([
                        RichEditor::make('description')
                            ->label(__('academic.higher_education.study_programs.fields.description')),
                        RichEditor::make('vision')
                            ->label(__('academic.higher_education.study_programs.fields.vision')),
                        RichEditor::make('mission')
                            ->label(__('academic.higher_education.study_programs.fields.mission')),
                        RichEditor::make('competencies')
                            ->label(__('academic.higher_education.study_programs.fields.competencies')),
                        RichEditor::make('learning_outcomes')
                            ->label(__('academic.higher_education.study_programs.fields.learning_outcomes')),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.higher_education.study_programs.sections.identity'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('faculty.name')
                            ->label(__('academic.higher_education.study_programs.fields.faculty'))
                            ->placeholder('-'),
                        TextEntry::make('degree_title')
                            ->label(__('academic.higher_education.study_programs.fields.degree_title'))
                            ->placeholder('-'),
                        TextEntry::make('code')
                            ->label(__('academic.higher_education.study_programs.fields.code'))
                            ->placeholder('-'),
                        TextEntry::make('degree_short_title')
                            ->label(__('academic.higher_education.study_programs.fields.degree_short_title'))
                            ->placeholder('-'),
                        TextEntry::make('name')
                            ->label(__('academic.higher_education.study_programs.fields.name'))
                            ->placeholder('-'),
                        TextEntry::make('degree_title_en')
                            ->label(__('academic.higher_education.study_programs.fields.degree_title_en'))
                            ->placeholder('-'),
                        TextEntry::make('name_en')
                            ->label(__('academic.higher_education.study_programs.fields.name_en'))
                            ->placeholder('-'),
                        TextEntry::make('degree_short_title_en')
                            ->label(__('academic.higher_education.study_programs.fields.degree_short_title_en'))
                            ->placeholder('-'),
                        TextEntry::make('short_name')
                            ->label(__('academic.higher_education.study_programs.fields.short_name'))
                            ->placeholder('-'),
                        TextEntry::make('is_active')
                            ->label(__('academic.higher_education.study_programs.fields.is_active'))
                            ->formatStateUsing(static fn (bool $state): string => $state
                                ? __('academic.higher_education.status.active')
                                : __('academic.higher_education.status.inactive'))
                            ->badge()
                            ->color(static fn (bool $state): string => $state ? 'success' : 'danger'),
                        TextEntry::make('degree_level')
                            ->label(__('academic.higher_education.study_programs.fields.degree_level'))
                            ->badge()
                            ->color('info')
                            ->placeholder('-'),
                        TextEntry::make('is_active_in_spmb')
                            ->label(__('academic.higher_education.study_programs.fields.is_active_in_spmb'))
                            ->formatStateUsing(static fn (bool $state): string => $state
                                ? __('academic.higher_education.status.active')
                                : __('academic.higher_education.status.inactive'))
                            ->badge()
                            ->color(static fn (bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('established_period_label')
                            ->label(__('academic.higher_education.study_programs.fields.established_period'))
                            ->placeholder('-'),
                        IconEntry::make('is_lptk_registered')
                            ->label(__('academic.higher_education.study_programs.fields.is_lptk_registered'))
                            ->boolean(),
                        TextEntry::make('establishment_permit_number')
                            ->label(__('academic.higher_education.study_programs.fields.establishment_permit_number'))
                            ->placeholder('-'),
                        TextEntry::make('establishment_permit_date')
                            ->label(__('academic.higher_education.study_programs.fields.establishment_permit_date'))
                            ->date('d M Y')
                            ->placeholder('-'),
                    ]),

                Section::make(__('academic.higher_education.study_programs.sections.officials'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('head_of_program_name')
                            ->label(__('academic.higher_education.study_programs.fields.head_of_program_name'))
                            ->placeholder('-'),
                        TextEntry::make('secretary_of_program_name')
                            ->label(__('academic.higher_education.study_programs.fields.secretary_of_program_name'))
                            ->placeholder('-'),
                    ]),

                Section::make(__('academic.higher_education.study_programs.sections.academic_info'))
                    ->icon(Heroicon::OutlinedBookOpen)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('min_graduation_credits')
                            ->label(__('academic.higher_education.study_programs.fields.min_graduation_credits'))
                            ->placeholder('-'),
                        TextEntry::make('max_thesis_supervisors')
                            ->label(__('academic.higher_education.study_programs.fields.max_thesis_supervisors'))
                            ->placeholder('-'),
                        TextEntry::make('min_graduation_gpa')
                            ->label(__('academic.higher_education.study_programs.fields.min_graduation_gpa'))
                            ->placeholder('-'),
                        TextEntry::make('max_thesis_examiners')
                            ->label(__('academic.higher_education.study_programs.fields.max_thesis_examiners'))
                            ->placeholder('-'),
                        TextEntry::make('is_thesis_required')
                            ->label(__('academic.higher_education.study_programs.fields.is_thesis_required'))
                            ->formatStateUsing(static fn (bool $state): string => $state
                                ? __('academic.higher_education.status.yes')
                                : __('academic.higher_education.status.no'))
                            ->badge()
                            ->color(static fn (bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('previous_ips_period_mode')
                            ->label(__('academic.higher_education.study_programs.fields.previous_ips_period_mode'))
                            ->formatStateUsing(static fn (?string $state): ?string => $state
                                ? (StudyProgram::previousIpsPeriodModeOptions()[$state] ?? $state)
                                : null)
                            ->placeholder('-'),
                        TextEntry::make('thesis_type')
                            ->label(__('academic.higher_education.study_programs.fields.thesis_type'))
                            ->placeholder('-'),
                        TextEntry::make('has_custom_grading_scale')
                            ->label(__('academic.higher_education.study_programs.fields.has_custom_grading_scale'))
                            ->formatStateUsing(static fn (bool $state): string => $state
                                ? __('academic.higher_education.status.active')
                                : __('academic.higher_education.status.inactive'))
                            ->badge()
                            ->color(static fn (bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('transfer_credit_rule')
                            ->label(__('academic.higher_education.study_programs.fields.transfer_credit_rule'))
                            ->placeholder('-'),
                    ]),

                Section::make(__('academic.higher_education.study_programs.sections.accreditation'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('accreditation_agency')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_agency'))
                            ->placeholder('-'),
                        TextEntry::make('accreditation_rank')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_rank'))
                            ->badge()
                            ->color('success')
                            ->placeholder('-'),
                        TextEntry::make('accreditation_score')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_score'))
                            ->placeholder('-'),
                        TextEntry::make('accreditation_decree_number')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_decree_number'))
                            ->placeholder('-'),
                        TextEntry::make('accreditation_decree_date')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_decree_date'))
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('accreditation_valid_from')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_valid_from'))
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('accreditation_valid_until')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_valid_until'))
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('accreditation_certificate_path')
                            ->label(__('academic.higher_education.study_programs.fields.accreditation_certificate_path'))
                            ->formatStateUsing(static fn (?string $state): ?string => filled($state)
                                ? __('academic.higher_education.actions.download_certificate')
                                : null)
                            ->icon(static fn (?string $state): ?Heroicon => filled($state)
                                ? Heroicon::OutlinedDocumentArrowDown
                                : null)
                            ->color(static fn (?string $state): ?string => filled($state) ? 'primary' : null)
                            ->url(
                                static fn (?string $state): ?string => filled($state)
                                    ? Storage::disk('public')->url($state)
                                    : null,
                                shouldOpenInNewTab: true,
                            )
                            ->placeholder('-'),
                    ]),

                Section::make(__('academic.higher_education.study_programs.sections.contact'))
                    ->icon(Heroicon::OutlinedPhone)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('address')
                            ->label(__('academic.higher_education.study_programs.fields.address'))
                            ->columnSpanFull()
                            ->placeholder('-'),
                        TextEntry::make('phone')
                            ->label(__('academic.higher_education.study_programs.fields.phone'))
                            ->placeholder('-'),
                        TextEntry::make('email')
                            ->label(__('academic.higher_education.study_programs.fields.email'))
                            ->placeholder('-'),
                        TextEntry::make('website')
                            ->label(__('academic.higher_education.study_programs.fields.website'))
                            ->color(static fn (?string $state): ?string => filled($state) ? 'primary' : null)
                            ->url(
                                static fn (?string $state): ?string => filled($state) ? $state : null,
                                shouldOpenInNewTab: true,
                            )
                            ->columnSpanFull()
                            ->placeholder('-'),
                    ]),

                Section::make(__('academic.higher_education.study_programs.sections.information'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->columns(1)
                    ->schema([
                        TextEntry::make('description')
                            ->label(__('academic.higher_education.study_programs.fields.description'))
                            ->html()
                            ->prose()
                            ->placeholder('-'),
                        TextEntry::make('vision')
                            ->label(__('academic.higher_education.study_programs.fields.vision'))
                            ->html()
                            ->prose()
                            ->placeholder('-'),
                        TextEntry::make('mission')
                            ->label(__('academic.higher_education.study_programs.fields.mission'))
                            ->html()
                            ->prose()
                            ->placeholder('-'),
                        TextEntry::make('competencies')
                            ->label(__('academic.higher_education.study_programs.fields.competencies'))
                            ->html()
                            ->prose()
                            ->placeholder('-'),
                        TextEntry::make('learning_outcomes')
                            ->label(__('academic.higher_education.study_programs.fields.learning_outcomes'))
                            ->html()
                            ->prose()
                            ->placeholder('-'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.higher_education.study_programs.columns.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.higher_education.study_programs.columns.name'))
                    ->formatStateUsing(static fn (string $state, StudyProgram $record): string => $record->formatted_name)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('short_name')
                    ->label(__('academic.higher_education.study_programs.columns.short_name'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('head_of_program_name')
                    ->label(__('academic.higher_education.study_programs.columns.head_of_program'))
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('faculty.name')
                    ->label(__('academic.higher_education.study_programs.columns.faculty'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label(__('academic.higher_education.study_programs.columns.status'))
                    ->formatStateUsing(static fn (bool $state): string => $state
                        ? __('academic.higher_education.status.active')
                        : __('academic.higher_education.status.inactive'))
                    ->badge()
                    ->color(static fn (bool $state): string => $state ? 'success' : 'danger')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('faculty_id')
                    ->label(__('academic.higher_education.study_programs.filters.work_unit'))
                    ->relationship('faculty', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('degree_level')
                    ->label(__('academic.higher_education.study_programs.filters.degree_level'))
                    ->options(static fn (): array => self::degreeLevelOptions()),
                SelectFilter::make('is_active')
                    ->label(__('academic.higher_education.study_programs.filters.status'))
                    ->options([
                        '1' => __('academic.higher_education.status.active'),
                        '0' => __('academic.higher_education.status.inactive'),
                    ])
                    ->query(static fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where('is_active', (bool) ((int) $data['value']))
                        : $query),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.higher_education.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudyPrograms::route('/'),
            'create' => CreateStudyProgram::route('/create'),
            'view' => ViewStudyProgram::route('/{record}'),
            'edit' => EditStudyProgram::route('/{record}/edit'),
        ];
    }
}
