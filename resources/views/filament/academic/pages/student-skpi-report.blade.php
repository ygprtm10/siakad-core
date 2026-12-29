<!-- Logic-free SKPI Mahasiswa (repp-skpi) filter & readiness page using 100% native Filament 5 components -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Filter & Action Bar -->
        <x-filament::section compact style="min-width: 0; width: 100%;">
            <form wire:submit="searchStudent" style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 0.75rem;">
                <div style="flex: 1 1 20rem; min-width: 0;">
                    {{ $this->form }}
                </div>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; flex-shrink: 0; padding-bottom: 0.125rem;">
                    <x-filament::button
                        type="submit"
                        color="primary"
                        icon="heroicon-o-magnifying-glass"
                    >
                        {{ __('skpi.report_page.search.submit') }}
                    </x-filament::button>

                    <x-filament::button
                        type="button"
                        color="warning"
                        icon="heroicon-o-arrow-path"
                        wire:click="resetFilter"
                    >
                        {{ __('skpi.report_page.search.reset') }}
                    </x-filament::button>

                    @if ($this->printUrl !== null)
                        <x-filament::button
                            tag="a"
                            :href="$this->printUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            color="info"
                            icon="heroicon-o-printer"
                        >
                            {{ __('skpi.report_page.actions.print_skpi') }}
                        </x-filament::button>
                    @else
                        <x-filament::button
                            type="button"
                            color="info"
                            icon="heroicon-o-printer"
                            disabled
                        >
                            {{ __('skpi.report_page.actions.print_skpi') }}
                        </x-filament::button>
                    @endif
                </div>
            </form>
        </x-filament::section>

        <!-- 2-Column Academic Readiness Badge Strip -->
        @if (! empty($this->readinessSummary['has_student']))
            <x-filament::section
                :heading="__('skpi.report_page.readiness.heading')"
                :description="$this->readinessSummary['student_label'] . ' · ' . $this->readinessSummary['study_program_name']"
                icon="heroicon-o-academic-cap"
                style="min-width: 0; width: 100%;"
            >
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem 2rem;">
                    <dl style="display: grid; grid-template-columns: minmax(9.5rem, 12rem) minmax(0, 1fr); gap: 0.625rem 0.75rem; margin: 0; font-size: 0.875rem; align-items: center;">
                        @foreach ($this->readinessSummary['badges_left'] as $badge)
                            <dt style="font-weight: 600; opacity: 0.8;">{{ $badge['label'] }}</dt>
                            <dd style="margin: 0;">
                                <x-filament::badge :color="$badge['color']">{{ $badge['value'] }}</x-filament::badge>
                            </dd>
                        @endforeach
                    </dl>

                    <dl style="display: grid; grid-template-columns: minmax(9.5rem, 12rem) minmax(0, 1fr); gap: 0.625rem 0.75rem; margin: 0; font-size: 0.875rem; align-items: center;">
                        @foreach ($this->readinessSummary['badges_right'] as $badge)
                            <dt style="font-weight: 600; opacity: 0.8;">{{ $badge['label'] }}</dt>
                            <dd style="margin: 0;">
                                <x-filament::badge :color="$badge['color']">{{ $badge['value'] }}</x-filament::badge>
                            </dd>
                        @endforeach
                    </dl>
                </div>
            </x-filament::section>
        @else
            <x-filament::callout
                color="info"
                icon="heroicon-o-information-circle"
                :description="__('skpi.report_page.search.empty_prompt')"
            />
        @endif
    </div>
</x-filament-panels::page>
