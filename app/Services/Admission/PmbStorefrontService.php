<?php

namespace App\Services\Admission;

use App\Enums\FeeBlockingStage;
use App\Enums\UserRole;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Settings\CampusSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Provides view-model payloads, pricing/schedule calculations, and transactional wizard registration
 * for the public PMB storefront (Blade + Livewire 4).
 */
class PmbStorefrontService
{
    /**
     * Preferred display order for degree level tabs and grouped cards.
     *
     * @var list<string>
     */
    private const DEGREE_ORDER = ['D3', 'D4', 'S1', 'S2', 'S3', 'Profesi'];

    public function __construct(
        private readonly ApplicantWorkflowService $applicantWorkflowService,
        private readonly AdmissionPaymentService $admissionPaymentService,
    ) {}

    /**
     * Resolve campus branding, hero copy, brochure link, WhatsApp support URL, and navigation metadata.
     *
     * @return array<string, mixed>
     */
    public function getBrandingData(): array
    {
        $settings = app(CampusSettings::class);
        $whatsappDigits = preg_replace('/[^0-9]/', '', (string) ($settings->pmb_whatsapp_number ?? '')) ?: null;
        $whatsappUrl = $whatsappDigits !== null
            ? sprintf(
                'https://wa.me/%s?text=%s',
                $whatsappDigits,
                rawurlencode(__('pmb.nav.whatsapp_prefill')),
            )
            : null;

        $logoUrl = null;

        if (filled($settings->logo_path)) {
            $logoPath = (string) $settings->logo_path;
            $logoUrl = Str::startsWith($logoPath, ['http://', 'https://', '/'])
                ? $logoPath
                : Storage::url($logoPath);
        }

        $user = Auth::user();
        $isAuthenticated = $user instanceof User;
        $portalUrl = $isAuthenticated && $user->hasRole(UserRole::Applicant->value)
            ? url('/admission')
            : url('/gate');

        $institutionName = filled($settings->institution_name)
            ? $settings->institution_name
            : config('app.name', 'SIAKAD Core');

        $initials = collect(explode(' ', $institutionName))
            ->filter()
            ->take(2)
            ->map(static fn (string $word): string => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');

        return [
            'institution_name' => $institutionName,
            'institution_initials' => $initials ?: 'SC',
            'foundation_name' => $settings->foundation_name,
            'logo_url' => $logoUrl,
            'hero_headline' => filled($settings->pmb_hero_headline)
                ? $settings->pmb_hero_headline
                : 'Shape Your Future with Accredited Higher Education',
            'hero_subheadline' => filled($settings->pmb_hero_subheadline)
                ? $settings->pmb_hero_subheadline
                : 'Explore accredited study programs and transparent admission tracks online.',
            'brochure_url' => filled($settings->pmb_brochure_url) ? $settings->pmb_brochure_url : null,
            'whatsapp_number' => $whatsappDigits,
            'whatsapp_url' => $whatsappUrl,
            'email' => $settings->email,
            'phone' => $settings->phone,
            'address' => $settings->address,
            'current_locale' => app()->getLocale() === 'en' ? 'en' : 'id',
            'is_authenticated' => $isAuthenticated,
            'portal_url' => $portalUrl,
            'login_url' => url('/gate/login'),
            'current_year' => (int) now()->format('Y'),
        ];
    }

    /**
     * Return active degree levels ordered logically with localized labels.
     *
     * @return array<string, string>
     */
    public function getAvailableDegreeLevels(): array
    {
        $levels = StudyProgram::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->distinct()
            ->pluck('degree_level')
            ->filter()
            ->values()
            ->all();

        usort($levels, static function (string $a, string $b): int {
            $posA = array_search($a, self::DEGREE_ORDER, true);
            $posB = array_search($b, self::DEGREE_ORDER, true);

            return ($posA === false ? 99 : $posA) <=> ($posB === false ? 99 : $posB);
        });

        $result = [];

        foreach ($levels as $level) {
            $result[$level] = $this->getDegreeLabel($level);
        }

        return $result;
    }

    /**
     * Get academic periods that have active admission waves (or the currently active academic period).
     *
     * @return Collection<int, AcademicPeriod>
     */
    public function getAvailablePeriods(): Collection
    {
        $periodIdsWithWaves = AdmissionWave::query()
            ->active()
            ->distinct()
            ->pluck('academic_period_id');

        $query = AcademicPeriod::query()
            ->when(
                $periodIdsWithWaves->isNotEmpty(),
                static fn ($q) => $q->whereIn('id', $periodIdsWithWaves),
                static fn ($q) => $q->where('is_active', true),
            )
            ->orderByDesc('is_active')
            ->orderByDesc('code');

        return $query->get();
    }

    /**
     * Get all active admission tracks with their default scholarship.
     *
     * @return Collection<int, AdmissionTrack>
     */
    public function getActiveTracks(): Collection
    {
        return AdmissionTrack::query()
            ->active()
            ->with('defaultScholarship')
            ->orderBy('id')
            ->get();
    }

    /**
     * Build flat, normalized wave-and-track offerings filtered by period, track, and degree level.
     *
     * @return list<array<string, mixed>>
     */
    public function getTrackOfferings(
        ?int $academicPeriodId = null,
        ?int $trackId = null,
        ?string $degreeLevel = null,
        ?string $search = null,
    ): array {
        $waves = AdmissionWave::query()
            ->active()
            ->with('academicPeriod')
            ->when($academicPeriodId !== null, static fn ($q) => $q->where('academic_period_id', $academicPeriodId))
            ->orderBy('wave_number')
            ->orderBy('start_date')
            ->get();

        $tracks = AdmissionTrack::query()
            ->active()
            ->with('defaultScholarship')
            ->when($trackId !== null, static fn ($q) => $q->whereKey($trackId))
            ->orderBy('id')
            ->get();

        $brandingBrochure = app(CampusSettings::class)->pmb_brochure_url;
        $needle = filled($search) ? Str::lower(trim((string) $search)) : null;
        $offerings = [];

        foreach ($waves as $wave) {
            foreach ($tracks as $track) {
                if (
                    $wave->degree_level !== null
                    && $track->degree_level !== null
                    && $wave->degree_level !== $track->degree_level
                ) {
                    continue;
                }

                $effectiveDegree = $track->degree_level ?? $wave->degree_level ?? 'S1';

                if ($degreeLevel !== null && $degreeLevel !== 'all' && $effectiveDegree !== $degreeLevel) {
                    continue;
                }

                $summary = $track->short_summary
                    ?? $track->description
                    ?? $wave->short_summary
                    ?? '';

                if ($needle !== null) {
                    $haystack = Str::lower(implode(' ', [
                        $wave->name,
                        $track->name,
                        $summary,
                        $wave->academicPeriod?->name ?? '',
                        $effectiveDegree,
                    ]));

                    if (! str_contains($haystack, $needle)) {
                        continue;
                    }
                }

                $effectiveFee = $track->resolveEffectiveFormFee($wave);
                $brochureUrl = $track->brochure_url ?: ($wave->brochure_url ?: $brandingBrochure);

                $offerings[] = [
                    'key' => sprintf('%d:%d', $wave->getKey(), $track->getKey()),
                    'wave_id' => $wave->getKey(),
                    'wave_code' => $wave->code,
                    'wave_name' => $wave->name,
                    'track_id' => $track->getKey(),
                    'track_code' => $track->code,
                    'track_name' => $track->name,
                    'track_type' => $track->type->value,
                    'track_type_label' => $track->type->getLabel(),
                    'academic_period_id' => $wave->academic_period_id,
                    'academic_period_name' => $wave->academicPeriod?->name ?? '-',
                    'degree_level' => $effectiveDegree,
                    'degree_label' => $this->getDegreeLabel($effectiveDegree),
                    'summary' => $summary,
                    'effective_fee' => $effectiveFee,
                    'effective_fee_label' => $this->formatCurrency($effectiveFee),
                    'is_free' => $effectiveFee <= 0.0,
                    'has_scholarship' => $track->defaultScholarship !== null && $track->defaultScholarship->is_active,
                    'scholarship_name' => $track->defaultScholarship?->name,
                    'start_date' => $wave->start_date,
                    'end_date' => $wave->end_date,
                    'schedule_label' => $this->formatDateRange($wave->start_date, $wave->end_date),
                    'brochure_url' => $brochureUrl,
                    'register_url' => route('pmb.register', [
                        'wave' => $wave->getKey(),
                        'track' => $track->getKey(),
                        'period' => $wave->academic_period_id,
                    ]),
                ];
            }
        }

        return $offerings;
    }

    /**
     * Group active registration tracks by degree level for the PMB Home storefront section.
     *
     * @return list<array<string, mixed>>
     */
    public function getGroupedDegreeTrackCards(?int $academicPeriodId = null, ?int $trackId = null): array
    {
        $offerings = $this->getTrackOfferings($academicPeriodId, $trackId);

        if ($offerings === []) {
            return [];
        }

        $grouped = [];

        foreach ($offerings as $offering) {
            $degree = $offering['degree_level'];
            $grouped[$degree][] = $offering;
        }

        uksort($grouped, static function (string $a, string $b): int {
            $posA = array_search($a, self::DEGREE_ORDER, true);
            $posB = array_search($b, self::DEGREE_ORDER, true);

            return ($posA === false ? 99 : $posA) <=> ($posB === false ? 99 : $posB);
        });

        $cards = [];

        foreach ($grouped as $degree => $items) {
            $fees = array_map(static fn (array $item): float => (float) $item['effective_fee'], $items);
            $minFee = min($fees);
            $maxFee = max($fees);

            /** @var list<Carbon> $starts */
            $starts = array_values(array_filter(array_map(static fn (array $item): ?Carbon => $item['start_date'], $items)));
            /** @var list<Carbon> $ends */
            $ends = array_values(array_filter(array_map(static fn (array $item): ?Carbon => $item['end_date'], $items)));

            $minStart = $starts !== [] ? collect($starts)->sort()->first() : null;
            $maxEnd = $ends !== [] ? collect($ends)->sortDesc()->first() : null;

            $count = count($items);
            $firstSummary = collect($items)
                ->pluck('summary')
                ->first(static fn (mixed $text): bool => filled($text));

            $brochureUrl = collect($items)
                ->pluck('brochure_url')
                ->first(static fn (mixed $url): bool => filled($url));

            $cards[] = [
                'degree_level' => $degree,
                'degree_label' => $this->getDegreeLabel($degree),
                'summary' => (string) ($firstSummary ?? ''),
                'track_count' => $count,
                'fee_range_label' => $this->formatFeeRange($minFee, $maxFee),
                'date_range_label' => $this->formatDateRange($minStart, $maxEnd),
                'cta_label' => $count === 1
                    ? __('pmb.home.view_track_singular_cta', ['count' => $count])
                    : __('pmb.home.view_tracks_cta', ['count' => $count]),
                'tracks_url' => route('pmb.tracks', array_filter([
                    'degree' => $degree,
                    'period' => $academicPeriodId,
                    'track' => $trackId,
                ])),
                'brochure_url' => $brochureUrl,
                'track_names' => array_values(array_unique(array_column($items, 'track_name'))),
            ];
        }

        return $cards;
    }

    /**
     * Query active study programs for the PMB Home preview and Study Program Catalog.
     *
     * @return Collection<int, StudyProgram>
     */
    public function getStudyPrograms(
        ?string $degreeLevel = null,
        ?string $search = null,
        ?int $limit = null,
        bool $featuredOnly = false,
    ): Collection {
        $query = StudyProgram::query()
            ->withoutUnitScope()
            ->with('faculty')
            ->where('is_active', true);

        if ($degreeLevel !== null && $degreeLevel !== 'all') {
            $query->where('degree_level', $degreeLevel);
        }

        if ($featuredOnly) {
            $query->where('is_featured', true);
        }

        if (filled($search)) {
            $term = '%'.trim((string) $search).'%';
            $query->where(static function ($subQuery) use ($term): void {
                $subQuery
                    ->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term)
                    ->orWhere('short_career_summary', 'like', $term)
                    ->orWhere('career_prospects', 'like', $term)
                    ->orWhereHas('faculty', static fn ($facultyQuery) => $facultyQuery->where('name', 'like', $term));
            });
        }

        $query->orderByDesc('is_featured')
            ->orderBy('degree_level')
            ->orderBy('name');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * Compute complete structured payload for the Study Program Detail page (/pmb/programs/{slug}).
     *
     * @return array<string, mixed>
     */
    public function getProgramDetailData(StudyProgram $program): array
    {
        $program->loadMissing('faculty');
        $offerings = $this->getTrackOfferings(degreeLevel: $program->degree_level);
        $fees = array_map(static fn (array $item): float => (float) $item['effective_fee'], $offerings);
        $startingFee = $fees !== [] ? min($fees) : 0.0;
        $maxFee = $fees !== [] ? max($fees) : $startingFee;
        $branding = $this->getBrandingData();

        return [
            'program' => $program,
            'degree_label' => $this->getDegreeLabel($program->degree_level),
            'stat_cards' => [
                [
                    'label' => __('pmb.programs.detail.stat_degree_title'),
                    'value' => $program->degree_title ?: $program->degree_level,
                    'icon' => 'academic',
                ],
                [
                    'label' => __('pmb.programs.detail.stat_duration'),
                    'value' => $program->study_duration ?: '-',
                    'icon' => 'clock',
                ],
                [
                    'label' => __('pmb.programs.detail.stat_credits'),
                    'value' => sprintf('%d %s', (int) $program->total_credits, __('pmb.home.credits_suffix')),
                    'icon' => 'book',
                ],
            ],
            'tabs' => [
                'about' => $program->description ?: __('pmb.programs.detail.no_info'),
                'curriculum' => $program->curriculum_overview ?: __('pmb.programs.detail.no_info'),
                'career' => $program->career_prospects ?: ($program->short_career_summary ?: __('pmb.programs.detail.no_info')),
                'requirements' => $program->admission_requirements ?: __('pmb.programs.detail.no_info'),
                'tuition' => $program->tuition_overview ?: __('pmb.programs.detail.no_info'),
            ],
            'starting_fee_label' => $this->formatCurrency($startingFee),
            'fee_range_label' => $this->formatFeeRange($startingFee, $maxFee),
            'offerings' => $offerings,
            'benefits' => __('pmb.programs.detail.cta_benefits'),
            'register_url' => route('pmb.register', ['program' => $program->slug]),
            'brochure_url' => $branding['brochure_url'],
        ];
    }

    /**
     * Transactionally create the applicant User, draft AdmissionApplicant, and AdmissionForm invoice
     * (automatically marked Waived when the selected track is free or fee-waived).
     *
     * @param  array{
     *     wave_id: int,
     *     track_id: int,
     *     study_program_id: int,
     *     full_name: string,
     *     national_id_number: string,
     *     email: string,
     *     phone: string,
     *     password: string,
     * }  $data
     * @return array{user: User, applicant: Applicant, invoice: Invoice}
     */
    public function registerApplicantFromWizard(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            /** @var AdmissionWave $wave */
            $wave = AdmissionWave::query()->active()->findOrFail($data['wave_id']);
            /** @var AdmissionTrack $track */
            $track = AdmissionTrack::query()->active()->with('defaultScholarship')->findOrFail($data['track_id']);
            /** @var StudyProgram $program */
            $program = StudyProgram::query()->withoutUnitScope()->where('is_active', true)->findOrFail($data['study_program_id']);

            $email = Str::lower(trim($data['email']));
            $username = $this->generateUniqueUsername($email);

            /** @var User $user */
            $user = User::query()->create([
                'name' => trim($data['full_name']),
                'username' => $username,
                'email' => $email,
                'password' => Hash::make($data['password']),
                'locale' => app()->getLocale() === 'en' ? 'en' : 'id',
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $user->assignRole(UserRole::Applicant->value);

            $applicant = $this->applicantWorkflowService->createApplicantDraft(
                user: $user,
                wave: $wave,
                track: $track,
                attributes: [
                    'full_name' => trim($data['full_name']),
                    'national_id_number' => trim($data['national_id_number']),
                    'email' => $email,
                    'phone' => trim($data['phone']),
                    'first_choice_program_id' => $program->getKey(),
                ],
            );

            // Guarantee an AdmissionForm invoice exists even if the wave fee is zero (auto-waived).
            $invoice = $this->admissionPaymentService->createAdmissionInvoice(
                $applicant,
                FeeBlockingStage::AdmissionForm,
            );

            return [
                'user' => $user,
                'applicant' => $applicant->refresh(),
                'invoice' => $invoice->refresh(),
            ];
        });
    }

    /**
     * Format a monetary amount in Indonesian Rupiah or localized Free label.
     */
    public function formatCurrency(float $amount): string
    {
        if ($amount <= 0.0) {
            return __('pmb.home.free_fee');
        }

        return 'Rp'.number_format($amount, 0, ',', '.');
    }

    /**
     * Format a minimum-to-maximum fee range cleanly.
     */
    public function formatFeeRange(float $min, float $max): string
    {
        if (abs($min - $max) < 0.01) {
            return $this->formatCurrency($min);
        }

        return sprintf('%s – %s', $this->formatCurrency($min), $this->formatCurrency($max));
    }

    /**
     * Format a start-to-end date range cleanly.
     */
    public function formatDateRange(?Carbon $start, ?Carbon $end): string
    {
        if ($start === null && $end === null) {
            return '-';
        }

        if ($start !== null && $end !== null) {
            return sprintf('%s – %s', $start->translatedFormat('d M Y'), $end->translatedFormat('d M Y'));
        }

        return ($start ?? $end)?->translatedFormat('d M Y') ?? '-';
    }

    /**
     * Resolve localized label for a degree level code.
     */
    public function getDegreeLabel(string $degreeLevel): string
    {
        $key = 'pmb.degrees.'.$degreeLevel;
        $translated = __($key);

        return $translated === $key ? $degreeLevel : $translated;
    }

    /**
     * Generate a unique lowercase username derived from the applicant's email address.
     */
    private function generateUniqueUsername(string $email): string
    {
        $base = Str::lower(Str::before($email, '@'));
        $sanitized = preg_replace('/[^a-z0-9._-]/', '', $base) ?: 'applicant';
        $sanitized = Str::substr($sanitized, 0, 40);
        $candidate = $sanitized;
        $counter = 1;

        while (User::query()->where('username', $candidate)->exists()) {
            $candidate = sprintf('%s%d', $sanitized, $counter);
            $counter++;
        }

        return $candidate;
    }
}
