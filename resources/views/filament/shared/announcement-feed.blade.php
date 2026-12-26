<x-filament-widgets::widget>
    <x-filament::section compact icon="heroicon-o-megaphone">
        <x-slot name="heading">{{ $labels['news'] }}</x-slot>
        @forelse ($items as $item)
            <details wire:key="announcement-{{ $item->id }}" style="padding:.85rem 0;border-bottom:1px solid rgba(128,128,128,.2);overflow-wrap:anywhere">
                <summary style="cursor:pointer">
                    <strong>{{ $item->title }}</strong>
                    @if ($item->is_priority)
                        <x-filament::badge color="warning">{{ $labels['priority'] }}</x-filament::badge>
                    @endif
                    <small>{{ $item->published_at->format('d/m/Y H:i') }}</small>
                </summary>
                @if ($item->image_url)
                    <img loading="lazy" src="{{ $item->image_url }}" alt="{{ $item->image_display_name }}" style="max-height:20rem;max-width:100%;margin-top:1rem">
                @endif
                <div class="fi-prose mt-4">{!! str($item->content)->sanitizeHtml() !!}</div>
                @if ($item->file_url)
                    <x-filament::link :href="$item->file_url" target="_blank">{{ $item->file_display_name }}</x-filament::link>
                @endif
            </details>
        @empty
            <p>{{ $labels['no_news'] }}</p>
        @endforelse
    </x-filament::section>
</x-filament-widgets::widget>
