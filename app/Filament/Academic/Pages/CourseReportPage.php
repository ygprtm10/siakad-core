<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\CourseResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Lightweight hidden target page for Laporan > Perkuliahan > Daftar Matakuliah (repp-matakuliah)
 * preventing 404 responses from Cetak > Laporan Matakuliah while the full report generator is deferred.
 *
 * @property-read Schema $reportSpecificationInfolist
 */
class CourseReportPage extends Page
{
    protected static ?string $slug = 'repp-matakuliah';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.academic.pages.course-report-page';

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
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
                ->url(static fn (): string => CourseResource::getUrl('index', panel: 'academic')),
        ];
    }

    /**
     * Native Filament 5 Schema presenting the queued report notice and deferred filter specification.
     */
    public function reportSpecificationInfolist(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make(__('academic.curriculum_management.course_report.notice_heading'))
                ->info()
                ->description(__('academic.curriculum_management.course_report.notice_body')),

            Section::make(__('academic.curriculum_management.course_report.spec_section_heading'))
                ->description(__('academic.curriculum_management.course_report.spec_section_description'))
                ->columns(2)
                ->schema([
                    TextEntry::make('breadcrumb')
                        ->label(__('academic.curriculum_management.course_report.spec_fields.target_breadcrumb'))
                        ->state(__('academic.curriculum_management.course_report.spec_values.target_breadcrumb'))
                        ->columnSpanFull(),
                    TextEntry::make('curriculum_year')
                        ->label(__('academic.curriculum_management.course_report.spec_fields.curriculum_year'))
                        ->state(__('academic.curriculum_management.course_report.spec_values.curriculum_year')),
                    TextEntry::make('unit_prodi')
                        ->label(__('academic.curriculum_management.course_report.spec_fields.unit_prodi'))
                        ->state(__('academic.curriculum_management.course_report.spec_values.unit_prodi')),
                    TextEntry::make('course_type')
                        ->label(__('academic.curriculum_management.course_report.spec_fields.course_type'))
                        ->state(__('academic.curriculum_management.course_report.spec_values.course_type')),
                    TextEntry::make('course_group')
                        ->label(__('academic.curriculum_management.course_report.spec_fields.course_group'))
                        ->state(__('academic.curriculum_management.course_report.spec_values.course_group')),
                    TextEntry::make('coordinator')
                        ->label(__('academic.curriculum_management.course_report.spec_fields.coordinator'))
                        ->state(__('academic.curriculum_management.course_report.spec_values.coordinator')),
                    TextEntry::make('format')
                        ->label(__('academic.curriculum_management.course_report.spec_fields.format'))
                        ->state(__('academic.curriculum_management.course_report.spec_values.format')),
                    TextEntry::make('letterhead')
                        ->label(__('academic.curriculum_management.course_report.spec_fields.letterhead'))
                        ->state(__('academic.curriculum_management.course_report.spec_values.letterhead')),
                    TextEntry::make('actions')
                        ->label(__('academic.curriculum_management.course_report.spec_fields.actions'))
                        ->state(__('academic.curriculum_management.course_report.spec_values.actions')),
                ]),
        ]);
    }
}
