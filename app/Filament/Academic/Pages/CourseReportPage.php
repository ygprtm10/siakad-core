<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Filament\Academic\Resources\Courses\CourseResource;
use App\Models\User;
use App\Services\Academic\CourseReportService;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class CourseReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-matakuliah';

    protected static ?int $navigationSort = 12;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.perkuliahan';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.course_report.title');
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
        return __('academic.curriculum_management.course_report.title');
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

    public function mount(CourseReportService $reports): void
    {
        $this->form->fill($reports->filters(request()->query()));
    }

    public function form(Schema $schema): Schema
    {
        $options = app(CourseReportService::class)->options();
        $labels = __('academic.curriculum_management.course_report');

        return $schema->statePath('data')->columns(2)->components([
            Select::make('curriculum_year')->label($labels['year'])->options($options['curriculum_year'])->required(),
            Select::make('unit')->label($labels['unit'])->options($options['unit'])->searchable()->required(),
            Select::make('course_type_id')->label($labels['type'])->options($options['course_type_id'])->placeholder($labels['all_types']),
            Select::make('course_group_id')->label($labels['group'])->options($options['course_group_id'])->placeholder($labels['all_groups']),
            Select::make('coordinator_id')->label($labels['coordinator'])->options($options['coordinator_id'])
                ->searchable()->placeholder($labels['search']),
            Select::make('format')->label($labels['format'])->options($options['format'])->required(),
            Checkbox::make('use_kop')->label(__('academic.reports.common.fields.use_kop')),
        ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $state['use_kop'] = (int) ($state['use_kop'] ?? false);

        return route('academic.reports.courses', $state);
    }
}
