<?php

namespace App\Livewire\Pmb;

use App\Models\Admission\AdmissionTrack;
use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * SEVIMA-style Public Admission Track Detail page (/pmb/tracks/{track}) featuring
 * 3 overlapping summary cards, administrative requirements, selection schedule table,
 * and right-side sticky study program selector gating registration continuation.
 */
class TrackDetail extends Component
{
    public AdmissionTrack $track;

    public ?int $waveId = null;

    public string $selectedProgramId = '';

    public function mount(AdmissionTrack $track): void
    {
        abort_unless($track->is_active, 404);

        $this->track = $track;
        $queryWave = request()->query('wave');
        $this->waveId = filled($queryWave) ? (int) $queryWave : null;

        $queryProgram = request()->query('program');
        if (filled($queryProgram) && ctype_digit((string) $queryProgram)) {
            $eligibleIds = array_column($this->detail['eligible_programs'], 'id');
            if (in_array((int) $queryProgram, $eligibleIds, true)) {
                $this->selectedProgramId = (string) $queryProgram;
            }
        }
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

    /**
     * Determine whether a valid study program has been selected for proceeding to /pmb/register.
     */
    #[Computed]
    public function canProceed(): bool
    {
        return ! $this->detail['is_closed'] && filled($this->selectedProgramId);
    }

    /**
     * Navigate to the structured registration form with the selected track and study program.
     */
    public function proceedToRegistration(): RedirectResponse|Redirector|null
    {
        if (! $this->canProceed) {
            return null;
        }

        $eligibleIds = array_column($this->detail['eligible_programs'], 'id');
        $programId = (int) $this->selectedProgramId;

        if (! in_array($programId, $eligibleIds, true)) {
            return null;
        }

        $params = array_filter([
            'track' => $this->track->getKey(),
            'program' => $programId,
            'wave' => $this->detail['selected_offering']['wave_id'] ?? $this->waveId,
        ]);

        return redirect()->to(route('pmb.register', $params));
    }

    public function render(): View
    {
        return view('livewire.pmb.track-detail')
            ->layout('layouts.pmb', [
                'title' => $this->track->name,
            ]);
    }
}
