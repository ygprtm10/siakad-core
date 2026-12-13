<?php

namespace App\Filament\Spmb\Pages;

use App\Enums\AdmissionDocumentStage;
use App\Enums\ApplicantStatus;
use App\Enums\DocumentVerificationStatus;
use App\Exceptions\AdmissionException;
use App\Filament\Resources\Admission\Applicants\ApplicantResource;
use App\Models\Admission\AdmissionInterest;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Admission\DocumentType;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Admission\GenerateStudentNumberService;
use App\Services\Admission\OneDayServiceManager;
use App\Services\Admission\ReregistrationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * One Day Service (ODS) Custom Page (/spmb/one-day-service) providing fast-track admission
 * pipeline management across 4 stages: Peminat, Pendaftar, Peserta Seleksi, and Daftar Ulang.
 */
class OneDayServicePage extends Page
{
    protected static ?string $slug = 'one-day-service';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = null;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    protected string $view = 'filament.spmb.pages.one-day-service-page';

    #[Url(as: 'stage')]
    public string $activeStage = 'interests';

    public string $activeSubTab = 'uncontacted';

    public ?int $selectedPeriodId = null;

    public ?int $selectedWaveId = null;

    public ?int $selectedTrackId = null;

    public string $selectedLearningSystem = '';

    public string $search = '';

    public static function getNavigationLabel(): string
    {
        return __('spmb.ods.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('spmb.ods.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('spmb.ods.subheading');
    }

    public function mount(): void
    {
        if (! in_array($this->activeStage, ['interests', 'applicants', 'selection', 'reregistration'], true)) {
            $this->activeStage = 'interests';
        }

        $this->activeSubTab = $this->defaultSubTabForStage($this->activeStage);
    }

    /**
     * Header action linking directly to the full Pendaftar directory.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('search_all_applicants')
                ->label(__('spmb.ods.search_all_applicants'))
                ->icon(Heroicon::OutlinedMagnifyingGlass)
                ->color('gray')
                ->outlined()
                ->url(static fn (): string => ApplicantResource::getUrl('index')),
        ];
    }

    /**
     * Clear wave selection when period changes and the selected wave belongs to another period.
     */
    public function updatedSelectedPeriodId(): void
    {
        if ($this->selectedWaveId !== null && $this->selectedPeriodId !== null) {
            $belongs = AdmissionWave::query()
                ->whereKey($this->selectedWaveId)
                ->where('academic_period_id', $this->selectedPeriodId)
                ->exists();

            if (! $belongs) {
                $this->selectedWaveId = null;
            }
        }

        $this->clearComputedCache();
    }

    /**
     * Switch the active ODS stage card and reset its sub-tab to default.
     */
    public function selectStage(string $stage): void
    {
        if (! in_array($stage, ['interests', 'applicants', 'selection', 'reregistration'], true)) {
            return;
        }

        $this->activeStage = $stage;
        $this->activeSubTab = $this->defaultSubTabForStage($stage);
        $this->clearComputedCache();
    }

    /**
     * Switch the active sub-tab inside the current stage.
     */
    public function selectSubTab(string $subTab): void
    {
        $this->activeSubTab = $subTab;
        $this->clearComputedCache();
    }

    /**
     * Clear all 4 ODS top filters and search term.
     */
    public function resetFilters(): void
    {
        $this->selectedPeriodId = null;
        $this->selectedWaveId = null;
        $this->selectedTrackId = null;
        $this->selectedLearningSystem = '';
        $this->search = '';
        $this->clearComputedCache();
    }

    /**
     * One-click toggle marking a prospective lead as contacted or not contacted (Stage 1).
     */
    public function toggleInterestContacted(int $interestId): void
    {
        $interest = AdmissionInterest::query()->find($interestId);

        if ($interest === null) {
            return;
        }

        $updated = app(OneDayServiceManager::class)->toggleInterestContacted($interest);
        $this->clearComputedCache();

        Notification::make()
            ->title($updated->is_contacted
                ? __('spmb.ods.notifications.interest_contacted')
                : __('spmb.ods.notifications.interest_uncontacted'))
            ->success()
            ->send();
    }

    /**
     * Export the currently filtered prospective leads in Stage 1 as a CSV file.
     */
    public function exportContactsCsv(): StreamedResponse
    {
        $interests = $this->buildFilteredInterestsQuery()
            ->when(
                $this->activeSubTab === 'uncontacted',
                static fn (Builder $query) => $query->where('is_contacted', false),
            )
            ->when(
                $this->activeSubTab === 'contacted',
                static fn (Builder $query) => $query->where('is_contacted', true),
            )
            ->orderByDesc('created_at')
            ->get();

        return app(OneDayServiceManager::class)->exportInterestsCsv($interests);
    }

    /**
     * Native Filament modal Action for Stage 2 applicant verification (Approve, Reject, Request Revision).
     */
    public function verifyApplicantAction(): Action
    {
        return Action::make('verifyApplicant')
            ->label(__('spmb.ods.actions.verify_applicant'))
            ->modalHeading(__('spmb.ods.modals.verify_applicant_heading'))
            ->modalSubmitActionLabel(__('spmb.ods.actions.verify_applicant'))
            ->form([
                Radio::make('decision')
                    ->label(__('spmb.ods.modals.decision'))
                    ->options([
                        'approve' => __('spmb.ods.modals.decisions.approve'),
                        'revision' => __('spmb.ods.modals.decisions.revision'),
                        'reject' => __('spmb.ods.modals.decisions.reject'),
                    ])
                    ->default('approve')
                    ->live()
                    ->required(),
                Textarea::make('notes')
                    ->label(__('spmb.ods.modals.notes'))
                    ->placeholder(__('spmb.ods.modals.notes_placeholder'))
                    ->rows(3)
                    ->required(static fn (Get $get): bool => in_array($get('decision'), ['reject', 'revision'], true)),
            ])
            ->action(function (array $data, array $arguments): void {
                $applicantId = (int) ($arguments['applicant_id'] ?? 0);
                $applicant = Applicant::query()->find($applicantId);

                if ($applicant === null) {
                    return;
                }

                try {
                    /** @var User $actor */
                    $actor = Auth::user();
                    $decision = (string) ($data['decision'] ?? 'approve');
                    $notes = filled($data['notes'] ?? null) ? (string) $data['notes'] : null;

                    app(OneDayServiceManager::class)->verifyApplicantInOds($applicant, $actor, $decision, $notes);
                    $this->clearComputedCache();

                    $message = match ($decision) {
                        'approve' => __('spmb.ods.notifications.applicant_approved'),
                        'revision' => __('spmb.ods.notifications.applicant_revision_requested'),
                        default => __('spmb.ods.notifications.applicant_rejected'),
                    };

                    Notification::make()
                        ->title($message)
                        ->color($decision === 'approve' ? 'success' : ($decision === 'revision' ? 'warning' : 'danger'))
                        ->send();
                } catch (AdmissionException $exception) {
                    Notification::make()
                        ->title($exception->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    /**
     * Quick one-click pass action in ODS Stage 3 accepting the applicant into their first-choice program.
     */
    public function quickPassApplicant(int $applicantId): void
    {
        $applicant = Applicant::query()->find($applicantId);

        if ($applicant === null) {
            return;
        }

        try {
            app(OneDayServiceManager::class)->decideSelectionInOds(
                $applicant,
                true,
                $applicant->first_choice_program_id,
            );
            $this->clearComputedCache();

            Notification::make()
                ->title(__('admission.notifications.applicant_passed'))
                ->success()
                ->send();
        } catch (AdmissionException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Quick one-click fail action in ODS Stage 3 marking a verified applicant as failed selection.
     */
    public function quickFailApplicant(int $applicantId): void
    {
        $applicant = Applicant::query()->find($applicantId);

        if ($applicant === null) {
            return;
        }

        try {
            app(OneDayServiceManager::class)->decideSelectionInOds($applicant, false);
            $this->clearComputedCache();

            Notification::make()
                ->title(__('admission.notifications.applicant_failed'))
                ->warning()
                ->send();
        } catch (AdmissionException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Native Filament modal Action for Stage 4 re-registration document verification and fast NIM generation.
     */
    public function verifyReregistrationAction(): Action
    {
        return Action::make('verifyReregistration')
            ->label(__('spmb.ods.actions.verify_reregistration'))
            ->modalHeading(__('spmb.ods.modals.verify_reregistration_heading'))
            ->modalSubmitActionLabel(__('spmb.ods.actions.verify_reregistration'))
            ->form([
                Radio::make('decision')
                    ->label(__('spmb.ods.modals.decision'))
                    ->options([
                        'approve' => __('spmb.ods.modals.decisions.approve'),
                        'revision' => __('spmb.ods.modals.decisions.revision'),
                        'reject' => __('spmb.ods.modals.decisions.reject'),
                    ])
                    ->default('approve')
                    ->live()
                    ->required(),
                Toggle::make('generate_nim')
                    ->label(__('spmb.ods.modals.generate_nim_toggle'))
                    ->helperText(__('spmb.ods.modals.generate_nim_helper'))
                    ->default(true)
                    ->visible(static fn (Get $get): bool => $get('decision') === 'approve'),
                Textarea::make('notes')
                    ->label(__('spmb.ods.modals.notes'))
                    ->placeholder(__('spmb.ods.modals.notes_placeholder'))
                    ->rows(3)
                    ->required(static fn (Get $get): bool => in_array($get('decision'), ['reject', 'revision'], true)),
            ])
            ->action(function (array $data, array $arguments): void {
                $applicantId = (int) ($arguments['applicant_id'] ?? 0);
                $applicant = Applicant::query()->find($applicantId);

                if ($applicant === null) {
                    return;
                }

                try {
                    /** @var User $actor */
                    $actor = Auth::user();
                    $decision = (string) ($data['decision'] ?? 'approve');
                    $notes = filled($data['notes'] ?? null) ? (string) $data['notes'] : null;
                    $generateNim = (bool) ($data['generate_nim'] ?? false);

                    $result = app(OneDayServiceManager::class)->verifyReregistrationInOds(
                        $applicant,
                        $actor,
                        $decision,
                        $notes,
                        $generateNim,
                    );
                    $this->clearComputedCache();

                    if ($decision === 'approve') {
                        if ($result['nim_generated'] && filled($result['applicant']->nim)) {
                            Notification::make()
                                ->title(__('spmb.ods.notifications.reregistration_approved_with_nim', [
                                    'nim' => $result['applicant']->nim,
                                ]))
                                ->success()
                                ->send();
                        } elseif ($result['nim_warning'] !== null) {
                            Notification::make()
                                ->title(__('spmb.ods.notifications.reregistration_approved'))
                                ->body($result['nim_warning'])
                                ->warning()
                                ->send();
                        } else {
                            Notification::make()
                                ->title(__('spmb.ods.notifications.reregistration_approved'))
                                ->success()
                                ->send();
                        }

                        return;
                    }

                    Notification::make()
                        ->title($decision === 'revision'
                            ? __('spmb.ods.notifications.reregistration_revision')
                            : __('spmb.ods.notifications.reregistration_rejected'))
                        ->color($decision === 'revision' ? 'warning' : 'danger')
                        ->send();
                } catch (AdmissionException $exception) {
                    Notification::make()
                        ->title($exception->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    /**
     * Quick one-click NIM generation for already re-registered passed applicants in Stage 4.
     */
    public function quickGenerateNim(int $applicantId): void
    {
        $applicant = Applicant::query()->find($applicantId);

        if ($applicant === null) {
            return;
        }

        try {
            $updated = app(GenerateStudentNumberService::class)->generate($applicant);
            $this->clearComputedCache();

            Notification::make()
                ->title(__('admission.notifications.nim_generated', ['nim' => $updated->nim]))
                ->success()
                ->send();
        } catch (AdmissionException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Selectable academic periods for the ODS filter bar.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function periodOptions(): array
    {
        return AcademicPeriod::query()
            ->orderByDesc('code')
            ->get()
            ->map(static fn (AcademicPeriod $period): array => [
                'id' => $period->getKey(),
                'label' => sprintf('%s — %s', $period->code, $period->name),
            ])
            ->values()
            ->all();
    }

    /**
     * Selectable admission waves scoped to the active period filter.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function waveOptions(): array
    {
        return AdmissionWave::query()
            ->when(
                $this->selectedPeriodId !== null,
                fn (Builder $query) => $query->where('academic_period_id', $this->selectedPeriodId),
            )
            ->orderByDesc('start_date')
            ->get()
            ->map(static fn (AdmissionWave $wave): array => [
                'id' => $wave->getKey(),
                'label' => $wave->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Selectable admission tracks for the ODS filter bar.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function trackOptions(): array
    {
        return AdmissionTrack::query()
            ->orderBy('name')
            ->get()
            ->map(static fn (AdmissionTrack $track): array => [
                'id' => $track->getKey(),
                'label' => $track->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Distinct non-empty learning systems across admission tracks.
     *
     * @return list<string>
     */
    #[Computed]
    public function learningSystemOptions(): array
    {
        return AdmissionTrack::query()
            ->whereNotNull('learning_system')
            ->where('learning_system', '!=', '')
            ->distinct()
            ->orderBy('learning_system')
            ->pluck('learning_system')
            ->values()
            ->all();
    }

    /**
     * Determine whether any top filter or search input is currently active.
     */
    #[Computed]
    public function hasActiveFilters(): bool
    {
        return $this->selectedPeriodId !== null
            || $this->selectedWaveId !== null
            || $this->selectedTrackId !== null
            || $this->selectedLearningSystem !== ''
            || trim($this->search) !== '';
    }

    /**
     * Compute the 4 clickable ODS stage cards with live filtered counts and pending warning badges.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function stageCards(): array
    {
        $interestsTotal = $this->buildFilteredInterestsQuery(applySearch: false)->count();
        $interestsPending = $this->buildFilteredInterestsQuery(applySearch: false)
            ->where('is_contacted', false)
            ->count();

        $applicantsTotal = $this->buildFilteredApplicantsQuery(applySearch: false)->count();
        $applicantsPending = $this->buildFilteredApplicantsQuery(applySearch: false)
            ->where('status', ApplicantStatus::Submitted->value)
            ->count();

        $selectionTotal = $this->buildFilteredApplicantsQuery(applySearch: false)
            ->whereIn('status', [ApplicantStatus::Verified->value, ApplicantStatus::Passed->value, ApplicantStatus::Enrolled->value])
            ->count();
        $selectionPending = $this->buildFilteredApplicantsQuery(applySearch: false)
            ->where('status', ApplicantStatus::Verified->value)
            ->count();

        $reregCounts = $this->reregistrationBucketCounts();
        $reregTotal = $reregCounts['needs_verification'] + $reregCounts['unpaid'] + $reregCounts['completed'];
        $reregPending = $reregCounts['needs_verification'];

        return [
            [
                'key' => 'interests',
                'title' => __('spmb.ods.stages.interests.title'),
                'icon' => 'heroicon-o-user-group',
                'count' => $interestsTotal,
                'pending_count' => $interestsPending,
                'badge_label' => $interestsPending > 0
                    ? __('spmb.ods.stages.interests.pending_badge', ['count' => $interestsPending])
                    : __('spmb.ods.stages.interests.all_done_badge'),
                'badge_color' => $interestsPending > 0 ? 'warning' : 'success',
                'is_active' => $this->activeStage === 'interests',
            ],
            [
                'key' => 'applicants',
                'title' => __('spmb.ods.stages.applicants.title'),
                'icon' => 'heroicon-o-document-check',
                'count' => $applicantsTotal,
                'pending_count' => $applicantsPending,
                'badge_label' => $applicantsPending > 0
                    ? __('spmb.ods.stages.applicants.pending_badge', ['count' => $applicantsPending])
                    : __('spmb.ods.stages.applicants.all_done_badge'),
                'badge_color' => $applicantsPending > 0 ? 'warning' : 'success',
                'is_active' => $this->activeStage === 'applicants',
            ],
            [
                'key' => 'selection',
                'title' => __('spmb.ods.stages.selection.title'),
                'icon' => 'heroicon-o-clipboard-document-check',
                'count' => $selectionTotal,
                'pending_count' => $selectionPending,
                'badge_label' => $selectionPending > 0
                    ? __('spmb.ods.stages.selection.pending_badge', ['count' => $selectionPending])
                    : __('spmb.ods.stages.selection.all_done_badge'),
                'badge_color' => $selectionPending > 0 ? 'warning' : 'success',
                'is_active' => $this->activeStage === 'selection',
            ],
            [
                'key' => 'reregistration',
                'title' => __('spmb.ods.stages.reregistration.title'),
                'icon' => 'heroicon-o-academic-cap',
                'count' => $reregTotal,
                'pending_count' => $reregPending,
                'badge_label' => $reregPending > 0
                    ? __('spmb.ods.stages.reregistration.pending_badge', ['count' => $reregPending])
                    : __('spmb.ods.stages.reregistration.all_done_badge'),
                'badge_color' => $reregPending > 0 ? 'warning' : 'success',
                'is_active' => $this->activeStage === 'reregistration',
            ],
        ];
    }

    /**
     * Compute sub-tabs and their live counts for the currently selected stage.
     *
     * @return list<array{key: string, label: string, count: int, color: string, is_active: bool}>
     */
    #[Computed]
    public function subTabs(): array
    {
        if ($this->activeStage === 'interests') {
            $uncontacted = $this->buildFilteredInterestsQuery(applySearch: false)->where('is_contacted', false)->count();
            $contacted = $this->buildFilteredInterestsQuery(applySearch: false)->where('is_contacted', true)->count();

            return [
                [
                    'key' => 'uncontacted',
                    'label' => __('spmb.ods.tabs.uncontacted'),
                    'count' => $uncontacted,
                    'color' => $uncontacted > 0 ? 'warning' : 'gray',
                    'is_active' => $this->activeSubTab === 'uncontacted',
                ],
                [
                    'key' => 'contacted',
                    'label' => __('spmb.ods.tabs.contacted'),
                    'count' => $contacted,
                    'color' => 'success',
                    'is_active' => $this->activeSubTab === 'contacted',
                ],
            ];
        }

        if ($this->activeStage === 'applicants') {
            $needsVerification = $this->buildFilteredApplicantsQuery(applySearch: false)
                ->where('status', ApplicantStatus::Submitted->value)
                ->count();
            $verified = $this->buildFilteredApplicantsQuery(applySearch: false)
                ->whereIn('status', [
                    ApplicantStatus::Verified->value,
                    ApplicantStatus::Passed->value,
                    ApplicantStatus::Failed->value,
                    ApplicantStatus::Enrolled->value,
                ])
                ->count();

            return [
                [
                    'key' => 'needs_verification',
                    'label' => __('spmb.ods.tabs.needs_verification'),
                    'count' => $needsVerification,
                    'color' => $needsVerification > 0 ? 'warning' : 'gray',
                    'is_active' => $this->activeSubTab === 'needs_verification',
                ],
                [
                    'key' => 'verified',
                    'label' => __('spmb.ods.tabs.verified'),
                    'count' => $verified,
                    'color' => 'success',
                    'is_active' => $this->activeSubTab === 'verified',
                ],
            ];
        }

        if ($this->activeStage === 'selection') {
            $inSelection = $this->buildFilteredApplicantsQuery(applySearch: false)
                ->where('status', ApplicantStatus::Verified->value)
                ->count();
            $passed = $this->buildFilteredApplicantsQuery(applySearch: false)
                ->whereIn('status', [ApplicantStatus::Passed->value, ApplicantStatus::Enrolled->value])
                ->count();

            return [
                [
                    'key' => 'in_selection',
                    'label' => __('spmb.ods.tabs.in_selection'),
                    'count' => $inSelection,
                    'color' => $inSelection > 0 ? 'warning' : 'gray',
                    'is_active' => $this->activeSubTab === 'in_selection',
                ],
                [
                    'key' => 'passed',
                    'label' => __('spmb.ods.tabs.passed'),
                    'count' => $passed,
                    'color' => 'success',
                    'is_active' => $this->activeSubTab === 'passed',
                ],
            ];
        }

        $buckets = $this->reregistrationBucketCounts();

        return [
            [
                'key' => 'needs_verification',
                'label' => __('spmb.ods.tabs.needs_verification'),
                'count' => $buckets['needs_verification'],
                'color' => $buckets['needs_verification'] > 0 ? 'warning' : 'gray',
                'is_active' => $this->activeSubTab === 'needs_verification',
            ],
            [
                'key' => 'unpaid',
                'label' => __('spmb.ods.tabs.unpaid'),
                'count' => $buckets['unpaid'],
                'color' => $buckets['unpaid'] > 0 ? 'danger' : 'gray',
                'is_active' => $this->activeSubTab === 'unpaid',
            ],
            [
                'key' => 'completed',
                'label' => __('spmb.ods.tabs.completed'),
                'count' => $buckets['completed'],
                'color' => 'success',
                'is_active' => $this->activeSubTab === 'completed',
            ],
        ];
    }

    /**
     * Formatted rows for Stage 1 (Peminat / Prospective Leads).
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function interestRows(): array
    {
        if ($this->activeStage !== 'interests') {
            return [];
        }

        return $this->buildFilteredInterestsQuery()
            ->when(
                $this->activeSubTab === 'uncontacted',
                static fn (Builder $query) => $query->where('is_contacted', false),
            )
            ->when(
                $this->activeSubTab === 'contacted',
                static fn (Builder $query) => $query->where('is_contacted', true),
            )
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->map(static fn (AdmissionInterest $interest): array => [
                'id' => $interest->getKey(),
                'full_name' => $interest->full_name,
                'whatsapp_number' => $interest->whatsapp_number,
                'email' => $interest->email ?? '-',
                'school_origin' => $interest->school_origin,
                'track_name' => $interest->track?->name ?? '-',
                'degree_level' => $interest->degree_level,
                'planned_entry_year' => $interest->planned_entry_year,
                'first_program' => $interest->firstStudyProgram?->name ?? '-',
                'second_program' => $interest->secondStudyProgram?->name,
                'is_contacted' => (bool) $interest->is_contacted,
                'contacted_at_label' => $interest->contacted_at?->format('d M Y H:i'),
                'created_at_label' => $interest->created_at?->format('d M Y H:i') ?? '-',
            ])
            ->values()
            ->all();
    }

    /**
     * Formatted rows for Stage 2 (Pendaftar / Registration Verification).
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function applicantRows(): array
    {
        if ($this->activeStage !== 'applicants') {
            return [];
        }

        $regDocTypeIds = DocumentType::query()
            ->forStage(AdmissionDocumentStage::Registration)
            ->pluck('id')
            ->all();

        return $this->buildFilteredApplicantsQuery()
            ->when(
                $this->activeSubTab === 'needs_verification',
                static fn (Builder $query) => $query->where('status', ApplicantStatus::Submitted->value),
                static fn (Builder $query) => $query->whereIn('status', [
                    ApplicantStatus::Verified->value,
                    ApplicantStatus::Passed->value,
                    ApplicantStatus::Failed->value,
                    ApplicantStatus::Enrolled->value,
                ]),
            )
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(static function (Applicant $applicant) use ($regDocTypeIds): array {
                $regDocs = $applicant->documents->whereIn('document_type_id', $regDocTypeIds);
                $verifiedDocs = $regDocs->where('verification_status', DocumentVerificationStatus::Verified)->count();

                return [
                    'id' => $applicant->getKey(),
                    'initials' => $applicant->initials,
                    'registration_number' => $applicant->registration_number,
                    'full_name' => $applicant->full_name,
                    'email' => $applicant->email ?? '-',
                    'phone' => $applicant->phone ?? '-',
                    'channel' => trim(implode(' • ', array_filter([
                        $applicant->wave?->academicPeriod?->name,
                        $applicant->wave?->name,
                        $applicant->track?->name,
                    ]))),
                    'first_program' => $applicant->firstChoiceProgram?->name ?? '-',
                    'second_program' => $applicant->secondChoiceProgram?->name,
                    'docs_label' => __('spmb.ods.badges.docs_progress', [
                        'verified' => $verifiedDocs,
                        'uploaded' => $regDocs->count(),
                    ]),
                    'status_label' => $applicant->status->getLabel(),
                    'status_color' => $applicant->status->getColor(),
                    'can_verify' => in_array($applicant->status, [ApplicantStatus::Submitted, ApplicantStatus::Draft], true),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Formatted rows for Stage 3 (Peserta Seleksi / Quick Pass or Fail).
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function selectionRows(): array
    {
        if ($this->activeStage !== 'selection') {
            return [];
        }

        return $this->buildFilteredApplicantsQuery()
            ->when(
                $this->activeSubTab === 'in_selection',
                static fn (Builder $query) => $query->where('status', ApplicantStatus::Verified->value),
                static fn (Builder $query) => $query->whereIn('status', [
                    ApplicantStatus::Passed->value,
                    ApplicantStatus::Enrolled->value,
                ]),
            )
            ->orderByDesc('verified_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(static fn (Applicant $applicant): array => [
                'id' => $applicant->getKey(),
                'initials' => $applicant->initials,
                'registration_number' => $applicant->registration_number,
                'full_name' => $applicant->full_name,
                'channel' => trim(implode(' • ', array_filter([
                    $applicant->wave?->name,
                    $applicant->track?->name,
                ]))),
                'first_program' => $applicant->firstChoiceProgram?->name ?? '-',
                'second_program' => $applicant->secondChoiceProgram?->name,
                'accepted_program' => $applicant->acceptedProgram?->name,
                'selection_score' => $applicant->selection_score !== null ? number_format((float) $applicant->selection_score, 2) : '-',
                'status_label' => $applicant->status->getLabel(),
                'status_color' => $applicant->status->getColor(),
                'can_decide' => $applicant->status === ApplicantStatus::Verified,
            ])
            ->values()
            ->all();
    }

    /**
     * Formatted rows for Stage 4 (Daftar Ulang / Re-Registration Verification & Fast NIM).
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function reregistrationRows(): array
    {
        if ($this->activeStage !== 'reregistration') {
            return [];
        }

        $reregistrationService = app(ReregistrationService::class);
        $reregDocTypeIds = DocumentType::query()
            ->forStage(AdmissionDocumentStage::Reregistration)
            ->pluck('id')
            ->all();

        $applicants = $this->buildFilteredApplicantsQuery()
            ->whereIn('status', [ApplicantStatus::Passed->value, ApplicantStatus::Enrolled->value])
            ->orderByDesc('passed_at')
            ->orderByDesc('id')
            ->limit(150)
            ->get();

        return $applicants
            ->filter(function (Applicant $applicant) use ($reregistrationService): bool {
                $bucket = $this->resolveReregistrationBucket($applicant, $reregistrationService);

                return $bucket === $this->activeSubTab;
            })
            ->map(static function (Applicant $applicant) use ($reregistrationService, $reregDocTypeIds): array {
                $reregDocs = $applicant->documents->whereIn('document_type_id', $reregDocTypeIds);
                $verifiedDocs = $reregDocs->where('verification_status', DocumentVerificationStatus::Verified)->count();
                $feeSettled = $reregistrationService->hasSettledReregistrationFee($applicant);

                return [
                    'id' => $applicant->getKey(),
                    'initials' => $applicant->initials,
                    'registration_number' => $applicant->registration_number,
                    'full_name' => $applicant->full_name,
                    'channel' => trim(implode(' • ', array_filter([
                        $applicant->wave?->name,
                        $applicant->track?->name,
                    ]))),
                    'accepted_program' => $applicant->acceptedProgram?->name ?? $applicant->firstChoiceProgram?->name ?? '-',
                    'fee_settled' => $feeSettled,
                    'fee_label' => $feeSettled ? __('spmb.ods.badges.fee_settled') : __('spmb.ods.badges.fee_unpaid'),
                    'fee_color' => $feeSettled ? 'success' : 'danger',
                    'docs_label' => __('spmb.ods.badges.docs_progress', [
                        'verified' => $verifiedDocs,
                        'uploaded' => $reregDocs->count(),
                    ]),
                    'nim' => $applicant->nim,
                    'is_reregistered' => (bool) $applicant->is_reregistered,
                    'status_label' => $applicant->status->getLabel(),
                    'status_color' => $applicant->status->getColor(),
                    'can_verify_docs' => $applicant->status === ApplicantStatus::Passed,
                    'can_generate_nim' => $applicant->status === ApplicantStatus::Passed && $applicant->is_reregistered && blank($applicant->nim),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Resolve the default sub-tab key for a given stage.
     */
    private function defaultSubTabForStage(string $stage): string
    {
        return match ($stage) {
            'interests' => 'uncontacted',
            'applicants' => 'needs_verification',
            'selection' => 'in_selection',
            'reregistration' => 'needs_verification',
            default => 'uncontacted',
        };
    }

    /**
     * Build the filtered AdmissionInterest query honoring the 4 ODS filters and search box.
     *
     * @return Builder<AdmissionInterest>
     */
    private function buildFilteredInterestsQuery(bool $applySearch = true): Builder
    {
        $period = $this->selectedPeriodId !== null
            ? AcademicPeriod::query()->find($this->selectedPeriodId)
            : null;

        return AdmissionInterest::query()
            ->with(['track', 'firstStudyProgram', 'secondStudyProgram'])
            ->when($period !== null, static function (Builder $query) use ($period): void {
                $yearPrefix = substr((string) $period->code, 0, 4);

                $query->where(static function (Builder $sub) use ($period, $yearPrefix): void {
                    $sub->where('planned_entry_year', $period->academic_year)
                        ->orWhere('planned_entry_year', $yearPrefix)
                        ->orWhere('planned_entry_year', 'like', $yearPrefix.'%');
                });
            })
            ->when(
                $this->selectedTrackId !== null,
                fn (Builder $query) => $query->where('admission_track_id', $this->selectedTrackId),
            )
            ->when(
                $this->selectedLearningSystem !== '',
                fn (Builder $query) => $query->whereHas(
                    'track',
                    fn (Builder $trackQuery) => $trackQuery->where('learning_system', $this->selectedLearningSystem),
                ),
            )
            ->when($applySearch && trim($this->search) !== '', function (Builder $query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(static function (Builder $sub) use ($term): void {
                    $sub->where('full_name', 'like', $term)
                        ->orWhere('whatsapp_number', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('school_origin', 'like', $term);
                });
            });
    }

    /**
     * Build the filtered Applicant query honoring the 4 ODS filters and search box.
     *
     * @return Builder<Applicant>
     */
    private function buildFilteredApplicantsQuery(bool $applySearch = true): Builder
    {
        return Applicant::query()
            ->with([
                'wave.academicPeriod',
                'track',
                'firstChoiceProgram',
                'secondChoiceProgram',
                'acceptedProgram',
                'documents',
                'invoices',
            ])
            ->when(
                $this->selectedPeriodId !== null,
                fn (Builder $query) => $query->whereHas(
                    'wave',
                    fn (Builder $waveQuery) => $waveQuery->where('academic_period_id', $this->selectedPeriodId),
                ),
            )
            ->when(
                $this->selectedWaveId !== null,
                fn (Builder $query) => $query->where('admission_wave_id', $this->selectedWaveId),
            )
            ->when(
                $this->selectedTrackId !== null,
                fn (Builder $query) => $query->where('admission_track_id', $this->selectedTrackId),
            )
            ->when(
                $this->selectedLearningSystem !== '',
                fn (Builder $query) => $query->whereHas(
                    'track',
                    fn (Builder $trackQuery) => $trackQuery->where('learning_system', $this->selectedLearningSystem),
                ),
            )
            ->when($applySearch && trim($this->search) !== '', function (Builder $query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(static function (Builder $sub) use ($term): void {
                    $sub->where('full_name', 'like', $term)
                        ->orWhere('registration_number', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('nim', 'like', $term);
                });
            });
    }

    /**
     * Partition passed/enrolled applicants into Stage 4 re-registration buckets.
     *
     * @return array{needs_verification: int, unpaid: int, completed: int}
     */
    private function reregistrationBucketCounts(): array
    {
        $reregistrationService = app(ReregistrationService::class);
        $counts = [
            'needs_verification' => 0,
            'unpaid' => 0,
            'completed' => 0,
        ];

        /** @var Collection<int, Applicant> $applicants */
        $applicants = $this->buildFilteredApplicantsQuery(applySearch: false)
            ->whereIn('status', [ApplicantStatus::Passed->value, ApplicantStatus::Enrolled->value])
            ->get();

        foreach ($applicants as $applicant) {
            $bucket = $this->resolveReregistrationBucket($applicant, $reregistrationService);
            $counts[$bucket]++;
        }

        return $counts;
    }

    /**
     * Determine which Stage 4 sub-tab bucket a passed/enrolled applicant belongs to.
     */
    private function resolveReregistrationBucket(
        Applicant $applicant,
        ReregistrationService $reregistrationService,
    ): string {
        if ($applicant->is_reregistered || $applicant->status === ApplicantStatus::Enrolled) {
            return 'completed';
        }

        if (! $reregistrationService->hasSettledReregistrationFee($applicant)) {
            return 'unpaid';
        }

        return 'needs_verification';
    }

    /**
     * Invalidate all memoized Livewire computed properties after mutations or filter updates.
     */
    private function clearComputedCache(): void
    {
        unset(
            $this->waveOptions,
            $this->hasActiveFilters,
            $this->stageCards,
            $this->subTabs,
            $this->interestRows,
            $this->applicantRows,
            $this->selectionRows,
            $this->reregistrationRows,
        );
    }
}
