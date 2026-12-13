<?php

namespace App\Livewire\Pmb;

use App\Enums\Gender;
use App\Enums\RegionLevel;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\Applicant;
use App\Models\Reference\Region;
use App\Models\Reference\StudyProgram;
use App\Services\Admission\PmbReferralTrackingService;
use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * SEVIMA-style Structured Public PMB Registration Form (/pmb/register).
 * Requires an active, open admission track (?track=) and captures Personal Information,
 * School Origin (with cascading ref_regions), and Study Program Choices, preserving the
 * transactional User (ID Pendaftar + ddmmyyyy PIN), Applicant, Invoice, and Email pipeline.
 */
class RegistrationWizard extends Component
{
    public ?int $trackId = null;

    public ?int $waveId = null;

    public string $fullName = '';

    public string $gender = 'M';

    public string $phone = '';

    public string $email = '';

    public string $dateOfBirth = '';

    public string $birthPlace = '';

    public string $nationality = 'Indonesia';

    public string $nationalIdNumber = '';

    public string $schoolProvinceId = '';

    public string $schoolRegencyId = '';

    public string $schoolType = 'SMA';

    public string $schoolNpsnName = '';

    public string $schoolMajor = 'IPA';

    public string $graduationYear = '';

    public string $firstStudyProgramId = '';

    public string $secondStudyProgramId = '';

    public string $referralCode = '';

    public ?string $websiteReferralCode = null;

    public function mount(): void
    {
        $referralService = app(PmbReferralTrackingService::class);
        $referralService->captureFromRequest(request());

        $queryTrack = request()->query('track');
        if (! filled($queryTrack) || ! ctype_digit((string) $queryTrack)) {
            $this->redirectRoute('pmb.tracks');

            return;
        }

        $track = AdmissionTrack::query()->active()->find((int) $queryTrack);
        if ($track === null) {
            $this->redirectRoute('pmb.tracks');

            return;
        }

        $service = app(PmbStorefrontService::class);
        $queryWave = request()->query('wave');
        $waveId = (filled($queryWave) && ctype_digit((string) $queryWave)) ? (int) $queryWave : null;

        $offerings = $service->getTrackOfferings(trackId: $track->getKey());
        $selectedOffering = $waveId !== null
            ? collect($offerings)->firstWhere('wave_id', $waveId)
            : collect($offerings)->first(static fn (array $item): bool => ! $item['is_closed']);
        $selectedOffering ??= $offerings[0] ?? null;

        if ($selectedOffering === null || (bool) $selectedOffering['is_closed']) {
            $this->redirectRoute('pmb.tracks');

            return;
        }

        $this->trackId = $track->getKey();
        $this->waveId = (int) $selectedOffering['wave_id'];
        $this->graduationYear = (string) now()->year;
        $this->websiteReferralCode = $referralService->getWebsiteReferralCode();

        if ($track->allows_referral) {
            $this->referralCode = (string) ($referralService->getPrefilledReferrerCode() ?? '');
        }

        // Pre-populate Study Program Choice 1 from either numeric ID (?program=1) or slug (?program=informatics).
        $queryProgram = request()->query('program');
        if (filled($queryProgram)) {
            $matchedProgram = ctype_digit((string) $queryProgram)
                ? StudyProgram::query()->withoutUnitScope()->where('is_active', true)->find((int) $queryProgram)
                : StudyProgram::query()->withoutUnitScope()->where('is_active', true)->where('slug', (string) $queryProgram)->first();

            if ($matchedProgram !== null) {
                $this->firstStudyProgramId = (string) $matchedProgram->getKey();
            }
        }
    }

    /**
     * Reset selected regency whenever the school province changes.
     */
    public function updatedSchoolProvinceId(): void
    {
        $this->schoolRegencyId = '';
    }

    /**
     * Resolve selected track + wave metadata for the top "Kamu Memilih Jalur Pendaftaran" card.
     *
     * @return array<string, mixed>|null
     */
    #[Computed]
    public function selectedOffering(): ?array
    {
        if ($this->trackId === null) {
            return null;
        }

        $offerings = app(PmbStorefrontService::class)->getTrackOfferings(trackId: $this->trackId);

        if ($this->waveId !== null) {
            return collect($offerings)->firstWhere('wave_id', $this->waveId) ?? ($offerings[0] ?? null);
        }

        return $offerings[0] ?? null;
    }

    /**
     * Determine whether the selected admission track allows entering a referral code.
     */
    #[Computed]
    public function allowsReferral(): bool
    {
        return (bool) ($this->selectedOffering['allows_referral'] ?? false);
    }

    /**
     * Resolve province dropdown options from ref_regions (level = province).
     *
     * @return list<array{id: int, name: string}>
     */
    #[Computed]
    public function provinceOptions(): array
    {
        return Region::query()
            ->ofLevel(RegionLevel::Province)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn (Region $region): array => [
                'id' => $region->getKey(),
                'name' => $region->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve cascading regency/city dropdown options for the chosen school province.
     *
     * @return list<array{id: int, name: string}>
     */
    #[Computed]
    public function regencyOptions(): array
    {
        if (! filled($this->schoolProvinceId) || ! ctype_digit($this->schoolProvinceId)) {
            return [];
        }

        return Region::query()
            ->ofLevel(RegionLevel::Regency)
            ->where('parent_id', (int) $this->schoolProvinceId)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn (Region $region): array => [
                'id' => $region->getKey(),
                'name' => $region->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve selectable school type options.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function schoolTypeOptions(): array
    {
        return (array) __('pmb.register_form.school_types');
    }

    /**
     * Resolve selectable school major options.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function schoolMajorOptions(): array
    {
        return (array) __('pmb.register_form.school_majors');
    }

    /**
     * Resolve selectable graduation year options.
     *
     * @return list<int>
     */
    #[Computed]
    public function graduationYearOptions(): array
    {
        $currentYear = (int) now()->year;

        return range($currentYear, max(2000, $currentYear - 15));
    }

    /**
     * Resolve eligible study programs for Choice 1 and Choice 2 dropdowns.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function studyProgramOptions(): array
    {
        $service = app(PmbStorefrontService::class);
        $offering = $this->selectedOffering;
        $degree = $offering['degree_level'] ?? null;
        $targetDegree = $degree === 'RPL' ? 'S1' : $degree;

        $programs = $service->getStudyPrograms(degreeLevel: $targetDegree);
        if ($programs->isEmpty()) {
            $programs = $service->getStudyPrograms();
        }

        return $programs
            ->map(static fn (StudyProgram $program): array => [
                'id' => $program->getKey(),
                'label' => sprintf('%s %s', $program->degree_level, $program->name),
            ])
            ->values()
            ->all();
    }

    /**
     * Validate all structured registration sections, transactionally provision User (ID Pendaftar + ddmmyyyy PIN),
     * Applicant (with personal, school, and program fields), and AdmissionForm Invoice, dispatch
     * ApplicantCredentialsMail, and redirect to /pmb/invoice/{registration_number}.
     */
    public function submit(): RedirectResponse|Redirector|null
    {
        if ($this->trackId === null || $this->waveId === null || $this->selectedOffering === null || (bool) $this->selectedOffering['is_closed']) {
            return redirect()->route('pmb.tracks');
        }

        $track = AdmissionTrack::query()->active()->find($this->trackId);

        if ($track === null) {
            return redirect()->route('pmb.tracks');
        }

        $dateOfBirthRules = ['required', 'date', 'before:today'];
        if ($track->min_birth_date !== null) {
            $dateOfBirthRules[] = 'after_or_equal:'.$track->min_birth_date->toDateString();
        }
        if ($track->max_birth_date !== null) {
            $dateOfBirthRules[] = 'before_or_equal:'.$track->max_birth_date->toDateString();
        }

        $maxGradYear = $track->max_graduation_year !== null
            ? (int) $track->max_graduation_year
            : ((int) now()->year + 1);

        $secondProgramRules = ['nullable', 'integer', 'exists:ref_study_programs,id'];
        if (! $track->can_choose_same_program) {
            $secondProgramRules[] = 'different:firstStudyProgramId';
        }

        $messages = [
            'graduationYear.max' => __('pmb.journey.dynamic_rules.max_graduation_year', ['year' => $maxGradYear]),
            'dateOfBirth.after_or_equal' => __('pmb.journey.dynamic_rules.min_birth_date', [
                'date' => $track->min_birth_date?->translatedFormat('d M Y') ?? '',
            ]),
            'dateOfBirth.before_or_equal' => __('pmb.journey.dynamic_rules.max_birth_date', [
                'date' => $track->max_birth_date?->translatedFormat('d M Y') ?? '',
            ]),
            'secondStudyProgramId.different' => __('pmb.journey.dynamic_rules.same_program_not_allowed'),
        ];

        $validated = $this->validate([
            'fullName' => ['required', 'string', 'min:3', 'max:150'],
            'gender' => ['required', Rule::in([Gender::Male->value, Gender::Female->value])],
            'phone' => ['required', 'string', 'min:9', 'max:30'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'dateOfBirth' => $dateOfBirthRules,
            'birthPlace' => ['required', 'string', 'min:2', 'max:100'],
            'nationality' => ['required', 'string', 'min:2', 'max:60'],
            'nationalIdNumber' => ['required', 'digits:16'],
            'schoolProvinceId' => ['required', 'integer', 'exists:ref_regions,id'],
            'schoolRegencyId' => [
                'required',
                'integer',
                Rule::exists('ref_regions', 'id')->where('parent_id', (int) $this->schoolProvinceId),
            ],
            'schoolType' => ['required', 'string', 'max:50'],
            'schoolNpsnName' => ['required', 'string', 'min:2', 'max:150'],
            'schoolMajor' => ['required', 'string', 'max:80'],
            'graduationYear' => ['required', 'integer', 'min:1980', 'max:'.$maxGradYear],
            'firstStudyProgramId' => ['required', 'integer', 'exists:ref_study_programs,id'],
            'secondStudyProgramId' => $secondProgramRules,
            'referralCode' => ['nullable', 'string', 'max:40'],
        ], $messages);

        $referralService = app(PmbReferralTrackingService::class);
        $refAdmissionReferrerId = null;
        $referralCodeUsed = null;

        if ($track->allows_referral && filled($validated['referralCode'] ?? null)) {
            $referrer = $referralService->resolveActiveReferrer((string) $validated['referralCode']);

            if ($referrer === null) {
                $this->addError('referralCode', __('pmb.register_form.errors.invalid_referral_code'));

                return null;
            }

            $refAdmissionReferrerId = $referrer->getKey();
            $referralCodeUsed = $referrer->referral_code;
        }

        $websiteReferralCode = $this->websiteReferralCode ?: $referralService->getWebsiteReferralCode();

        // Enforce max_unique_nik limit configured on the Registration Period.
        $maxUniqueNik = (int) ($track->max_unique_nik ?? 0);
        if ($maxUniqueNik > 0) {
            $existingNikCount = Applicant::query()
                ->where('admission_track_id', $track->getKey())
                ->where('national_id_number', trim((string) $validated['nationalIdNumber']))
                ->count();

            if ($existingNikCount >= $maxUniqueNik) {
                $this->addError('nationalIdNumber', __('pmb.journey.dynamic_rules.max_unique_nik', [
                    'max' => $maxUniqueNik,
                ]));

                return null;
            }
        }

        // Enforce can_choose_same_faculty rule when two study programs are selected.
        if (! $track->can_choose_same_faculty && filled($validated['secondStudyProgramId'] ?? null)) {
            $firstProgram = StudyProgram::query()->withoutUnitScope()->find((int) $validated['firstStudyProgramId']);
            $secondProgram = StudyProgram::query()->withoutUnitScope()->find((int) $validated['secondStudyProgramId']);

            if (
                $firstProgram !== null
                && $secondProgram !== null
                && $firstProgram->faculty_id !== null
                && $firstProgram->faculty_id === $secondProgram->faculty_id
            ) {
                $this->addError('secondStudyProgramId', __('pmb.journey.dynamic_rules.same_faculty_not_allowed'));

                return null;
            }
        }

        $result = app(PmbStorefrontService::class)->registerApplicantFromWizard([
            'wave_id' => $this->waveId,
            'track_id' => $this->trackId,
            'study_program_id' => (int) $validated['firstStudyProgramId'],
            'second_study_program_id' => filled($validated['secondStudyProgramId']) ? (int) $validated['secondStudyProgramId'] : null,
            'full_name' => (string) $validated['fullName'],
            'gender' => (string) $validated['gender'],
            'national_id_number' => (string) $validated['nationalIdNumber'],
            'email' => (string) $validated['email'],
            'phone' => (string) $validated['phone'],
            'date_of_birth' => (string) $validated['dateOfBirth'],
            'birth_place' => (string) $validated['birthPlace'],
            'nationality' => (string) $validated['nationality'],
            'school_province_id' => (string) $validated['schoolProvinceId'],
            'school_regency_id' => (string) $validated['schoolRegencyId'],
            'school_type' => (string) $validated['schoolType'],
            'school_npsn_name' => (string) $validated['schoolNpsnName'],
            'school_major' => (string) $validated['schoolMajor'],
            'graduation_year' => (int) $validated['graduationYear'],
            'ref_admission_referrer_id' => $refAdmissionReferrerId,
            'referral_code_used' => $referralCodeUsed,
            'website_referral_code' => $websiteReferralCode,
        ]);

        $referralService->clearTrackedReferrals();

        return redirect()->to(route('pmb.invoice', [
            'registrationNumber' => $result['applicant']->registration_number,
        ]));
    }

    public function render(): View
    {
        return view('livewire.pmb.registration-wizard')
            ->layout('layouts.pmb', [
                'title' => __('pmb.register_form.title'),
            ]);
    }
}
