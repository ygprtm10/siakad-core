<?php

namespace App\Livewire\Pmb;

use App\Models\Reference\StudyProgram;
use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * 3-Step Public PMB Registration Wizard (/pmb/register) implementing "One step, one question" UX:
 * Step 1: Select Period & Study Program -> Step 2: Select Wave & Track -> Step 3: Fill Initial Form.
 */
class RegistrationWizard extends Component
{
    public int $currentStep = 1;

    public ?int $selectedPeriodId = null;

    public ?int $selectedProgramId = null;

    public ?string $selectedOfferingKey = null;

    public ?int $selectedWaveId = null;

    public ?int $selectedTrackId = null;

    public string $fullName = '';

    public string $nationalIdNumber = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public function mount(): void
    {
        $service = app(PmbStorefrontService::class);
        $periods = $service->getAvailablePeriods();

        $queryPeriod = request()->query('period');
        if (filled($queryPeriod) && $periods->contains('id', (int) $queryPeriod)) {
            $this->selectedPeriodId = (int) $queryPeriod;
        } else {
            $this->selectedPeriodId = $periods->first()?->getKey();
        }

        $queryProgramSlug = request()->query('program');
        if (filled($queryProgramSlug)) {
            $matchedProgram = StudyProgram::query()
                ->withoutUnitScope()
                ->where('is_active', true)
                ->where('slug', (string) $queryProgramSlug)
                ->first();

            if ($matchedProgram !== null) {
                $this->selectedProgramId = $matchedProgram->getKey();
            }
        }

        $queryWave = request()->query('wave');
        $queryTrack = request()->query('track');
        if (filled($queryWave) && filled($queryTrack)) {
            $this->selectOffering((int) $queryWave, (int) $queryTrack);
        }
    }

    /**
     * Select an academic intake period on Step 1.
     */
    public function selectPeriod(int $periodId): void
    {
        $this->selectedPeriodId = $periodId;
        $this->resetTrackSelection();
    }

    /**
     * Select a first-choice study program on Step 1.
     */
    public function selectProgram(int $programId): void
    {
        $this->selectedProgramId = $programId;
        $this->resetTrackSelection();
    }

    /**
     * Select a Wave + Track combination card on Step 2.
     */
    public function selectOffering(int $waveId, int $trackId): void
    {
        $this->selectedWaveId = $waveId;
        $this->selectedTrackId = $trackId;
        $this->selectedOfferingKey = sprintf('%d:%d', $waveId, $trackId);
    }

    /**
     * Validate current step and advance to the next step.
     */
    public function nextStep(): void
    {
        if ($this->currentStep === 1) {
            $this->validate([
                'selectedPeriodId' => ['required', 'integer', 'exists:ref_academic_periods,id'],
                'selectedProgramId' => ['required', 'integer', 'exists:ref_study_programs,id'],
            ]);

            $availableOfferings = $this->availableOfferings;
            if ($this->selectedOfferingKey !== null) {
                $stillValid = collect($availableOfferings)->contains('key', $this->selectedOfferingKey);
                if (! $stillValid) {
                    $this->resetTrackSelection();
                }
            }

            if ($this->selectedOfferingKey === null && $availableOfferings !== []) {
                $first = $availableOfferings[0];
                $this->selectOffering((int) $first['wave_id'], (int) $first['track_id']);
            }

            $this->currentStep = 2;

            return;
        }

        if ($this->currentStep === 2) {
            $this->validate([
                'selectedWaveId' => ['required', 'integer', 'exists:admission_waves,id'],
                'selectedTrackId' => ['required', 'integer', 'exists:admission_tracks,id'],
            ]);

            $this->currentStep = 3;
        }
    }

    /**
     * Return to the previous wizard step.
     */
    public function previousStep(): void
    {
        if ($this->currentStep > 1) {
            $this->currentStep--;
        }
    }

    /**
     * Jump back to an already-completed step from the stepper header.
     */
    public function goToStep(int $step): void
    {
        if ($step >= 1 && $step < $this->currentStep) {
            $this->currentStep = $step;
        }
    }

    /**
     * Validate Step 3, transactionally provision User + Applicant + Form Invoice, log in, and redirect to /admission.
     */
    public function submit(): RedirectResponse|Redirector
    {
        $this->validate([
            'selectedPeriodId' => ['required', 'integer', 'exists:ref_academic_periods,id'],
            'selectedProgramId' => ['required', 'integer', 'exists:ref_study_programs,id'],
            'selectedWaveId' => ['required', 'integer', 'exists:admission_waves,id'],
            'selectedTrackId' => ['required', 'integer', 'exists:admission_tracks,id'],
            'fullName' => ['required', 'string', 'min:3', 'max:150'],
            'nationalIdNumber' => ['required', 'digits:16'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'min:9', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'same:passwordConfirmation'],
            'passwordConfirmation' => ['required', 'string', 'min:8'],
        ]);

        $result = app(PmbStorefrontService::class)->registerApplicantFromWizard([
            'wave_id' => (int) $this->selectedWaveId,
            'track_id' => (int) $this->selectedTrackId,
            'study_program_id' => (int) $this->selectedProgramId,
            'full_name' => $this->fullName,
            'national_id_number' => $this->nationalIdNumber,
            'email' => $this->email,
            'phone' => $this->phone,
            'password' => $this->password,
        ]);

        Auth::login($result['user']);

        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        return redirect()->to('/admission');
    }

    /**
     * Compute stepper header items with active/completed status flags.
     *
     * @return list<array{number: int, label: string, is_active: bool, is_completed: bool}>
     */
    #[Computed]
    public function stepperSteps(): array
    {
        $labels = [
            1 => __('pmb.wizard.steps.program'),
            2 => __('pmb.wizard.steps.track'),
            3 => __('pmb.wizard.steps.form'),
        ];

        $steps = [];

        foreach ($labels as $number => $label) {
            $steps[] = [
                'number' => $number,
                'label' => $label,
                'is_active' => $this->currentStep === $number,
                'is_completed' => $this->currentStep > $number,
            ];
        }

        return $steps;
    }

    /**
     * Resolve selectable academic period cards for Step 1.
     *
     * @return list<array{id: int, name: string, start_label: string}>
     */
    #[Computed]
    public function periodCards(): array
    {
        return app(PmbStorefrontService::class)
            ->getAvailablePeriods()
            ->map(static fn ($period): array => [
                'id' => $period->getKey(),
                'name' => $period->name,
                'start_label' => $period->start_date !== null
                    ? __('pmb.wizard.starting_label', ['date' => $period->start_date->translatedFormat('M Y')])
                    : $period->academic_year,
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve selectable active study program cards for Step 1.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function programCards(): array
    {
        $service = app(PmbStorefrontService::class);

        return $service->getStudyPrograms()->map(static fn ($program): array => [
            'id' => $program->getKey(),
            'name' => $program->name,
            'faculty_name' => $program->faculty?->name ?? '-',
            'degree_level' => $program->degree_level,
            'degree_label' => $service->getDegreeLabel($program->degree_level),
            'accreditation' => $program->accreditation,
            'degree_title' => $program->degree_title,
        ])->values()->all();
    }

    /**
     * Resolve active Wave + Track offerings matching the selected Period and Study Program's degree level.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function availableOfferings(): array
    {
        $service = app(PmbStorefrontService::class);
        $selectedProgram = $this->selectedProgramId !== null
            ? StudyProgram::query()->withoutUnitScope()->find($this->selectedProgramId)
            : null;

        $offerings = $service->getTrackOfferings(
            academicPeriodId: $this->selectedPeriodId,
            degreeLevel: $selectedProgram?->degree_level,
        );

        // Fall back to all active tracks in the period when no degree-specific wave exists.
        if ($offerings === []) {
            $offerings = $service->getTrackOfferings(academicPeriodId: $this->selectedPeriodId);
        }

        return $offerings;
    }

    /**
     * Resolve concise summary of chosen Program, Period, Wave, and Track for Step 3 confirmation.
     *
     * @return array{period_name: string, program_name: string, wave_name: string, track_name: string, fee_label: string}
     */
    #[Computed]
    public function selectedSummary(): array
    {
        $periodName = collect($this->periodCards)
            ->firstWhere('id', $this->selectedPeriodId)['name'] ?? '-';
        $program = collect($this->programCards)
            ->firstWhere('id', $this->selectedProgramId);
        $offering = collect($this->availableOfferings)
            ->firstWhere('key', $this->selectedOfferingKey);

        return [
            'period_name' => (string) $periodName,
            'program_name' => $program !== null
                ? sprintf('%s (%s)', $program['name'], $program['degree_level'])
                : '-',
            'wave_name' => (string) ($offering['wave_name'] ?? '-'),
            'track_name' => (string) ($offering['track_name'] ?? '-'),
            'fee_label' => (string) ($offering['effective_fee_label'] ?? '-'),
        ];
    }

    public function render(): View
    {
        return view('livewire.pmb.registration-wizard')
            ->layout('layouts.pmb', [
                'title' => __('pmb.wizard.title'),
            ]);
    }

    /**
     * Clear selected wave and track when Step 1 parameters change.
     */
    private function resetTrackSelection(): void
    {
        $this->selectedOfferingKey = null;
        $this->selectedWaveId = null;
        $this->selectedTrackId = null;
    }
}
