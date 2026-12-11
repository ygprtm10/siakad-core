<?php

namespace App\Livewire\Pmb;

use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Public Study Program Catalog (/pmb/programs) filterable by degree level tabs and live search.
 */
class ProgramCatalog extends Component
{
    #[Url(as: 'degree', except: 'all')]
    public string $activeDegree = 'all';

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
     * Resolve degree tabs for the catalog filter bar.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function degreeTabs(): array
    {
        return ['all' => __('pmb.home.tab_all')] + app(PmbStorefrontService::class)->getAvailableDegreeLevels();
    }

    /**
     * Resolve filtered study program cards.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function programs(): array
    {
        $service = app(PmbStorefrontService::class);

        return $service->getStudyPrograms(
            degreeLevel: $this->activeDegree === 'all' ? null : $this->activeDegree,
            search: $this->search,
        )->map(static fn ($program): array => [
            'id' => $program->getKey(),
            'slug' => $program->slug,
            'name' => $program->name,
            'faculty_name' => $program->faculty?->name ?? '-',
            'degree_level' => $program->degree_level,
            'degree_label' => $service->getDegreeLabel($program->degree_level),
            'degree_title' => $program->degree_title,
            'study_duration' => $program->study_duration,
            'total_credits' => (int) $program->total_credits,
            'accreditation' => $program->accreditation,
            'learning_system' => $program->learning_system,
            'short_career_summary' => $program->short_career_summary,
            'detail_url' => route('pmb.programs.show', ['slug' => $program->slug]),
            'register_url' => route('pmb.register', ['program' => $program->slug]),
        ])->values()->all();
    }

    public function render(): View
    {
        return view('livewire.pmb.program-catalog')
            ->layout('layouts.pmb', [
                'title' => __('pmb.programs.title'),
            ]);
    }
}
