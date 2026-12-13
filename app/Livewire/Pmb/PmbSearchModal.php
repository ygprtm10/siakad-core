<?php

namespace App\Livewire\Pmb;

use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * SEVIMA-style command-palette search modal mounted inside the public PMB layout.
 * Uses native Filament modal and renders dynamic category shortcuts or live search results.
 */
class PmbSearchModal extends Component
{
    public string $search = '';

    /**
     * Reset the active search keyword.
     */
    public function clearSearch(): void
    {
        $this->search = '';
    }

    /**
     * Determine whether the user has entered a non-empty search keyword.
     */
    #[Computed]
    public function hasQuery(): bool
    {
        return trim($this->search) !== '';
    }

    /**
     * Build the default empty-query category shortcut rows with dynamic database counts.
     *
     * @return list<array{title: string, subtitle: string, url: string, icon: string, external: bool}>
     */
    #[Computed]
    public function categoryShortcuts(): array
    {
        $service = app(PmbStorefrontService::class);
        $counts = $service->getSearchCategoryCounts();

        return [
            [
                'title' => __('pmb.search_modal.programs_title'),
                'subtitle' => __('pmb.search_modal.programs_subtitle', [
                    'count' => $counts['programs_count'],
                ]),
                'url' => route('pmb.programs'),
                'icon' => 'heroicon-o-academic-cap',
                'external' => false,
            ],
            [
                'title' => __('pmb.search_modal.tracks_title'),
                'subtitle' => __('pmb.search_modal.tracks_subtitle', [
                    'tracks' => $counts['tracks_count'],
                    'groups' => $counts['track_groups_count'],
                ]),
                'url' => route('pmb.tracks'),
                'icon' => 'heroicon-o-clipboard-document-list',
                'external' => false,
            ],
            [
                'title' => __('pmb.search_modal.tuition_title'),
                'subtitle' => __('pmb.search_modal.tuition_subtitle'),
                'url' => route('pmb.promo'),
                'icon' => 'heroicon-o-banknotes',
                'external' => false,
            ],
        ];
    }

    /**
     * Query matching Study Programs when a search keyword is present.
     *
     * @return list<array{id: int, name: string, faculty_name: string, degree_level: string, accreditation: ?string, url: string}>
     */
    #[Computed]
    public function matchingPrograms(): array
    {
        if (! $this->hasQuery) {
            return [];
        }

        return app(PmbStorefrontService::class)
            ->getStudyPrograms(search: $this->search, limit: 6)
            ->map(static fn ($program): array => [
                'id' => $program->getKey(),
                'name' => $program->name,
                'faculty_name' => $program->faculty?->name ?? '-',
                'degree_level' => $program->degree_level,
                'accreditation' => $program->accreditation,
                'url' => route('pmb.programs.show', ['slug' => $program->slug]),
            ])
            ->values()
            ->all();
    }

    /**
     * Query matching Registration Tracks when a search keyword is present.
     *
     * @return list<array{id: int, name: string, degree_level: string, summary: string, promo_label: ?string, url: string}>
     */
    #[Computed]
    public function matchingTracks(): array
    {
        if (! $this->hasQuery) {
            return [];
        }

        return app(PmbStorefrontService::class)
            ->searchAdmissionTracks(search: $this->search, limit: 6)
            ->map(static fn ($track): array => [
                'id' => $track->getKey(),
                'name' => $track->name,
                'degree_level' => $track->degree_level ?: 'S1',
                'summary' => (string) ($track->short_summary ?: $track->description ?: ''),
                'promo_label' => $track->promo_label,
                'url' => route('pmb.tracks.show', ['track' => $track->getKey()]),
            ])
            ->values()
            ->all();
    }

    /**
     * Determine whether any live search results exist for the current query.
     */
    #[Computed]
    public function hasResults(): bool
    {
        return $this->matchingPrograms !== [] || $this->matchingTracks !== [];
    }

    public function render(): View
    {
        return view('livewire.pmb.pmb-search-modal');
    }
}
