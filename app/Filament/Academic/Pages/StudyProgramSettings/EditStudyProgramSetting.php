<?php

namespace App\Filament\Academic\Pages\StudyProgramSettings;

use App\Enums\UserRole;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\StudyProgramSettingService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Editable 4-tab detail form page for SIM Akademik Setting > Setting Prodi
 * (data-settingprodi/edit/{period}/{unitType}/{unitId}) with descendant cascade support.
 *
 * @property-read Schema $form
 */
class EditStudyProgramSetting extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'data-settingprodi/edit/{period}/{unitType}/{unitId}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.academic.pages.study-program-settings.edit-study-program-setting';

    public int $periodId = 0;

    public string $periodName = '';

    public string $unitType = AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM;

    public int $unitId = 0;

    public string $unitLabel = '';

    public bool $isProdi = false;

    /**
     * Form state bag storing editable per-unit setting values across all 4 tabs.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.study_program_settings.titles.detail');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && $user->hasAnyRole(UserRole::academicStaffRoles());
    }

    public function mount(int $period, string $unitType, int $unitId): void
    {
        $academicPeriod = AcademicPeriod::query()->find($period);
        abort_unless($academicPeriod instanceof AcademicPeriod, 404);

        $service = app(StudyProgramSettingService::class);
        $summary = $service->resolveUnitSummary($unitType, $unitId);
        abort_unless($summary !== null, 404);

        $setting = $service->getOrCreateSetting((int) $academicPeriod->getKey(), $unitType, $unitId);

        $this->periodId = (int) $academicPeriod->getKey();
        $this->periodName = (string) $academicPeriod->name;
        $this->unitType = $summary['unit_type'];
        $this->unitId = $summary['unit_id'];
        $this->unitLabel = $summary['label'];
        $this->isProdi = $summary['is_prodi'];

        $formState = $setting->toCascadeAttributes();
        $formState['new_student_curriculum_year'] = $this->isProdi
            ? $setting->new_student_curriculum_year
            : null;

        $this->form->fill($formState);
    }

    /**
     * Top-right header actions: Back to List (cyan), Save (green), and Cancel (amber).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.study_program_settings.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => ListStudyProgramSettings::getUrl(['period' => $this->periodId], panel: 'academic')),
            Action::make('save')
                ->label(__('academic.study_program_settings.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),
            Action::make('cancel')
                ->label(__('academic.study_program_settings.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(fn (): string => $this->getViewUrl()),
        ];
    }

    /**
     * Native Filament 5 editable form with unit/period header and 4 SEVIMA setting tabs.
     */
    public function form(Schema $schema): Schema
    {
        $curriculumField = $this->isProdi
            ? Select::make('new_student_curriculum_year')
                ->label(__('academic.study_program_settings.fields.new_student_curriculum_year'))
                ->placeholder(__('academic.study_program_settings.placeholders.select_curriculum'))
                ->options(static fn (): array => app(StudyProgramSettingService::class)->buildCurriculumYearOptions())
                ->searchable()
                ->native(false)
                ->nullable()
            : TextEntry::make('curriculum_blank_display')
                ->label(__('academic.study_program_settings.fields.new_student_curriculum_year'))
                ->state(null)
                ->placeholder('');

        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Callout::make(__('academic.study_program_settings.modals.cascade_heading'))
                    ->warning()
                    ->description(__('academic.study_program_settings.modals.cascade_description'))
                    ->visible(fn (): bool => ! $this->isProdi)
                    ->columnSpanFull(),

                Section::make(__('academic.study_program_settings.sections.summary'))
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('period_display')
                            ->label(__('academic.study_program_settings.fields.period'))
                            ->state(fn (): string => $this->periodName)
                            ->placeholder('-'),
                        TextEntry::make('unit_display')
                            ->label(__('academic.study_program_settings.fields.study_program'))
                            ->state(fn (): string => $this->unitLabel)
                            ->placeholder('-'),
                        $curriculumField,
                    ]),

                Tabs::make('study_program_setting_edit_tabs')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('academic.study_program_settings.tabs.krs_validation'))
                            ->icon(Heroicon::OutlinedClipboardDocumentList)
                            ->columns(2)
                            ->schema([
                                Group::make()->schema([
                                    Toggle::make('is_krs_open')
                                        ->label(__('academic.study_program_settings.fields.is_krs_open')),
                                    $this->makeDatePicker('krs_start_date'),
                                    $this->makeDatePicker('krs_end_date', 'krs_start_date'),
                                    $this->makeDatePicker('krs_print_date'),
                                    Toggle::make('is_krs_validation_open')
                                        ->label(__('academic.study_program_settings.fields.is_krs_validation_open')),
                                ]),
                                Group::make()->schema([
                                    $this->makeDatePicker('krs_validation_start_date'),
                                    $this->makeDatePicker('krs_validation_end_date', 'krs_validation_start_date'),
                                    Toggle::make('show_lecturer_on_krs')
                                        ->label(__('academic.study_program_settings.fields.show_lecturer_on_krs')),
                                    Toggle::make('is_krs_print_open')
                                        ->label(__('academic.study_program_settings.fields.is_krs_print_open')),
                                ]),
                            ]),

                        Tab::make(__('academic.study_program_settings.tabs.khs_grading'))
                            ->icon(Heroicon::OutlinedDocumentChartBar)
                            ->columns(2)
                            ->schema([
                                Group::make()->schema([
                                    Toggle::make('is_khs_open')
                                        ->label(__('academic.study_program_settings.fields.is_khs_open')),
                                    $this->makeDatePicker('khs_start_date'),
                                    $this->makeDatePicker('khs_end_date', 'khs_start_date'),
                                    $this->makeDatePicker('khs_print_date'),
                                ]),
                                Group::make()->schema([
                                    Toggle::make('is_grading_open')
                                        ->label(__('academic.study_program_settings.fields.is_grading_open')),
                                    Toggle::make('can_lecturer_edit_grade_weight')
                                        ->label(__('academic.study_program_settings.fields.can_lecturer_edit_grade_weight')),
                                    $this->makeDatePicker('grading_start_date'),
                                    $this->makeDatePicker('grading_end_date', 'grading_start_date'),
                                ]),
                            ]),

                        Tab::make(__('academic.study_program_settings.tabs.exams'))
                            ->icon(Heroicon::OutlinedAcademicCap)
                            ->columns(2)
                            ->schema([
                                Group::make()->schema([
                                    Toggle::make('is_midterm_card_print_open')
                                        ->label(__('academic.study_program_settings.fields.is_midterm_card_print_open')),
                                    $this->makeDatePicker('midterm_card_start_date'),
                                    $this->makeDatePicker('midterm_card_end_date', 'midterm_card_start_date'),
                                    $this->makeDatePicker('midterm_card_print_date'),
                                    TextInput::make('midterm_min_attendance_percent')
                                        ->label(__('academic.study_program_settings.fields.midterm_min_attendance_percent'))
                                        ->numeric()
                                        ->integer()
                                        ->minValue(0)
                                        ->maxValue(100)
                                        ->suffix('%')
                                        ->default(50)
                                        ->required(),
                                ]),
                                Group::make()->schema([
                                    TextInput::make('final_exam_min_attendance_percent')
                                        ->label(__('academic.study_program_settings.fields.final_exam_min_attendance_percent'))
                                        ->numeric()
                                        ->integer()
                                        ->minValue(0)
                                        ->maxValue(100)
                                        ->suffix('%')
                                        ->default(15)
                                        ->required(),
                                    Toggle::make('is_final_exam_card_print_open')
                                        ->label(__('academic.study_program_settings.fields.is_final_exam_card_print_open')),
                                    $this->makeDatePicker('final_exam_card_start_date'),
                                    $this->makeDatePicker('final_exam_card_end_date', 'final_exam_card_start_date'),
                                    $this->makeDatePicker('final_exam_card_print_date'),
                                ]),
                            ]),

                        Tab::make(__('academic.study_program_settings.tabs.others'))
                            ->icon(Heroicon::OutlinedCog6Tooth)
                            ->columns(2)
                            ->schema([
                                Group::make()->schema([
                                    Toggle::make('is_biodata_edit_open')
                                        ->label(__('academic.study_program_settings.fields.is_biodata_edit_open'))
                                        ->helperText(__('academic.study_program_settings.helpers.is_biodata_edit_open')),
                                    Toggle::make('is_questionnaire_open')
                                        ->label(__('academic.study_program_settings.fields.is_questionnaire_open')),
                                    $this->makeDatePicker('questionnaire_start_date'),
                                    $this->makeDatePicker('questionnaire_end_date', 'questionnaire_start_date'),
                                ]),
                                Group::make()->schema([
                                    Toggle::make('can_lecturer_generate_meetings')
                                        ->label(__('academic.study_program_settings.fields.can_lecturer_generate_meetings')),
                                    TextInput::make('meeting_count')
                                        ->label(__('academic.study_program_settings.fields.meeting_count'))
                                        ->numeric()
                                        ->integer()
                                        ->minValue(1)
                                        ->default(16)
                                        ->required(),
                                    TextInput::make('lecturer_attendance_change_limit_days')
                                        ->label(__('academic.study_program_settings.fields.lecturer_attendance_change_limit_days'))
                                        ->placeholder(__('academic.study_program_settings.placeholders.days_limit'))
                                        ->numeric()
                                        ->integer()
                                        ->minValue(0)
                                        ->suffix(__('academic.study_program_settings.units.days'))
                                        ->nullable(),
                                    Toggle::make('is_class_leader_setting_open')
                                        ->label(__('academic.study_program_settings.fields.is_class_leader_setting_open')),
                                ]),
                            ]),
                    ]),
            ]);
    }

    /**
     * Validate paired date ranges, save atomically with descendant cascade, and return to the View page.
     *
     * @throws ValidationException
     */
    public function save(): void
    {
        $state = $this->form->getState();

        $this->validateDateRangePairs($state);

        app(StudyProgramSettingService::class)->updateWithCascade(
            $this->periodId,
            $this->unitType,
            $this->unitId,
            $state,
        );

        Notification::make()
            ->success()
            ->title($this->isProdi
                ? __('academic.study_program_settings.notifications.saved')
                : __('academic.study_program_settings.notifications.saved_cascade'))
            ->send();

        $this->redirect($this->getViewUrl());
    }

    /**
     * Build a standardized Filament 5 DatePicker with d-m-Y display format and optional paired-date rule.
     */
    private function makeDatePicker(string $field, ?string $afterOrEqualField = null): DatePicker
    {
        $picker = DatePicker::make($field)
            ->label(__('academic.study_program_settings.fields.'.$field))
            ->displayFormat('d-m-Y')
            ->placeholder(__('academic.study_program_settings.placeholders.date'))
            ->native(false)
            ->nullable();

        if ($afterOrEqualField !== null) {
            $picker->rule(
                'after_or_equal:data.'.$afterOrEqualField,
                static fn (Get $get): bool => filled($get($afterOrEqualField)) && filled($get($field)),
            );
        }

        return $picker;
    }

    /**
     * Explicitly enforce end_date >= start_date across all 7 paired date windows.
     *
     * @param  array<string, mixed>  $state
     *
     * @throws ValidationException
     */
    private function validateDateRangePairs(array $state): void
    {
        $errors = [];

        foreach (AcademicUnitSetting::DATE_RANGE_PAIRS as $pair) {
            $startField = $pair['start'];
            $endField = $pair['end'];

            $rawStart = $state[$startField] ?? null;
            $rawEnd = $state[$endField] ?? null;

            if (blank($rawStart) || blank($rawEnd)) {
                continue;
            }

            $startDate = Carbon::parse((string) $rawStart)->startOfDay();
            $endDate = Carbon::parse((string) $rawEnd)->startOfDay();

            if ($endDate->lt($startDate)) {
                $errors['data.'.$endField] = __('academic.study_program_settings.validation.end_date_after_or_equal', [
                    'start' => __('academic.study_program_settings.fields.'.$startField),
                    'end' => __('academic.study_program_settings.fields.'.$endField),
                ]);
            }
        }

        if ($errors !== []) {
            Notification::make()
                ->danger()
                ->title((string) reset($errors))
                ->send();

            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Build the URL back to the read-only View page for the current unit and period.
     */
    private function getViewUrl(): string
    {
        return ViewStudyProgramSetting::getUrl([
            'period' => $this->periodId,
            'unitType' => $this->unitType,
            'unitId' => $this->unitId,
        ], panel: 'academic');
    }
}
