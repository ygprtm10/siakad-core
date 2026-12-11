<?php

namespace App\Livewire\Pmb;

use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Public Admission Tracks & Schedules Directory (/pmb/tracks) with degree, period, and track filters.
 */
class TracksDirectory extends Component
{
    #[Url(as: 'degree', except: 'all')]
    public string $activeDegree = 'all';

    #[Url(as: 'period', except: '')]
    public string $selectedPeriodId = '';

    #[Url(as: 'track', except: '')]
    public string $selectedTrackId = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /**
     * Switch the active degree filter tab.
     */
    public function selectDegree(string $degree): void
    {
        $this->activeDegree = $degree;
    }

    /**
     * Resolve degree filter tabs.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function degreeTabs(): array
    {
        return ['all' => __('pmb.home.tab_all')] + app(PmbStorefrontService::class)->getAvailableDegreeLevels();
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
     * Resolve filtered wave + track offerings.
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
        );
    }

    public function render(): View
    {
        return view('livewire.pmb.tracks-directory')
            ->layout('layouts.pmb', [
                'title' => __('pmb.tracks.title'),
            ]);
    }
}
