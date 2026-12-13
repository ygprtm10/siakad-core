<?php

namespace App\Livewire\Pmb;

use App\Models\Admission\AdmissionAnnouncement;
use App\Services\Admission\PmbStorefrontService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Public Information & News detail page (/pmb/news/{slug}) rendering rich HTML content
 * authored by PMB staff via Filament RichEditor.
 */
class NewsDetail extends Component
{
    public AdmissionAnnouncement $announcement;

    public function mount(string $slug): void
    {
        $announcement = AdmissionAnnouncement::query()
            ->published()
            ->where('slug', $slug)
            ->first();

        abort_if($announcement === null, 404);

        $this->announcement = $announcement;
    }

    /**
     * Resolve formatted metadata for the active announcement.
     *
     * @return array{title: string, slug: string, category: string, category_label: string, badge_color: string, date_label: string, excerpt: ?string, content: string}
     */
    #[Computed]
    public function detail(): array
    {
        return app(PmbStorefrontService::class)->formatAnnouncement($this->announcement);
    }

    /**
     * Resolve up to 3 other recent published announcements for the related sidebar.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function relatedAnnouncements(): array
    {
        return collect(app(PmbStorefrontService::class)->getNewsAnnouncements())
            ->reject(fn (array $item): bool => $item['slug'] === $this->announcement->slug)
            ->take(3)
            ->values()
            ->all();
    }

    public function render(): View
    {
        return view('livewire.pmb.news-detail')
            ->layout('layouts.pmb', [
                'title' => $this->announcement->title,
            ]);
    }
}
