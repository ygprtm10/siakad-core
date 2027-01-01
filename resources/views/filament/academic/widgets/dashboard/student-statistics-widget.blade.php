<x-filament-widgets::widget class="beranda-stats-panel">
    <x-filament::section :heading="$heading">
        <div class="beranda-stats-stack">
            <x-filament::tabs>
                @foreach ($tabs as $tab)
                    <x-filament::tabs.item
                        :active="$tab['active']"
                        :icon="$tab['icon']"
                        wire:click="setActiveTab('{{ $tab['key'] }}')"
                    >
                        {{ $tab['label'] }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>

            <div class="beranda-stats-body">
                @if ($activeTab === $tabAkmCohort)
                    <div class="beranda-chart-box" style="--beranda-chart-height: {{ $chartHeightPx }}px;">
                        @livewire($akmCohortChartClass, ['filters' => $normalizedFilters], key($chartKey))
                    </div>
                    @livewire($akmCohortTableClass, ['filters' => $normalizedFilters], key($tableKey))
                @elseif ($activeTab === $tabAkmUnit)
                    <div class="beranda-chart-box" style="--beranda-chart-height: {{ $chartHeightPx }}px;">
                        @livewire($akmUnitChartClass, ['filters' => $normalizedFilters], key($chartKey))
                    </div>
                    @livewire($akmUnitTableClass, ['filters' => $normalizedFilters], key($tableKey))
                @elseif ($activeTab === $tabNewStudents)
                    <div class="beranda-chart-box" style="--beranda-chart-height: {{ $chartHeightPx }}px;">
                        @livewire($newStudentsChartClass, ['filters' => $normalizedFilters], key($chartKey))
                    </div>
                    @livewire($newStudentsTableClass, ['filters' => $normalizedFilters], key($tableKey))
                @elseif ($activeTab === $tabQuestionnaire)
                    @livewire($questionnaireTableClass, ['filters' => $normalizedFilters], key($tableKey))
                @elseif ($activeTab === $tabGraduates)
                    <div class="beranda-chart-box" style="--beranda-chart-height: {{ $chartHeightPx }}px;">
                        @livewire($graduatesChartClass, ['filters' => $normalizedFilters], key($chartKey))
                    </div>
                    @livewire($graduatesTableClass, ['filters' => $normalizedFilters], key($tableKey))
                @endif
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
