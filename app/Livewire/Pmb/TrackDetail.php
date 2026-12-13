<?php

namespace App\Livewire\Pmb;

use App\Models\Admission\AdmissionTrack;
use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Public Admission Track Detail page (/pmb/tracks/{track}) displaying requirements,
 * scholarship/tuition benefits, selection timeline, active wave dates, and registration CTA.
 */
class TrackDetail extends Component
{
    public AdmissionTrack $track;

    public ?int $waveId = null;

    public function mount(AdmissionTrack $track): void
    {
        abort_unless($track->is_active, 404);

        $this->track = $track;
        $queryWave = request()->query('wave');
        $this->waveId = filled($queryWave) ? (int) $queryWave : null;
    }

    /**
     * Resolve complete track detail view-model payload via PmbStorefrontService.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function detail(): array
    {
        return app(PmbStorefrontService::class)->getTrackDetailData($this->track, $this->waveId);
    }

    public function render(): View
    {
        return view('livewire.pmb.track-detail')
            ->layout('layouts.pmb', [
                'title' => $this->track->name,
            ]);
    }
}

