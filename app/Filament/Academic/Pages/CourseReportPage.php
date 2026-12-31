<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Filament\Academic\Resources\Courses\CourseResource;
use App\Models\User;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Report filter page for SIM Akademik Laporan > Perkuliahan > Daftar Matakuliah
 * (slug: repp-matakuliah, sort: 12, heading: Daftar matakuliah).
 *
 * @property-read Schema $form
 */
class CourseReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-matakuliah';

    protected static ?int $navigationSort = 12;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.perkuliahan';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.course_list.nav_label');
    }

    public function getBreadcrumbs(): array
    {
        return [
            url('/academic') => __('academic.curriculum_management.course_report.home'),
            __('academic.nav_groups.laporan'),
            __('academic.nav_groups.perkuliahan'),
            static::getNavigationLabel(),
        ];
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.course_list.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && $user->hasAnyRole(UserRole::academicStaffRoles());
    }

    /**
     * Header action returning directly to Perkuliahan > Manajemen Kurikulum > Mata Kuliah.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToCourses')
                ->label(__('academic.curriculum_management.course_report.back_to_courses'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => CourseResource::getUrl('index', panel: 'academic')),
        ];
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $yearOptions = $service->getCurriculumYearOptions();
        $unitOptions = $service->getHierarchicalUnitOptions();

        $queryYear = request()->query('curriculum_year');
        $curriculumYear = is_string($queryYear) && array_key_exists($queryYear, $yearOptions)
            ? $queryYear
            : $service->resolveDefaultCurriculumYear();

        $queryUnit = request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'curriculum_year' => $curriculumYear,
            'unit_key' => $unitKey,
            'course_type' => request()->query('course_type') ?? request()->query('course_type_id'),
            'course_group' => request()->query('course_group') ?? request()->query('course_group_id'),
            'coordinator_id' => request()->query('coordinator_id'),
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
                Select::make('curriculum_year')
                    ->label(__('academic_reports.course_list.fields.curriculum_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCurriculumYearOptions())
                    ->searchable()
                    ->native(false),

                Select::make('unit_key')
                    ->label(__('academic_reports.course_list.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false),

                Select::make('course_type')
                    ->label(__('academic_reports.course_list.fields.course_type'))
                    ->placeholder(__('academic_reports.course_list.placeholders.course_type'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCourseTypeOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('course_group')
                    ->label(__('academic_reports.course_list.fields.course_group'))
                    ->placeholder(__('academic_reports.course_list.placeholders.course_group'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCourseGroupOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('coordinator_id')
                    ->label(__('academic_reports.course_list.fields.coordinator'))
                    ->placeholder(__('academic_reports.course_list.placeholders.coordinator'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCourseCoordinatorOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.course_list.fields.format'))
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
            'curriculum_year' => $state['curriculum_year'] ?? null,
            'unit_key' => $state['unit_key'] ?? null,
            'course_type' => $state['course_type'] ?? null,
            'course_group' => $state['course_group'] ?? null,
            'coordinator_id' => $state['coordinator_id'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.course-list', $params);
    }
}
