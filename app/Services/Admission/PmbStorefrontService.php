<?php

namespace App\Services\Admission;

use App\Enums\AdmissionDocumentStage;
use App\Enums\AdmissionTrackType;
use App\Enums\FeeBlockingStage;
use App\Enums\UserRole;
use App\Mail\ApplicantCredentialsMail;
use App\Models\Admission\AdmissionAnnouncement;
use App\Models\Admission\AdmissionFaq;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Admission\DocumentType;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Settings\CampusSettings;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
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
    private const DEGREE_ORDER = ['D3', 'D4', 'S1', 'RPL', 'S2', 'S3', 'Profesi'];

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
            ? url('/spmbfront')
            : url('/gate');

        $institutionName = filled($settings->institution_name)
            ? $settings->institution_name
            : config('app.name', 'SIAKAD Core');

        $initials = collect(explode(' ', $institutionName))
            ->filter()
            ->take(2)
            ->map(static fn (string $word): string => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');

        $pmbPanel = Filament::getPanel('spmbfront');
        $filamentThemeHtml = (string) $pmbPanel->getTheme()->getHtml();
        $filamentFontHtml = (string) $pmbPanel->getFontHtml();
        $filamentFontFamily = 'Inter';
        $defaultThemeMode = $pmbPanel->getDefaultThemeMode()->value;
        $filamentColorVariablesCss = $this->buildPanelColorVariablesCss($pmbPanel->getColors());

        $heroImageUrl = null;
        if (property_exists($settings, 'pmb_hero_image_path') && filled($settings->pmb_hero_image_path)) {
            $heroImagePath = (string) $settings->pmb_hero_image_path;
            $heroImageUrl = Str::startsWith($heroImagePath, ['http://', 'https://', '/'])
                ? $heroImagePath
                : Storage::url($heroImagePath);
        }

        $isHomeActive = request()->routeIs('pmb.home');
        $isProgramsActive = request()->routeIs('pmb.programs*');
        $isTracksActive = request()->routeIs('pmb.tracks*');
        $isPromoActive = request()->routeIs('pmb.promo');
        $isNewsActive = request()->routeIs('pmb.news*');
        $isFaqActive = request()->routeIs('pmb.faq');

        return [
            'institution_name' => $institutionName,
            'institution_initials' => $initials ?: 'SC',
            'foundation_name' => $settings->foundation_name,
            'logo_url' => $logoUrl,
            'hero_image_url' => $heroImageUrl,
            'hero_headline' => filled($settings->pmb_hero_headline)
                ? $settings->pmb_hero_headline
                : 'YOUR NEXT LEVEL STARTS HERE!',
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
            'applicant_login_url' => url('/spmbfront/login'),
            'current_year' => (int) now()->format('Y'),
            'filament_theme_html' => $filamentThemeHtml,
            'filament_font_html' => $filamentFontHtml,
            'filament_font_family' => $filamentFontFamily,
            'filament_color_variables_css' => $filamentColorVariablesCss,
            'default_theme_mode' => $defaultThemeMode,
            'nav_active' => [
                'home' => $isHomeActive,
                'programs' => $isProgramsActive,
                'tracks' => $isTracksActive,
                'promo' => $isPromoActive,
                'more' => $isNewsActive || $isFaqActive,
                'news' => $isNewsActive,
                'faq' => $isFaqActive,
            ],
        ];
    }

    /**
     * Return active degree levels ordered logically with localized labels.
     *
     * @return array<string, string>
     */
    public function getAvailableDegreeLevels(bool $includeTrackDegrees = false): array
    {
        $levels = StudyProgram::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->distinct()
            ->pluck('degree_level')
            ->filter()
            ->values()
            ->all();

        if ($includeTrackDegrees) {
            $trackLevels = AdmissionTrack::query()
                ->active()
                ->whereNotNull('degree_level')
                ->distinct()
                ->pluck('degree_level')
                ->all();
            $waveLevels = AdmissionWave::query()
                ->active()
                ->whereNotNull('degree_level')
                ->distinct()
                ->pluck('degree_level')
                ->all();
            $levels = array_values(array_unique(array_merge($levels, $trackLevels, $waveLevels)));
        }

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
     * Build flat, normalized wave-and-track offerings filtered by period, track, degree level,
     * study program, schedule status, promo criteria, and search query.
     *
     * @return list<array<string, mixed>>
     */
    public function getTrackOfferings(
        ?int $academicPeriodId = null,
        ?int $trackId = null,
        ?string $degreeLevel = null,
        ?string $search = null,
        ?int $studyProgramId = null,
        ?string $status = null,
        bool $promoOnly = false,
        string $promoCategory = 'all',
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

        $programDegree = null;
        if ($studyProgramId !== null) {
            $programDegree = StudyProgram::query()
                ->withoutUnitScope()
                ->whereKey($studyProgramId)
                ->value('degree_level');
        }

        $brandingBrochure = app(CampusSettings::class)->pmb_brochure_url;
        $needle = filled($search) ? Str::lower(trim((string) $search)) : null;
        $normalizedStatus = filled($status) && $status !== 'all' ? Str::lower((string) $status) : null;
        $offerings = [];

        foreach ($waves as $wave) {
            $scheduleStatus = $wave->resolveScheduleStatus();

            if ($normalizedStatus !== null && $scheduleStatus !== $normalizedStatus) {
                continue;
            }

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

                if ($programDegree !== null) {
                    $matchesProgram = $effectiveDegree === $programDegree
                        || ($programDegree === 'S1' && $effectiveDegree === 'RPL');

                    if (! $matchesProgram) {
                        continue;
                    }
                }

                $isKipk = $track->isKipkTrack();
                $hasScholarship = $track->defaultScholarship !== null && $track->defaultScholarship->is_active;
                $isPromo = $track->isPromotionalTrack();

                if ($promoOnly && ! $isPromo) {
                    continue;
                }

                if ($promoCategory === 'kipk' && ! $isKipk) {
                    continue;
                }

                if ($promoCategory === 'scholarship' && ! ($hasScholarship || $track->type === AdmissionTrackType::Scholarship)) {
                    continue;
                }

                if ($promoCategory === 'promo' && ! $track->is_promo) {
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
                        (string) ($track->learning_system ?? ''),
                        (string) ($track->promo_label ?? ''),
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
                    'learning_system' => $track->learning_system ?: __('pmb.tracks.default_learning_system'),
                    'summary' => $summary,
                    'benefits_list' => $this->parseMultilineList($track->benefits),
                    'requirements_list' => $this->parseMultilineList($track->requirements),
                    'selection_schedule' => $track->selection_schedule ?: $wave->selection_schedule,
                    'effective_fee' => $effectiveFee,
                    'effective_fee_label' => $this->formatCurrency($effectiveFee),
                    'is_free' => $effectiveFee <= 0.0,
                    'is_promo' => $track->is_promo,
                    'is_kipk' => $isKipk,
                    'allows_referral' => (bool) $track->allows_referral,
                    'promo_label' => $track->promo_label,
                    'has_scholarship' => $hasScholarship,
                    'scholarship_name' => $track->defaultScholarship?->name,
                    'status' => $scheduleStatus,
                    'is_closed' => $scheduleStatus === 'closed',
                    'status_label' => __('pmb.tracks.status.'.$scheduleStatus),
                    'status_color' => match ($scheduleStatus) {
                        'open' => 'success',
                        'upcoming' => 'warning',
                        default => 'gray',
                    },
                    'start_date' => $wave->start_date,
                    'end_date' => $wave->end_date,
                    'start_lecture_date' => $wave->start_lecture_date,
                    'start_lecture_label' => $wave->start_lecture_date !== null
                        ? $wave->start_lecture_date->translatedFormat('d M Y')
                        : '-',
                    'schedule_label' => $this->formatDateRange($wave->start_date, $wave->end_date),
                    'brochure_url' => $brochureUrl,
                    'detail_url' => route('pmb.tracks.show', [
                        'track' => $track->getKey(),
                        'wave' => $wave->getKey(),
                    ]),
                    'interest_url' => route('pmb.tracks.interest', [
                        'track' => $track->getKey(),
                        'wave' => $wave->getKey(),
                    ]),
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
     * Group filtered track offerings into collapsible degree-level sections for /pmb/tracks.
     *
     * @param  list<array<string, mixed>>  $offerings
     * @return list<array{degree_level: string, degree_label: string, count: int, offerings: list<array<string, mixed>>}>
     */
    public function groupOfferingsByDegree(array $offerings): array
    {
        if ($offerings === []) {
            return [];
        }

        $grouped = [];

        foreach ($offerings as $offering) {
            $degree = (string) $offering['degree_level'];
            $grouped[$degree][] = $offering;
        }

        uksort($grouped, static function (string $a, string $b): int {
            $posA = array_search($a, self::DEGREE_ORDER, true);
            $posB = array_search($b, self::DEGREE_ORDER, true);

            return ($posA === false ? 99 : $posA) <=> ($posB === false ? 99 : $posB);
        });

        $sections = [];

        foreach ($grouped as $degree => $items) {
            $sections[] = [
                'degree_level' => $degree,
                'degree_label' => $this->getDegreeLabel($degree),
                'count' => count($items),
                'offerings' => $items,
            ];
        }

        return $sections;
    }

    /**
     * Build complete structured detail payload for a single Admission Track (/pmb/tracks/{track}).
     *
     * @return array<string, mixed>
     */
    public function getTrackDetailData(AdmissionTrack $track, ?int $waveId = null): array
    {
        $track->loadMissing('defaultScholarship');

        $offerings = $this->getTrackOfferings(trackId: $track->getKey());
        $selectedOffering = $waveId !== null
            ? collect($offerings)->firstWhere('wave_id', $waveId)
            : null;
        $selectedOffering ??= $offerings[0] ?? null;

        $effectiveDegree = $track->degree_level ?? ($selectedOffering['degree_level'] ?? 'S1');
        $eligibleProgramDegree = $effectiveDegree === 'RPL' ? 'S1' : $effectiveDegree;
        $eligiblePrograms = $this->getStudyPrograms(degreeLevel: $eligibleProgramDegree)
            ->map(static fn (StudyProgram $program): array => [
                'id' => $program->getKey(),
                'slug' => $program->slug,
                'name' => $program->name,
                'label' => sprintf('%s %s', $program->degree_level, $program->name),
                'faculty_name' => $program->faculty?->name ?? '-',
                'degree_level' => $program->degree_level,
                'accreditation' => $program->accreditation,
                'detail_url' => route('pmb.programs.show', ['slug' => $program->slug]),
                'register_url' => route('pmb.register', array_filter([
                    'track' => $track->getKey(),
                    'program' => $program->getKey(),
                    'wave' => $selectedOffering['wave_id'] ?? null,
                ])),
            ])
            ->values()
            ->all();

        $benefits = $this->parseMultilineList($track->benefits);
        if ($benefits === []) {
            $benefits = (array) __('pmb.programs.detail.cta_benefits');
        }

        $requirements = $this->parseMultilineList($track->requirements);
        if ($requirements === []) {
            $requirements = (array) __('pmb.track_detail.default_requirements');
        }

        $timeline = $this->parseMultilineList($track->selection_schedule ?: ($selectedOffering['selection_schedule'] ?? null));
        if ($timeline === []) {
            $timeline = (array) __('pmb.track_detail.default_timeline');
        }

        $adminDocuments = DocumentType::query()
            ->forStage(AdmissionDocumentStage::Registration)
            ->orderByDesc('is_required')
            ->orderBy('name')
            ->get()
            ->map(static fn (DocumentType $doc): array => [
                'name' => $doc->name,
                'is_required' => (bool) $doc->is_required,
            ])
            ->values()
            ->all();

        if ($adminDocuments === []) {
            $adminDocuments = array_map(
                static fn (string $label): array => ['name' => $label, 'is_required' => true],
                (array) __('pmb.track_detail.default_admin_documents'),
            );
        }

        $programSummaryLabel = count($eligiblePrograms) > 0
            ? __('pmb.track_detail.all_eligible_programs', ['degree' => $this->getDegreeLabel($eligibleProgramDegree)])
            : '-';

        $selectionScheduleRows = [];
        foreach ($timeline as $index => $stageLabel) {
            $selectionScheduleRows[] = [
                'number' => $index + 1,
                'date_label' => $selectedOffering['schedule_label'] ?? '-',
                'stage' => $stageLabel,
                'program_scope' => $programSummaryLabel,
            ];
        }

        $isClosed = $selectedOffering !== null
            ? (bool) $selectedOffering['is_closed']
            : true;

        return [
            'track' => $track,
            'degree_level' => $effectiveDegree,
            'degree_label' => $this->getDegreeLabel($effectiveDegree),
            'learning_system' => $track->learning_system ?: __('pmb.tracks.default_learning_system'),
            'is_closed' => $isClosed,
            'status_label' => $selectedOffering['status_label'] ?? __('pmb.tracks.status.closed'),
            'status_color' => $selectedOffering['status_color'] ?? 'gray',
            'is_kipk' => $track->isKipkTrack(),
            'is_promo' => $track->is_promo,
            'promo_label' => $track->promo_label,
            'has_scholarship' => $track->defaultScholarship !== null && $track->defaultScholarship->is_active,
            'scholarship_name' => $track->defaultScholarship?->name,
            'short_summary' => (string) ($track->short_summary ?: ($selectedOffering['summary'] ?? '')),
            'description' => $track->description ?: ($track->short_summary ?: __('pmb.programs.detail.no_info')),
            'track_detail_info' => filled($track->track_detail_info) ? $track->track_detail_info : null,
            'benefits' => $benefits,
            'requirements' => $requirements,
            'admin_documents' => $adminDocuments,
            'timeline' => $timeline,
            'selection_schedule_rows' => $selectionScheduleRows,
            'selected_offering' => $selectedOffering,
            'offerings' => $offerings,
            'eligible_programs' => $eligiblePrograms,
            'brochure_url' => $track->brochure_url ?: ($selectedOffering['brochure_url'] ?? $this->getBrandingData()['brochure_url']),
            'interest_url' => route('pmb.tracks.interest', array_filter([
                'track' => $track->getKey(),
                'wave' => $selectedOffering['wave_id'] ?? null,
            ])),
            'register_url' => $selectedOffering['register_url'] ?? route('pmb.register', ['track' => $track->getKey()]),
        ];
    }

    /**
     * Build quick category cards and filtered promotional / scholarship / KIP-K track showcase for /pmb/promo.
     *
     * @return array<string, mixed>
     */
    public function getPromoShowcaseData(string $category = 'all'): array
    {
        $branding = $this->getBrandingData();

        return [
            'quick_categories' => [
                [
                    'title' => __('pmb.promo.cards.programs_title'),
                    'description' => __('pmb.promo.cards.programs_desc'),
                    'url' => route('pmb.programs'),
                    'cta' => __('pmb.promo.cards.programs_cta'),
                    'icon' => 'heroicon-o-academic-cap',
                    'external' => false,
                ],
                [
                    'title' => __('pmb.promo.cards.tracks_title'),
                    'description' => __('pmb.promo.cards.tracks_desc'),
                    'url' => route('pmb.tracks'),
                    'cta' => __('pmb.promo.cards.tracks_cta'),
                    'icon' => 'heroicon-o-sparkles',
                    'external' => false,
                ],
                [
                    'title' => __('pmb.promo.cards.brochure_title'),
                    'description' => __('pmb.promo.cards.brochure_desc'),
                    'url' => $branding['brochure_url'] ?: route('pmb.programs'),
                    'cta' => __('pmb.promo.cards.brochure_cta'),
                    'icon' => 'heroicon-o-document-arrow-down',
                    'external' => filled($branding['brochure_url']),
                ],
            ],
            'offerings' => $this->getTrackOfferings(
                promoOnly: true,
                promoCategory: $category,
            ),
        ];
    }

    /**
     * Return published, searchable FAQ items from admission_faqs ordered by sort_order (SQLite & MySQL compatible).
     *
     * @return list<array{id: string, category: string, category_label: string, question: string, answer: string}>
     */
    public function getFaqItems(?string $search = null, string $category = 'all', ?int $limit = null): array
    {
        $query = AdmissionFaq::query()->publishedOrdered();

        if (filled($category) && Str::lower($category) !== 'all') {
            $normalizedCategory = Str::lower(trim($category));
            $query->whereRaw('LOWER(category) = ?', [$normalizedCategory]);
        }

        if (filled($search)) {
            $term = '%'.trim((string) $search).'%';
            $query->where(static function ($subQuery) use ($term): void {
                $subQuery
                    ->where('question', 'like', $term)
                    ->orWhere('answer', 'like', $term);
            });
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query
            ->get()
            ->map(static function (AdmissionFaq $faq): array {
                $categoryKey = Str::lower((string) ($faq->category ?: 'general'));
                $translationKey = 'pmb.faq.categories.'.$categoryKey;
                $translatedLabel = __($translationKey);

                return [
                    'id' => (string) $faq->getKey(),
                    'category' => $categoryKey,
                    'category_label' => $translatedLabel === $translationKey ? (string) $faq->category : $translatedLabel,
                    'question' => (string) $faq->question,
                    'answer' => (string) $faq->answer,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Format a single AdmissionAnnouncement model into a consistent storefront view-model array.
     *
     * @return array{id: string, slug: string, category: string, category_label: string, badge_color: string, date_label: string, title: string, excerpt: ?string, summary: string, content: string, action_label: string, action_url: string}
     */
    public function formatAnnouncement(AdmissionAnnouncement $announcement): array
    {
        $categoryKey = Str::lower((string) ($announcement->category ?: 'information'));
        $translationKey = 'pmb.news.categories.'.$categoryKey;
        $translatedLabel = __($translationKey);

        $badgeColor = match ($categoryKey) {
            'scholarship' => 'success',
            'schedule' => 'primary',
            'announcement' => 'warning',
            default => 'info',
        };

        $date = $announcement->published_at ?? $announcement->created_at;
        $summary = filled($announcement->excerpt)
            ? (string) $announcement->excerpt
            : Str::limit(trim(strip_tags((string) $announcement->content)), 180);

        return [
            'id' => (string) $announcement->getKey(),
            'slug' => (string) $announcement->slug,
            'category' => $categoryKey,
            'category_label' => $translatedLabel === $translationKey ? (string) $announcement->category : $translatedLabel,
            'badge_color' => $badgeColor,
            'date_label' => $date !== null ? $date->translatedFormat('d M Y') : '-',
            'title' => (string) $announcement->title,
            'excerpt' => $announcement->excerpt,
            'thumbnail_url' => $announcement->thumbnail_url,
            'summary' => $summary,
            'content' => (string) $announcement->content,
            'action_label' => __('pmb.home.news_read_more'),
            'action_url' => route('pmb.news.show', ['slug' => $announcement->slug]),
        ];
    }

    /**
     * Return published Information & News announcements from admission_announcements (SQLite & MySQL compatible).
     *
     * @return list<array{id: string, slug: string, category: string, category_label: string, badge_color: string, date_label: string, title: string, excerpt: ?string, summary: string, content: string, action_label: string, action_url: string}>
     */
    public function getNewsAnnouncements(string $category = 'all', ?int $limit = null): array
    {
        $query = AdmissionAnnouncement::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if (filled($category) && Str::lower($category) !== 'all') {
            $normalizedCategory = Str::lower(trim($category));
            $query->whereRaw('LOWER(category) = ?', [$normalizedCategory]);
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query
            ->get()
            ->map(fn (AdmissionAnnouncement $announcement): array => $this->formatAnnouncement($announcement))
            ->values()
            ->all();
    }

    /**
     * Convert a newline-delimited multiline text block into a clean list of display strings.
     *
     * @return list<string>
     */
    private function parseMultilineList(?string $text): array
    {
        if (blank($text)) {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', (string) $text) ?: [];

        return collect($lines)
            ->map(static fn (string $line): string => ltrim(trim($line), "-•* \t"))
            ->filter(static fn (string $line): bool => $line !== '')
            ->values()
            ->all();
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
     * Search active admission tracks for the command-palette search modal (SQLite & MySQL compatible).
     *
     * @return Collection<int, AdmissionTrack>
     */
    public function searchAdmissionTracks(?string $search = null, int $limit = 6): Collection
    {
        $query = AdmissionTrack::query()
            ->active()
            ->with('defaultScholarship');

        if (filled($search)) {
            $term = '%'.trim((string) $search).'%';
            $query->where(static function ($subQuery) use ($term): void {
                $subQuery
                    ->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term)
                    ->orWhere('short_summary', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('promo_label', 'like', $term)
                    ->orWhere('degree_level', 'like', $term);
            });
        }

        return $query
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Compute dynamic category counts for the command-palette empty-query shortcuts.
     *
     * @return array{programs_count: int, tracks_count: int, track_groups_count: int}
     */
    public function getSearchCategoryCounts(): array
    {
        $programsCount = StudyProgram::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->count();

        $activeTracks = AdmissionTrack::query()
            ->active()
            ->get(['id', 'degree_level']);

        $trackGroupsCount = $activeTracks
            ->map(static fn (AdmissionTrack $track): string => $track->degree_level ?: 'S1')
            ->unique()
            ->count();

        return [
            'programs_count' => $programsCount,
            'tracks_count' => $activeTracks->count(),
            'track_groups_count' => max(1, $trackGroupsCount),
        ];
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

        $openOffering = collect($offerings)->first(static fn (array $item): bool => ! $item['is_closed']);
        $registerUrl = $openOffering !== null
            ? route('pmb.register', [
                'program' => $program->slug,
                'track' => $openOffering['track_id'],
                'wave' => $openOffering['wave_id'],
            ])
            : route('pmb.tracks', ['program' => $program->getKey()]);

        return [
            'program' => $program,
            'degree_label' => $this->getDegreeLabel($program->degree_level),
            'stat_cards' => [
                [
                    'label' => __('pmb.programs.detail.stat_degree_title'),
                    'value' => $program->degree_short_title ?: ($program->degree_title ?: $program->degree_level),
                    'icon' => 'heroicon-o-academic-cap',
                ],
                [
                    'label' => __('pmb.programs.detail.stat_duration'),
                    'value' => $program->study_duration ?: '-',
                    'icon' => 'heroicon-o-clock',
                ],
                [
                    'label' => __('pmb.programs.detail.stat_credits'),
                    'value' => sprintf('%d %s', (int) $program->total_credits, __('pmb.home.credits_suffix')),
                    'icon' => 'heroicon-o-book-open',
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
            'register_url' => $registerUrl,
            'brochure_url' => $branding['brochure_url'],
        ];
    }

    /**
     * Transactionally create the applicant User (username = ID Pendaftar, password = ddmmyyyy PIN),
     * draft AdmissionApplicant, AdmissionForm invoice (auto-waived if free/KIP-K), and dispatch
     * the bilingual ApplicantCredentialsMail to the applicant's email address.
     *
     * @param  array{
     *     wave_id: int,
     *     track_id: int,
     *     study_program_id: int,
     *     second_study_program_id?: int|null,
     *     full_name: string,
     *     gender?: string|null,
     *     national_id_number: string,
     *     email: string,
     *     phone: string,
     *     date_of_birth: string,
     *     birth_place?: string|null,
     *     nationality?: string|null,
     *     school_province_id?: string|null,
     *     school_regency_id?: string|null,
     *     school_type?: string|null,
     *     school_npsn_name?: string|null,
     *     school_major?: string|null,
     *     graduation_year?: int|null,
     *     ref_admission_referrer_id?: int|null,
     *     referral_code_used?: string|null,
     *     website_referral_code?: string|null,
     * }  $data
     * @return array{user: User, applicant: Applicant, invoice: Invoice, pin: string}
     */
    public function registerApplicantFromWizard(array $data): array
    {
        $result = DB::transaction(function () use ($data): array {
            /** @var AdmissionWave $wave */
            $wave = AdmissionWave::query()->active()->findOrFail($data['wave_id']);
            /** @var AdmissionTrack $track */
            $track = AdmissionTrack::query()->active()->with('defaultScholarship')->findOrFail($data['track_id']);
            /** @var StudyProgram $program */
            $program = StudyProgram::query()->withoutUnitScope()->where('is_active', true)->findOrFail($data['study_program_id']);

            $secondProgramId = filled($data['second_study_program_id'] ?? null)
                ? (int) $data['second_study_program_id']
                : null;

            $email = Str::lower(trim($data['email']));
            $birthDate = Carbon::parse((string) $data['date_of_birth']);
            $pin = $birthDate->format('dmY');
            $registrationNumber = $this->applicantWorkflowService->generateRegistrationNumber($wave, $track);

            /** @var User $user */
            $user = User::query()->create([
                'name' => trim($data['full_name']),
                'username' => $registrationNumber,
                'email' => $email,
                'password' => Hash::make($pin),
                'locale' => app()->getLocale() === 'en' ? 'en' : 'id',
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $user->assignRole(UserRole::Applicant->value);

            $schoolName = filled($data['school_npsn_name'] ?? null)
                ? trim((string) $data['school_npsn_name'])
                : null;

            $applicant = $this->applicantWorkflowService->createApplicantDraft(
                user: $user,
                wave: $wave,
                track: $track,
                attributes: [
                    'registration_number' => $registrationNumber,
                    'full_name' => trim($data['full_name']),
                    'gender' => filled($data['gender'] ?? null) ? (string) $data['gender'] : null,
                    'national_id_number' => trim($data['national_id_number']),
                    'birth_place' => filled($data['birth_place'] ?? null) ? trim((string) $data['birth_place']) : null,
                    'birth_date' => $birthDate->toDateString(),
                    'nationality' => filled($data['nationality'] ?? null) ? trim((string) $data['nationality']) : 'Indonesia',
                    'email' => $email,
                    'phone' => trim($data['phone']),
                    'school_province_id' => filled($data['school_province_id'] ?? null) ? (string) $data['school_province_id'] : null,
                    'school_regency_id' => filled($data['school_regency_id'] ?? null) ? (string) $data['school_regency_id'] : null,
                    'school_type' => filled($data['school_type'] ?? null) ? trim((string) $data['school_type']) : null,
                    'school_npsn_name' => $schoolName,
                    'high_school_name' => $schoolName,
                    'school_major' => filled($data['school_major'] ?? null) ? trim((string) $data['school_major']) : null,
                    'graduation_year' => filled($data['graduation_year'] ?? null) ? (int) $data['graduation_year'] : null,
                    'first_choice_program_id' => $program->getKey(),
                    'second_choice_program_id' => $secondProgramId,
                    'second_study_program_id' => $secondProgramId,
                    'ref_admission_referrer_id' => filled($data['ref_admission_referrer_id'] ?? null)
                        ? (int) $data['ref_admission_referrer_id']
                        : null,
                    'referral_code_used' => filled($data['referral_code_used'] ?? null)
                        ? strtoupper(trim((string) $data['referral_code_used']))
                        : null,
                    'website_referral_code' => filled($data['website_referral_code'] ?? null)
                        ? trim((string) $data['website_referral_code'])
                        : null,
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
                'pin' => $pin,
            ];
        });

        Mail::to($result['applicant']->email)->send(new ApplicantCredentialsMail(
            applicant: $result['applicant'],
            invoice: $result['invoice'],
            initialPin: $result['pin'],
        ));

        return $result;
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
     * Convert Filament panel color definitions into scoped :root CSS variables so public PMB
     * pages match the exact primary palette configured on SpmbfrontPanelProvider.
     *
     * @param  array<string, array<int|string, string|int>|string>  $panelColors
     */
    private function buildPanelColorVariablesCss(array $panelColors): string
    {
        $declarations = [];

        foreach ($panelColors as $name => $palette) {
            $resolvedPalette = is_string($palette) ? Color::generatePalette($palette) : $palette;

            foreach ($resolvedPalette as $shade => $color) {
                if (is_string($color)) {
                    $oklch = str_starts_with($color, 'oklch(') ? $color : Color::convertToOklch($color);
                    $declarations[] = sprintf('--%s-%s: %s;', $name, $shade, $oklch);
                }
            }
        }

        return implode("\n            ", $declarations);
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
