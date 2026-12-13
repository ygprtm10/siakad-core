<?php

namespace App\Livewire\Pmb;

use App\Models\Admission\AdmissionInterest;
use App\Models\Admission\AdmissionTrack;
use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * SEVIMA-style prospective student interest form (/pmb/tracks/{track}/interest) for closed admission tracks.
 * Persists leads into admission_interests for PMB staff follow-up.
 */
class TrackInterestForm extends Component
{
    public AdmissionTrack $track;

    public ?int $waveId = null;

    public string $fullName = '';

    public string $whatsappNumber = '';

    public string $email = '';

    public string $birthDate = '';

    public string $schoolOrigin = '';

    public string $degreeLevel = '';

    public string $plannedEntryYear = '';

    public string $firstStudyProgramId = '';

    public string $secondStudyProgramId = '';

    public bool $consentGiven = false;

    public bool $submitted = false;

    public function mount(AdmissionTrack $track): void
    {
        abort_unless($track->is_active, 404);

        $this->track = $track;
        $queryWave = request()->query('wave');
        $this->waveId = filled($queryWave) ? (int) $queryWave : null;

        $detail = app(PmbStorefrontService::class)->getTrackDetailData($this->track, $this->waveId);
        $this->degreeLevel = (string) ($detail['degree_level'] ?? 'S1');
        $this->plannedEntryYear = $this->entryYearOptions[0] ?? sprintf('%d/%d', now()->year, now()->year + 1);
    }

    /**
     * Validate and save the prospective student lead into admission_interests.
     */
    public function submit(): void
    {
        $validated = $this->validate([
            'fullName' => ['required', 'string', 'min:3', 'max:150'],
            'whatsappNumber' => ['required', 'string', 'min:9', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'birthDate' => ['nullable', 'date', 'before:today'],
            'schoolOrigin' => ['required', 'string', 'min:2', 'max:150'],
            'degreeLevel' => ['required', 'string', 'max:20'],
            'plannedEntryYear' => ['required', 'string', 'max:20'],
            'firstStudyProgramId' => ['nullable', 'integer', 'exists:ref_study_programs,id'],
            'secondStudyProgramId' => ['nullable', 'integer', 'exists:ref_study_programs,id', 'different:firstStudyProgramId'],
            'consentGiven' => ['accepted'],
        ]);

        AdmissionInterest::query()->create([
            'admission_track_id' => $this->track->getKey(),
            'full_name' => trim($validated['fullName']),
            'whatsapp_number' => trim($validated['whatsappNumber']),
            'email' => filled($validated['email']) ? trim((string) $validated['email']) : null,
            'birth_date' => filled($validated['birthDate']) ? $validated['birthDate'] : null,
            'school_origin' => trim($validated['schoolOrigin']),
            'degree_level' => trim($validated['degreeLevel']),
            'planned_entry_year' => trim($validated['plannedEntryYear']),
            'first_study_program_id' => filled($validated['firstStudyProgramId']) ? (int) $validated['firstStudyProgramId'] : null,
            'second_study_program_id' => filled($validated['secondStudyProgramId']) ? (int) $validated['secondStudyProgramId'] : null,
            'consent_given' => (bool) $validated['consentGiven'],
        ]);

        $this->submitted = true;
    }

    /**
     * Resolve track summary metadata for the right-hand sticky card and hero header.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function detail(): array
    {
        return app(PmbStorefrontService::class)->getTrackDetailData($this->track, $this->waveId);
    }

    /**
     * Resolve selectable degree levels for the interest form.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function degreeOptions(): array
    {
        return app(PmbStorefrontService::class)->getAvailableDegreeLevels(includeTrackDegrees: true);
    }

    /**
     * Resolve planned academic entry year options.
     *
     * @return list<string>
     */
    #[Computed]
    public function entryYearOptions(): array
    {
        $year = (int) now()->year;

        return [
            sprintf('%d/%d', $year, $year + 1),
            sprintf('%d/%d', $year + 1, $year + 2),
            sprintf('%d/%d', $year + 2, $year + 3),
        ];
    }

    /**
     * Resolve active study programs for 1st and 2nd preference dropdowns.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function studyProgramOptions(): array
    {
        return app(PmbStorefrontService::class)
            ->getStudyPrograms()
            ->map(static fn ($program): array => [
                'id' => $program->getKey(),
                'label' => sprintf('%s %s', $program->degree_level, $program->name),
            ])
            ->values()
            ->all();
    }

    public function render(): View
    {
        return view('livewire.pmb.track-interest')
            ->layout('layouts.pmb', [
                'title' => __('pmb.interest.title').' — '.$this->track->name,
            ]);
    }
}
