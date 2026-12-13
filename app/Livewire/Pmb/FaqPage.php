<?php

namespace App\Livewire\Pmb;

use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Public Searchable Admissions FAQ page (/pmb/faq) with category filters and collapsible accordion sections.
 */
class FaqPage extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'category', except: 'all')]
    public string $activeCategory = 'all';

    /**
     * Switch the active FAQ topic category tab.
     */
    public function selectCategory(string $category): void
    {
        $this->activeCategory = $category;
    }

    /**
     * Resolve localized FAQ topic category tabs.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function categoryTabs(): array
    {
        return [
            'all' => __('pmb.faq.categories.all'),
            'general' => __('pmb.faq.categories.general'),
            'registration' => __('pmb.faq.categories.registration'),
            'credentials' => __('pmb.faq.categories.credentials'),
            'payment' => __('pmb.faq.categories.payment'),
            'selection' => __('pmb.faq.categories.selection'),
        ];
    }

    /**
     * Resolve filtered localized FAQ items.
     *
     * @return list<array{id: string, category: string, category_label: string, question: string, answer: string}>
     */
    #[Computed]
    public function faqItems(): array
    {
        return app(PmbStorefrontService::class)->getFaqItems($this->search, $this->activeCategory);
    }

    public function render(): View
    {
        return view('livewire.pmb.faq-page')
            ->layout('layouts.pmb', [
                'title' => __('pmb.faq.title'),
            ]);
    }
}

