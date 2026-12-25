<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentFinalClustersService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated left sub-navigation page ("Riwayat Pendaftaran", heading "Data Pendaftar",
 * subheading "Detail Pendaftar") on StudentResource with 2-column applicant detail grid
 * and 4 native Filament 5 tabs (Pelengkap, Domisili, Pesantren, Pekerjaan).
 */
class ViewStudentAdmissionHistory extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected string $view = 'filament.academic.pages.students.view-student-admission-history';

    public string $activeTab = 'pelengkap';

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * @var array<string, mixed>
     */
    public array $admissionViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.admission_history');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_admission_history.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_admission_history.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_admission_history.breadcrumb');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof Student) {
            return false;
        }

        return StudentResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $this->loadAdmissionData();
    }

    public function setActiveTab(string $tab): void
    {
        $allowed = ['pelengkap', 'domisili', 'pesantren', 'pekerjaan'];
        $this->activeTab = in_array($tab, $allowed, true) ? $tab : 'pelengkap';
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.student_admission_history.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),
        ];
    }

    public function loadAdmissionData(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $this->summaryViewData = app(StudentAcademicProgressService::class)
            ->buildStudentSummaryHeader($this->record);
        $this->admissionViewData = app(StudentFinalClustersService::class)
            ->buildAdmissionHistoryViewData($this->record);
    }
}
