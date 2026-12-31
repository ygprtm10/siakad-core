<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Dosen > Daftar Dosen
 * (slug: repp-daftardosen, sort: 2, heading: Daftar Dosen -> /academic/rep-daftardosen).
 *
 * @property-read Schema $form
 */
class LecturerListReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-daftardosen';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.dosen';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.lecturer_list.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.lecturer_list.title');
    }

    public function mount(): void
    {
        $this->form->fill([
            'employee_type' => null,
            'rank_grade' => null,
            'last_education' => null,
            'functional_position' => null,
            'structural_position' => null,
            'active_status' => null,
            'show_homebase' => false,
            'show_employee_type' => false,
            'show_rank_grade' => false,
            'show_last_education' => false,
            'show_functional_position' => false,
            'show_structural_position' => false,
            'format' => 'html',
            'use_kop' => true,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->inlineLabel()
            ->columns(1)
            ->components([
                Select::make('employee_type')
                    ->label(__('academic_reports.lecturer_list.fields.employee_type'))
                    ->placeholder(__('academic_reports.lecturer_list.placeholders.employee_type'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getEmployeeTypeOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('rank_grade')
                    ->label(__('academic_reports.lecturer_list.fields.rank_grade'))
                    ->placeholder(__('academic_reports.lecturer_list.placeholders.rank_grade'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getRankGradeOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('last_education')
                    ->label(__('academic_reports.lecturer_list.fields.last_education'))
                    ->placeholder(__('academic_reports.lecturer_list.placeholders.last_education'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLastEducationOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('functional_position')
                    ->label(__('academic_reports.lecturer_list.fields.functional_position'))
                    ->placeholder(__('academic_reports.lecturer_list.placeholders.functional_position'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getFunctionalPositionOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('structural_position')
                    ->label(__('academic_reports.lecturer_list.fields.structural_position'))
                    ->placeholder(__('academic_reports.lecturer_list.placeholders.structural_position'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getStructuralPositionOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('active_status')
                    ->label(__('academic_reports.lecturer_list.fields.active_status'))
                    ->placeholder(__('academic_reports.lecturer_list.placeholders.active_status'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getEmployeeActiveStatusOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Checkbox::make('show_homebase')
                    ->label(__('academic_reports.lecturer_list.fields.show_homebase'))
                    ->default(false),

                Checkbox::make('show_employee_type')
                    ->label(__('academic_reports.lecturer_list.fields.show_employee_type'))
                    ->default(false),

                Checkbox::make('show_rank_grade')
                    ->label(__('academic_reports.lecturer_list.fields.show_rank_grade'))
                    ->default(false),

                Checkbox::make('show_last_education')
                    ->label(__('academic_reports.lecturer_list.fields.show_last_education'))
                    ->default(false),

                Checkbox::make('show_functional_position')
                    ->label(__('academic_reports.lecturer_list.fields.show_functional_position'))
                    ->default(false),

                Checkbox::make('show_structural_position')
                    ->label(__('academic_reports.lecturer_list.fields.show_structural_position'))
                    ->default(false),

                Select::make('format')
                    ->label(__('academic_reports.lecturer_list.fields.format'))
                    ->options(static fn (): array => AcademicReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('academic_reports.common.fields.use_kop_checkbox'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'employee_type' => $state['employee_type'] ?? null,
            'rank_grade' => $state['rank_grade'] ?? null,
            'last_education' => $state['last_education'] ?? null,
            'functional_position' => $state['functional_position'] ?? null,
            'structural_position' => $state['structural_position'] ?? null,
            'active_status' => $state['active_status'] ?? null,
            'show_homebase' => ! empty($state['show_homebase']) ? '1' : '0',
            'show_employee_type' => ! empty($state['show_employee_type']) ? '1' : '0',
            'show_rank_grade' => ! empty($state['show_rank_grade']) ? '1' : '0',
            'show_last_education' => ! empty($state['show_last_education']) ? '1' : '0',
            'show_functional_position' => ! empty($state['show_functional_position']) ? '1' : '0',
            'show_structural_position' => ! empty($state['show_structural_position']) ? '1' : '0',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.lecturer-list', $params);
    }
}
