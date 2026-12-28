<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\User;
use App\Services\Academic\StudentActivityService;
use BackedEnum;
use Filament\Actions\Action;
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
 * 4th submenu under SIM Akademik Kemahasiswaan > Aktivitas:
 * Validasi Aktivitas (slug: set-validasiaktivitas, sort: 4, heading: Validasi Aktivitas Mahasiswa).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (NO Filament Cluster).
 *
 * @property-read Schema $form
 */
class StudentActivityValidationPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'set-validasiaktivitas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.academic.pages.student-activity-validation';

    /**
     * Search bar form state.
     *
     * @var array<string, mixed>|null
     */
    public ?array $searchData = [
        'student_id' => null,
    ];

    /**
     * Currently loaded student ID.
     */
    public ?int $selectedStudentId = null;

    /**
     * View-ready student summary and activity payload (zero @php in Blade).
     *
     * @var array<string, mixed>
     */
    public array $validationSummary = [];

    /**
     * Editable row state keyed by student_activity ID.
     *
     * @var array<int, array{validation_status: int, show_in_skpi: bool, notes: string}>
     */
    public array $rowForms = [];

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.kemahasiswaan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.kemahasiswaan.aktivitas';
    }

    public static function getNavigationLabel(): string
    {
        return __('student_activity.validation_page.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('student_activity.validation_page.heading');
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

    public function canManage(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canCreate()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public function mount(): void
    {
        $service = app(StudentActivityService::class);
        $this->validationSummary = $service->emptyStudentValidationSummary();

        $queryStudentId = request()->query('student_id');
        if (is_numeric($queryStudentId) && (int) $queryStudentId > 0) {
            $this->form->fill(['student_id' => (int) $queryStudentId]);
            $this->loadStudentValidationData((int) $queryStudentId);

            return;
        }

        $this->form->fill(['student_id' => null]);
    }

    /**
     * Top student search form using native searchable Filament Select.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('searchData')
            ->columns(1)
            ->components([
                Select::make('student_id')
                    ->label(__('student_activity.validation_page.search.student_label'))
                    ->placeholder(__('student_activity.validation_page.search.student_placeholder'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (): array => app(StudentActivityService::class)->searchStudentOptions())
                    ->getSearchResultsUsing(static fn (string $search): array => app(StudentActivityService::class)->searchStudentOptions($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(StudentActivityService::class)->getStudentOptionLabel($value))
                    ->required(),
            ]);
    }

    /**
     * Register all header actions unconditionally; visibility controlled via ->visible(...).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveValidation')
                ->label(__('student_activity.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(fn (): bool => $this->canManage()
                    && $this->selectedStudentId !== null
                    && ! empty($this->validationSummary['activities']))
                ->action('saveValidation'),
        ];
    }

    /**
     * Localized validation status options for inline select controls.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function validationStatusOptions(): array
    {
        return StudentActivityService::validationStatusOptions();
    }

    /**
     * Trigger search from the top bar and load student summary + activity rows.
     */
    public function searchStudent(): void
    {
        $state = $this->form->getState();
        $studentId = is_numeric($state['student_id'] ?? null) ? (int) $state['student_id'] : null;

        if ($studentId === null || $studentId <= 0) {
            $this->selectedStudentId = null;
            $this->validationSummary = app(StudentActivityService::class)->emptyStudentValidationSummary();
            $this->rowForms = [];

            return;
        }

        $this->loadStudentValidationData($studentId);
    }

    /**
     * Load student summary and populate editable row forms (non-lifecycle helper name).
     */
    public function loadStudentValidationData(?int $studentId): void
    {
        $service = app(StudentActivityService::class);

        if ($studentId === null || $studentId <= 0) {
            $this->selectedStudentId = null;
            $this->validationSummary = $service->emptyStudentValidationSummary();
            $this->rowForms = [];

            return;
        }

        $summary = $service->buildStudentValidationSummary($studentId);

        if (! ($summary['has_student'] ?? false)) {
            $this->selectedStudentId = null;
            $this->validationSummary = $service->emptyStudentValidationSummary();
            $this->rowForms = [];

            Notification::make()
                ->warning()
                ->title(__('student_activity.validation_page.notifications.student_not_found'))
                ->send();

            return;
        }

        $this->selectedStudentId = $studentId;
        $this->validationSummary = $summary;
        $this->rowForms = [];

        foreach ($summary['activities'] as $row) {
            $id = (int) $row['id'];
            $this->rowForms[$id] = [
                'validation_status' => (int) $row['validation_status'],
                'show_in_skpi' => (bool) $row['show_in_skpi'],
                'notes' => (string) ($row['notes'] ?? ''),
            ];
        }
    }

    /**
     * Save all inline activity validation edits transactionally and recalculate points live.
     */
    public function saveValidation(): void
    {
        abort_unless($this->canManage(), 403);

        if ($this->selectedStudentId === null || empty($this->rowForms)) {
            return;
        }

        $user = Auth::user();
        $updated = app(StudentActivityService::class)->saveStudentActivitiesValidation(
            $this->selectedStudentId,
            $this->rowForms,
            $user instanceof User ? (int) $user->getKey() : null,
            $user instanceof User ? (string) $user->name : null,
        );

        $this->loadStudentValidationData($this->selectedStudentId);

        Notification::make()
            ->success()
            ->title(__('student_activity.validation_page.notifications.saved', ['count' => $updated]))
            ->send();
    }
}
