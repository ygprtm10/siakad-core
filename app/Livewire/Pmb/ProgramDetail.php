<?php

namespace App\Livewire\Pmb;

use App\Models\Reference\StudyProgram;
use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Public Study Program Detail page (/pmb/programs/{slug}) with stat cards,
 * Alpine.js interactive tabs, and sticky right-side Registration CTA card.
 */
class ProgramDetail extends Component
{
    public StudyProgram $studyProgram;

    public function mount(string $slug): void
    {
        $this->studyProgram = StudyProgram::query()
            ->withoutUnitScope()
            ->with('faculty')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();
    }

    /**
     * Compute complete structured detail view payload via PmbStorefrontService.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function detail(): array
    {
        return app(PmbStorefrontService::class)->getProgramDetailData($this->studyProgram);
    }

    public function render(): View
    {
        return view('livewire.pmb.program-detail')
            ->layout('layouts.pmb', [
                'title' => $this->studyProgram->name,
            ]);
    }
}
