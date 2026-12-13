<?php

namespace App\Livewire\Pmb;

use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Public Promo, Scholarships & Tuition page (/pmb/promo) showcasing quick navigation cards
 * and filtered scholarship, tuition discount, voucher, and KIP-Kuliah tracks.
 */
class PromoPage extends Component
{
    #[Url(as: 'category', except: 'all')]
    public string $activeCategory = 'all';

    /**
     * Switch the active promotional track category tab.
     */
    public function selectCategory(string $category): void
    {
        $this->activeCategory = $category;
    }

    /**
     * Resolve promo category filter tabs.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function categoryTabs(): array
    {
        return [
            'all' => __('pmb.promo.tabs.all'),
            'scholarship' => __('pmb.promo.tabs.scholarship'),
            'kipk' => __('pmb.promo.tabs.kipk'),
            'promo' => __('pmb.promo.tabs.promo'),
        ];
    }

    /**
     * Resolve quick category cards and filtered promotional tracks.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function showcase(): array
    {
        return app(PmbStorefrontService::class)->getPromoShowcaseData($this->activeCategory);
    }

    public function render(): View
    {
        return view('livewire.pmb.promo-page')
            ->layout('layouts.pmb', [
                'title' => __('pmb.promo.title'),
            ]);
    }
}

