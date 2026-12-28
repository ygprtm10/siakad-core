<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\User;
use App\Services\Academic\SkpiService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * 2nd submenu under SIM Akademik Kemahasiswaan > SKPI:
 * SKPI Mahasiswa (slug: repp-skpi, sort: 2, heading: SKPI Mahasiswa, subtitle: Laporan SKPI Mahasiswa).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (NO Filament Cluster).
 *
 * @property-read Schema $form
 */
class StudentSkpiReportPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'repp-skpi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.academic.pages.student-skpi-report';

    /**
     * Filter form state.
     *
     * @var array<string, mixed>|null
     */
    public ?array $filterData = [
        'student_id' => null,
    ];

    /**
     * Currently selected student ID for readiness & print action.
     */
    public ?int $studentId = null;

    /**
     * View-ready academic readiness summary payload (zero @php in Blade).
     *
     * @var array<string, mixed>
     */
    public array $readinessSummary = [];

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.kemahasiswaan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.kemahasiswaan.skpi';
    }

    public static function getNavigationLabel(): string
    {
        return __('skpi.report_page.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('skpi.report_page.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('skpi.report_page.subheading');
    }

    public static function canAccess(): bool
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

    public function mount(): void
    {
        $service = app(SkpiService::class);
        $this->readinessSummary = $service->emptyStudentReadinessSummary();

        $queryStudentId = request()->query('student_id');
        if (is_numeric($queryStudentId) && (int) $queryStudentId > 0) {
            $this->form->fill(['student_id' => (int) $queryStudentId]);
            $this->loadStudentReadiness((int) $queryStudentId);

            return;
        }

        $this->form->fill(['student_id' => null]);
    }

    /**
     * Top student selector form using native searchable Filament Select.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('filterData')
            ->columns(1)
            ->components([
                Select::make('student_id')
                    ->label(__('skpi.report_page.search.student_label'))
                    ->placeholder(__('skpi.report_page.search.student_placeholder'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (): array => app(SkpiService::class)->searchStudentOptions())
                    ->getSearchResultsUsing(static fn (string $search): array => app(SkpiService::class)->searchStudentOptions($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(SkpiService::class)->getStudentOptionLabel($value))
                    ->required(),
            ]);
    }

    /**
     * Resolve printable SKPI URL when a student is selected (zero @php in Blade).
     */
    #[Computed]
    public function printUrl(): ?string
    {
        if ($this->studentId === null || $this->studentId <= 0) {
            return null;
        }

        return route('academic.kemahasiswaan.skpi.print', ['student' => $this->studentId]);
    }

    /**
     * Trigger search and evaluate student SKPI readiness badges.
     */
    public function searchStudent(): void
    {
        $state = $this->form->getState();
        $studentId = is_numeric($state['student_id'] ?? null) ? (int) $state['student_id'] : null;

        if ($studentId === null || $studentId <= 0) {
            $this->resetFilter();

            return;
        }

        $this->loadStudentReadiness($studentId);
    }

    /**
     * Reset selected student and readiness card cleanly.
     */
    public function resetFilter(): void
    {
        $this->studentId = null;
        $this->form->fill(['student_id' => null]);
        $this->readinessSummary = app(SkpiService::class)->emptyStudentReadinessSummary();
    }

    /**
     * Load student readiness summary via SkpiService (non-lifecycle helper name).
     */
    public function loadStudentReadiness(?int $studentId): void
    {
        $service = app(SkpiService::class);

        if ($studentId === null || $studentId <= 0) {
            $this->studentId = null;
            $this->readinessSummary = $service->emptyStudentReadinessSummary();

            return;
        }

        $summary = $service->buildStudentReadinessSummary($studentId);

        if (! ($summary['has_student'] ?? false)) {
            $this->studentId = null;
            $this->readinessSummary = $service->emptyStudentReadinessSummary();

            Notification::make()
                ->warning()
                ->title(__('skpi.report_page.notifications.student_not_found'))
                ->send();

            return;
        }

        $this->studentId = $studentId;
        $this->readinessSummary = $summary;
    }
}
