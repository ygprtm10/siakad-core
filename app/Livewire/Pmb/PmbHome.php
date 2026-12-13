<?php

namespace App\Livewire\Pmb;

use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Public PMB storefront landing page (/pmb) featuring Hero Banner, filterable grouped
 * Registration Tracks by degree level, and Available Study Programs preview with degree tabs.
 */
class PmbHome extends Component
{
    public string $selectedPeriodId = '';

    public string $selectedTrackId = '';

    public string $activeDegreeTab = 'all';

    /**
     * Set the active degree tab for the Study Programs preview section.
     */
    public function selectDegreeTab(string $degree): void
    {
        $this->activeDegreeTab = $degree;
    }

    /**
     * Resolve branding, hero copy, and summary statistics for the hero banner.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function branding(): array
    {
        return app(PmbStorefrontService::class)->getBrandingData();
    }

    /**
     * Resolve selectable academic periods for the Registration Tracks filter.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function periodOptions(): array
    {
        return app(PmbStorefrontService::class)
            ->getAvailablePeriods()
            ->map(static fn ($period): array => [
                'id' => $period->getKey(),
                'label' => $period->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve selectable admission tracks for the Registration Tracks filter.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function trackOptions(): array
    {
        return app(PmbStorefrontService::class)
            ->getActiveTracks()
            ->map(static fn ($track): array => [
                'id' => $track->getKey(),
                'label' => $track->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve featured Registration Track offerings for SEVIMA-exact cards on /pmb Home,
     * preserving visibility of both open ("Dibuka") and closed ("Tutup") tracks.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function featuredTrackOfferings(): array
    {
        $periodId = $this->selectedPeriodId !== '' ? (int) $this->selectedPeriodId : null;
        $trackId = $this->selectedTrackId !== '' ? (int) $this->selectedTrackId : null;

        $allOfferings = app(PmbStorefrontService::class)->getTrackOfferings($periodId, $trackId);

        if ($periodId !== null || $trackId !== null || count($allOfferings) <= 6) {
            return $allOfferings;
        }

        $openOrUpcoming = array_values(array_filter(
            $allOfferings,
            static fn (array $item): bool => ! (bool) $item['is_closed'],
        ));
        $closed = array_values(array_filter(
            $allOfferings,
            static fn (array $item): bool => (bool) $item['is_closed'],
        ));

        if ($closed === []) {
            return array_slice($openOrUpcoming, 0, 6);
        }

        $reservedClosed = array_slice($closed, 0, 2);
        $openSlots = max(0, 6 - count($reservedClosed));

        return array_values(array_merge(
            array_slice($openOrUpcoming, 0, $openSlots),
            $reservedClosed,
        ));
    }

    /**
     * Resolve grouped Registration Track cards per degree level using active live filters.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function groupedTrackCards(): array
    {
        $periodId = $this->selectedPeriodId !== '' ? (int) $this->selectedPeriodId : null;
        $trackId = $this->selectedTrackId !== '' ? (int) $this->selectedTrackId : null;

        return app(PmbStorefrontService::class)->getGroupedDegreeTrackCards($periodId, $trackId);
    }

    /**
     * Resolve available degree tabs for the Study Programs preview.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function degreeTabs(): array
    {
        return ['all' => __('pmb.home.tab_all')] + app(PmbStorefrontService::class)->getAvailableDegreeLevels();
    }

    /**
     * Resolve preview study programs filtered by the selected degree tab.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function previewPrograms(): array
    {
        $service = app(PmbStorefrontService::class);
        $programs = $service->getStudyPrograms(
            degreeLevel: $this->activeDegreeTab === 'all' ? null : $this->activeDegreeTab,
            limit: 6,
            featuredOnly: false,
        );

        return $programs->map(static fn ($program): array => [
            'id' => $program->getKey(),
            'slug' => $program->slug,
            'name' => $program->name,
            'faculty_name' => $program->faculty?->name ?? '-',
            'degree_level' => $program->degree_level,
            'degree_label' => $service->getDegreeLabel($program->degree_level),
            'degree_title' => $program->degree_title,
            'total_credits' => (int) $program->total_credits,
            'accreditation' => $program->accreditation,
            'short_career_summary' => $program->short_career_summary,
            'detail_url' => route('pmb.programs.show', ['slug' => $program->slug]),
            'register_url' => route('pmb.register', ['program' => $program->slug]),
        ])->values()->all();
    }

    /**
     * Compute high-level hero highlights without Blade PHP logic.
     *
     * @return array{program_count: int, track_count: int}
     */
    #[Computed]
    public function heroCounts(): array
    {
        $service = app(PmbStorefrontService::class);

        return [
            'program_count' => $service->getStudyPrograms()->count(),
            'track_count' => $service->getActiveTracks()->count(),
        ];
    }

    /**
     * Resolve the hero brochure target URL with fallback to Promo & Tuition page.
     */
    #[Computed]
    public function brochureHref(): string
    {
        return $this->branding['brochure_url'] ?: route('pmb.promo');
    }

    /**
     * Determine whether the brochure link points to an external URL.
     */
    #[Computed]
    public function hasExternalBrochure(): bool
    {
        return filled($this->branding['brochure_url']);
    }

    /**
     * Resolve the consultation WhatsApp target URL with fallback to FAQ page.
     */
    #[Computed]
    public function consultationWhatsappUrl(): string
    {
        return $this->branding['whatsapp_url'] ?: route('pmb.faq');
    }

    /**
     * Determine whether an external WhatsApp consultation URL is configured.
     */
    #[Computed]
    public function hasWhatsappUrl(): bool
    {
        return filled($this->branding['whatsapp_url']);
    }

    /**
     * Resolve featured FAQ items for the interactive accordion on the PMB Home page.
     *
     * @return list<array{id: string, category: string, category_label: string, question: string, answer: string}>
     */
    #[Computed]
    public function featuredFaqs(): array
    {
        return array_slice(app(PmbStorefrontService::class)->getFaqItems(), 0, 5);
    }

    /**
     * Resolve latest admission announcements for the PMB Home news section.
     *
     * @return list<array{id: string, category: string, category_label: string, badge_color: string, date_label: string, title: string, summary: string, action_label: string, action_url: string}>
     */
    #[Computed]
    public function latestAnnouncements(): array
    {
        return array_slice(app(PmbStorefrontService::class)->getNewsAnnouncements(), 0, 3);
    }

    /**
     * Build bottom consultation & help callout cards for the Home page.
     *
     * @return list<array{title: string, description: string, cta: string, url: string, icon: string, color: string, external: bool}>
     */
    #[Computed]
    public function consultationCallouts(): array
    {
        $branding = $this->branding;

        return [
            [
                'title' => __('pmb.home.callout_whatsapp_title'),
                'description' => __('pmb.home.callout_whatsapp_desc'),
                'cta' => __('pmb.home.callout_whatsapp_cta'),
                'url' => $branding['whatsapp_url'] ?: route('pmb.faq'),
                'icon' => 'heroicon-o-chat-bubble-left-right',
                'color' => 'success',
                'external' => filled($branding['whatsapp_url']),
            ],
            [
                'title' => __('pmb.home.callout_promo_title'),
                'description' => __('pmb.home.callout_promo_desc'),
                'cta' => __('pmb.home.callout_promo_cta'),
                'url' => route('pmb.promo'),
                'icon' => 'heroicon-o-sparkles',
                'color' => 'warning',
                'external' => false,
            ],
            [
                'title' => __('pmb.home.callout_faq_title'),
                'description' => __('pmb.home.callout_faq_desc'),
                'cta' => __('pmb.home.callout_faq_cta'),
                'url' => route('pmb.faq'),
                'icon' => 'heroicon-o-question-mark-circle',
                'color' => 'primary',
                'external' => false,
            ],
        ];
    }

    public function render(): View
    {
        return view('livewire.pmb.pmb-home')
            ->layout('layouts.pmb', [
                'title' => __('pmb.nav.home'),
            ]);
    }
}
