<?php

namespace App\Livewire\Pmb;

use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Public SEVIMA-style Registration Tracks Directory (/pmb/tracks) featuring an overlapping
 * 4-column filter bar (Degree Level, Track, Study Program, Status + Apply) and degree-grouped collapsible sections.
 */
class TracksDirectory extends Component
{
    #[Url(as: 'degree', except: 'all')]
    public string $activeDegree = 'all';

    #[Url(as: 'period', except: '')]
    public string $selectedPeriodId = '';

    #[Url(as: 'track', except: '')]
    public string $selectedTrackId = '';

    #[Url(as: 'program', except: '')]
    public string $selectedProgramId = '';

    #[Url(as: 'status', except: 'all')]
    public string $selectedStatus = 'all';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public string $filterDegree = 'all';

    public string $filterTrackId = '';

    public string $filterProgramId = '';

    public string $filterStatus = 'all';

    public function mount(): void
    {
        $this->filterDegree = $this->activeDegree;
        $this->filterTrackId = $this->selectedTrackId;
        $this->filterProgramId = $this->selectedProgramId;
        $this->filterStatus = $this->selectedStatus;
    }

    /**
     * Apply the 4-column filter bar selections cleanly.
     */
    public function applyFilters(): void
    {
        $this->activeDegree = $this->filterDegree !== '' ? $this->filterDegree : 'all';
        $this->selectedTrackId = $this->filterTrackId;
        $this->selectedProgramId = $this->filterProgramId;
        $this->selectedStatus = $this->filterStatus !== '' ? $this->filterStatus : 'all';
    }

    /**
     * Reset all active directory filters back to defaults.
     */
    public function resetFilters(): void
    {
        $this->activeDegree = 'all';
        $this->selectedPeriodId = '';
        $this->selectedTrackId = '';
        $this->selectedProgramId = '';
        $this->selectedStatus = 'all';
        $this->search = '';

        $this->filterDegree = 'all';
        $this->filterTrackId = '';
        $this->filterProgramId = '';
        $this->filterStatus = 'all';
    }

    /**
     * Switch the active degree filter directly.
     */
    public function selectDegree(string $degree): void
    {
        $this->activeDegree = $degree;
        $this->filterDegree = $degree;
    }

    /**
     * Resolve degree filter options including RPL and track degrees.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function degreeTabs(): array
    {
        return ['all' => __('pmb.home.tab_all')] + app(PmbStorefrontService::class)->getAvailableDegreeLevels(includeTrackDegrees: true);
    }

    /**
     * Resolve available academic periods for filtering.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function periodOptions(): array
    {
        return app(PmbStorefrontService::class)
            ->getAvailablePeriods()
            ->map(static fn ($period): array => [
                'id' => $period->getKey(),
                'label' => $period->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve active admission tracks for filtering.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function trackOptions(): array
    {
        return app(PmbStorefrontService::class)
            ->getActiveTracks()
            ->map(static fn ($track): array => [
                'id' => $track->getKey(),
                'label' => $track->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve active study programs for filtering.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function programOptions(): array
    {
        return app(PmbStorefrontService::class)
            ->getStudyPrograms()
            ->map(static fn ($program): array => [
                'id' => $program->getKey(),
                'label' => sprintf('%s (%s)', $program->name, $program->degree_level),
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve schedule status filter options (Open / Upcoming / Closed).
     *
     * @return array<string, string>
     */
    #[Computed]
    public function statusOptions(): array
    {
        return [
            'all' => __('pmb.tracks.filter_all_statuses'),
            'open' => __('pmb.tracks.status.open'),
            'upcoming' => __('pmb.tracks.status.upcoming'),
            'closed' => __('pmb.tracks.status.closed'),
        ];
    }

    /**
     * Resolve flat filtered wave + track offerings.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function offerings(): array
    {
        return app(PmbStorefrontService::class)->getTrackOfferings(
            academicPeriodId: $this->selectedPeriodId !== '' ? (int) $this->selectedPeriodId : null,
            trackId: $this->selectedTrackId !== '' ? (int) $this->selectedTrackId : null,
            degreeLevel: $this->activeDegree,
            search: $this->search,
            studyProgramId: $this->selectedProgramId !== '' ? (int) $this->selectedProgramId : null,
            status: $this->selectedStatus,
        );
    }

    /**
     * Resolve offerings grouped into collapsible sections by degree level.
     *
     * @return list<array{degree_level: string, degree_label: string, count: int, offerings: list<array<string, mixed>>}>
     */
    #[Computed]
    public function groupedSections(): array
    {
        return app(PmbStorefrontService::class)->groupOfferingsByDegree($this->offerings);
    }

    public function render(): View
    {
        return view('livewire.pmb.tracks-directory')
            ->layout('layouts.pmb', [
                'title' => __('pmb.tracks.title'),
            ]);
    }
}
