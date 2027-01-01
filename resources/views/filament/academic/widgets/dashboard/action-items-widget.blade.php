<x-filament-widgets::widget class="beranda-action-widget">
    <x-filament::section
        :heading="$heading"
        :description="$subheading"
        compact
    >
        <div x-data="{ showAll: false }" class="beranda-action-list">
            @foreach ($primaryItems as $item)
                <a href="{{ $item['url'] }}" class="beranda-action-row">
                    <div class="beranda-action-icon beranda-action-icon--{{ $item['color'] }}">
                        <x-filament::icon :icon="$item['icon']" />
                    </div>

                    <div class="beranda-action-body">
                        <span class="beranda-action-title">{{ $item['title'] }}</span>
                        <p class="beranda-action-desc">{{ $item['description'] }}</p>
                    </div>

                    <div class="beranda-action-trailing">
                        <x-filament::badge :color="$item['color']" size="sm">
                            {{ $item['severity'] }}
                        </x-filament::badge>
                        <x-filament::icon
                            icon="heroicon-m-chevron-right"
                            class="beranda-action-chevron"
                        />
                    </div>
                </a>
            @endforeach

            @if ($hasExtra)
                <div x-show="showAll" x-cloak class="beranda-action-extra">
                    @foreach ($extraItems as $item)
                        <a href="{{ $item['url'] }}" class="beranda-action-row">
                            <div class="beranda-action-icon beranda-action-icon--{{ $item['color'] }}">
                                <x-filament::icon :icon="$item['icon']" />
                            </div>

                            <div class="beranda-action-body">
                                <span class="beranda-action-title">{{ $item['title'] }}</span>
                                <p class="beranda-action-desc">{{ $item['description'] }}</p>
                            </div>

                            <div class="beranda-action-trailing">
                                <x-filament::badge :color="$item['color']" size="sm">
                                    {{ $item['severity'] }}
                                </x-filament::badge>
                                <x-filament::icon
                                    icon="heroicon-m-chevron-right"
                                    class="beranda-action-chevron"
                                />
                            </div>
                        </a>
                    @endforeach
                </div>

                <div class="beranda-action-footer">
                    <button
                        type="button"
                        x-on:click="showAll = ! showAll"
                        class="beranda-action-toggle"
                    >
                        <span x-show="! showAll">{{ $showMoreLabel }}</span>
                        <span x-show="showAll" x-cloak>{{ $showLessLabel }}</span>
                        <x-filament::icon
                            icon="heroicon-m-chevron-down"
                            class="beranda-action-toggle-icon"
                            x-bind:class="showAll ? 'beranda-rotate-180' : ''"
                        />
                    </button>
                </div>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
