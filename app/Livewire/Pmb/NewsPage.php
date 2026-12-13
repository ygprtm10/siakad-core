<?php

namespace App\Livewire\Pmb;

use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Public Admission News & Announcements page (/pmb/news) listing active wave openings
 * and official campus admission announcements.
 */
class NewsPage extends Component
{
    #[Url(as: 'category', except: 'all')]
    public string $activeCategory = 'all';

    /**
     * Switch the active news category filter tab.
     */
    public function selectCategory(string $category): void
    {
        $this->activeCategory = $category;
    }

    /**
     * Resolve news category filter tabs.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function categoryTabs(): array
    {
        return [
            'all' => __('pmb.news.categories.all'),
            'information' => __('pmb.news.categories.information'),
            'announcement' => __('pmb.news.categories.announcement'),
            'scholarship' => __('pmb.news.categories.scholarship'),
            'schedule' => __('pmb.news.categories.schedule'),
        ];
    }

    /**
     * Resolve filtered admission announcements and intake wave notices.
     *
     * @return list<array{id: string, category: string, category_label: string, badge_color: string, date_label: string, title: string, summary: string, action_label: string, action_url: string}>
     */
    #[Computed]
    public function announcements(): array
    {
        return app(PmbStorefrontService::class)->getNewsAnnouncements($this->activeCategory);
    }

    public function render(): View
    {
        return view('livewire.pmb.news-page')
            ->layout('layouts.pmb', [
                'title' => __('pmb.news.title'),
            ]);
    }
}

