<!-- Logic-free Histori Komposisi Nilai Kelas dedicated page under Kelas Kuliah > Nilai Perkuliahan -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Read-Only Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->summaryViewData,
            'showParticipantsRatio' => false,
        ])

        <!-- Native Filament 5 Checkbox Toggle -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; font-weight: 500; cursor: pointer;">
                <x-filament::input.checkbox wire:model.live="showAll" />
                <span>{{ __('academic.class_data.class_grades.composition_history.show_all') }}</span>
            </label>
        </x-filament::section>

        <!-- Native Filament 5 Composition History Table -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
