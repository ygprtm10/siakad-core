<?php

namespace App\Filament\Academic\Pages\StudyProgramSettings;

use App\Enums\UserRole;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\StudyProgramSettingService;
use Filament\Actions\Action;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Read-only 4-tab detail view page for SIM Akademik Setting > Setting Prodi
 * (data-settingprodi/detail/{period}/{unitType}/{unitId}).
 *
 * @property-read Schema $settingInfolist
 */
class ViewStudyProgramSetting extends Page
{
    protected static ?string $slug = 'data-settingprodi/detail/{period}/{unitType}/{unitId}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.academic.pages.study-program-settings.view-study-program-setting';

    public int $periodId = 0;

    public string $periodName = '';

    public string $unitType = AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM;

    public int $unitId = 0;

    public string $unitLabel = '';

    public bool $isProdi = false;

    public int $settingId = 0;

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
        $this->settingId = (int) $setting->getKey();
    }

    /**
     * Header actions with Back to List and Edit (gated by SEVIMA cascade modal on non-prodi units).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        $editAction = Action::make('edit')
            ->label(__('academic.study_program_settings.actions.edit'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('warning');

        if ($this->isProdi) {
            $editAction->url(fn (): string => $this->getEditUrl());
        } else {
            $editAction
                ->modalIcon(Heroicon::OutlinedExclamationCircle)
                ->modalIconColor('warning')
                ->modalAlignment(Alignment::Center)
                ->modalHeading(__('academic.study_program_settings.modals.cascade_heading'))
                ->modalDescription(__('academic.study_program_settings.modals.cascade_description'))
                ->modalSubmitActionLabel(__('academic.study_program_settings.modals.ok'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('info'))
                ->modalCancelAction(false)
                ->action(fn () => $this->redirect($this->getEditUrl()));
        }

        return [
            Action::make('backToList')
                ->label(__('academic.study_program_settings.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => ListStudyProgramSettings::getUrl(['period' => $this->periodId], panel: 'academic')),
            $editAction,
        ];
    }

    /**
     * Native Filament 5 read-only schema with summary header and 4 SEVIMA setting tabs.
     */
    public function settingInfolist(Schema $schema): Schema
    {
        $setting = $this->resolveSetting();

        return $schema
            ->record($setting)
            ->columns(1)
            ->components([
                Section::make(__('academic.study_program_settings.sections.summary'))
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('period_display')
                            ->label(__('academic.study_program_settings.fields.period'))
                            ->state($this->periodName)
                            ->placeholder('-'),
                        TextEntry::make('unit_display')
                            ->label(__('academic.study_program_settings.fields.study_program'))
                            ->state($this->unitLabel)
                            ->placeholder('-'),
                        TextEntry::make('new_student_curriculum_year')
                            ->label(__('academic.study_program_settings.fields.new_student_curriculum_year'))
                            ->state($this->isProdi ? $setting->new_student_curriculum_year : null)
                            ->placeholder($this->isProdi ? '-' : ''),
                    ]),

                Tabs::make('study_program_setting_view_tabs')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('academic.study_program_settings.tabs.krs_validation'))
                            ->icon(Heroicon::OutlinedClipboardDocumentList)
                            ->columns(2)
                            ->schema([
                                Group::make()->schema([
                                    IconEntry::make('is_krs_open')
                                        ->label(__('academic.study_program_settings.fields.is_krs_open'))
                                        ->boolean(),
                                    TextEntry::make('krs_start_date')
                                        ->label(__('academic.study_program_settings.fields.krs_start_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                    TextEntry::make('krs_end_date')
                                        ->label(__('academic.study_program_settings.fields.krs_end_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                    TextEntry::make('krs_print_date')
                                        ->label(__('academic.study_program_settings.fields.krs_print_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                    IconEntry::make('is_krs_validation_open')
                                        ->label(__('academic.study_program_settings.fields.is_krs_validation_open'))
                                        ->boolean(),
                                ]),
                                Group::make()->schema([
                                    TextEntry::make('krs_validation_start_date')
                                        ->label(__('academic.study_program_settings.fields.krs_validation_start_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                    TextEntry::make('krs_validation_end_date')
                                        ->label(__('academic.study_program_settings.fields.krs_validation_end_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                    IconEntry::make('show_lecturer_on_krs')
                                        ->label(__('academic.study_program_settings.fields.show_lecturer_on_krs'))
                                        ->boolean(),
                                    IconEntry::make('is_krs_print_open')
                                        ->label(__('academic.study_program_settings.fields.is_krs_print_open'))
                                        ->boolean(),
                                ]),
                            ]),

                        Tab::make(__('academic.study_program_settings.tabs.khs_grading'))
                            ->icon(Heroicon::OutlinedDocumentChartBar)
                            ->columns(2)
                            ->schema([
                                Group::make()->schema([
                                    IconEntry::make('is_khs_open')
                                        ->label(__('academic.study_program_settings.fields.is_khs_open'))
                                        ->boolean(),
                                    TextEntry::make('khs_start_date')
                                        ->label(__('academic.study_program_settings.fields.khs_start_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                    TextEntry::make('khs_end_date')
                                        ->label(__('academic.study_program_settings.fields.khs_end_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                    TextEntry::make('khs_print_date')
                                        ->label(__('academic.study_program_settings.fields.khs_print_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                ]),
                                Group::make()->schema([
                                    IconEntry::make('is_grading_open')
                                        ->label(__('academic.study_program_settings.fields.is_grading_open'))
                                        ->boolean(),
                                    IconEntry::make('can_lecturer_edit_grade_weight')
                                        ->label(__('academic.study_program_settings.fields.can_lecturer_edit_grade_weight'))
                                        ->boolean(),
                                    TextEntry::make('grading_start_date')
                                        ->label(__('academic.study_program_settings.fields.grading_start_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                    TextEntry::make('grading_end_date')
                                        ->label(__('academic.study_program_settings.fields.grading_end_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                ]),
                            ]),

                        Tab::make(__('academic.study_program_settings.tabs.exams'))
                            ->icon(Heroicon::OutlinedAcademicCap)
                            ->columns(2)
                            ->schema([
                                Group::make()->schema([
                                    IconEntry::make('is_midterm_card_print_open')
                                        ->label(__('academic.study_program_settings.fields.is_midterm_card_print_open'))
                                        ->boolean(),
                                    TextEntry::make('midterm_card_start_date')
                                        ->label(__('academic.study_program_settings.fields.midterm_card_start_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                    TextEntry::make('midterm_card_end_date')
                                        ->label(__('academic.study_program_settings.fields.midterm_card_end_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                    TextEntry::make('midterm_card_print_date')
                                        ->label(__('academic.study_program_settings.fields.midterm_card_print_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                    TextEntry::make('midterm_min_attendance_percent')
                                        ->label(__('academic.study_program_settings.fields.midterm_min_attendance_percent'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => $state !== null ? sprintf('%d%%', (int) $state) : null)
                                        ->placeholder('-'),
                                ]),
                                Group::make()->schema([
                                    TextEntry::make('final_exam_min_attendance_percent')
                                        ->label(__('academic.study_program_settings.fields.final_exam_min_attendance_percent'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => $state !== null ? sprintf('%d%%', (int) $state) : null)
                                        ->placeholder('-'),
                                    IconEntry::make('is_final_exam_card_print_open')
                                        ->label(__('academic.study_program_settings.fields.is_final_exam_card_print_open'))
                                        ->boolean(),
                                    TextEntry::make('final_exam_card_start_date')
                                        ->label(__('academic.study_program_settings.fields.final_exam_card_start_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                    TextEntry::make('final_exam_card_end_date')
                                        ->label(__('academic.study_program_settings.fields.final_exam_card_end_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                    TextEntry::make('final_exam_card_print_date')
                                        ->label(__('academic.study_program_settings.fields.final_exam_card_print_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                ]),
                            ]),

                        Tab::make(__('academic.study_program_settings.tabs.others'))
                            ->icon(Heroicon::OutlinedCog6Tooth)
                            ->columns(2)
                            ->schema([
                                Group::make()->schema([
                                    IconEntry::make('is_biodata_edit_open')
                                        ->label(__('academic.study_program_settings.fields.is_biodata_edit_open'))
                                        ->helperText(__('academic.study_program_settings.helpers.is_biodata_edit_open'))
                                        ->boolean(),
                                    IconEntry::make('is_questionnaire_open')
                                        ->label(__('academic.study_program_settings.fields.is_questionnaire_open'))
                                        ->boolean(),
                                    TextEntry::make('questionnaire_start_date')
                                        ->label(__('academic.study_program_settings.fields.questionnaire_start_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                    TextEntry::make('questionnaire_end_date')
                                        ->label(__('academic.study_program_settings.fields.questionnaire_end_date'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                        ->placeholder('-'),
                                ]),
                                Group::make()->schema([
                                    IconEntry::make('can_lecturer_generate_meetings')
                                        ->label(__('academic.study_program_settings.fields.can_lecturer_generate_meetings'))
                                        ->boolean(),
                                    TextEntry::make('meeting_count')
                                        ->label(__('academic.study_program_settings.fields.meeting_count'))
                                        ->placeholder('-'),
                                    TextEntry::make('lecturer_attendance_change_limit_days')
                                        ->label(__('academic.study_program_settings.fields.lecturer_attendance_change_limit_days'))
                                        ->formatStateUsing(static fn (mixed $state): ?string => $state !== null
                                            ? sprintf('%d %s', (int) $state, __('academic.study_program_settings.units.days'))
                                            : null)
                                        ->placeholder('-'),
                                    IconEntry::make('is_class_leader_setting_open')
                                        ->label(__('academic.study_program_settings.fields.is_class_leader_setting_open'))
                                        ->boolean(),
                                ]),
                            ]),
                    ]),
            ]);
    }

    /**
     * Resolve the persisted setting record for the active page parameters.
     */
    private function resolveSetting(): AcademicUnitSetting
    {
        if ($this->settingId > 0) {
            $setting = AcademicUnitSetting::query()->find($this->settingId);

            if ($setting instanceof AcademicUnitSetting) {
                return $setting;
            }
        }

        return app(StudyProgramSettingService::class)->getOrCreateSetting(
            $this->periodId,
            $this->unitType,
            $this->unitId,
        );
    }

    /**
     * Build the URL to the Edit page for the current (period, unitType, unitId).
     */
    private function getEditUrl(): string
    {
        return EditStudyProgramSetting::getUrl([
            'period' => $this->periodId,
            'unitType' => $this->unitType,
            'unitId' => $this->unitId,
        ], panel: 'academic');
    }
}
