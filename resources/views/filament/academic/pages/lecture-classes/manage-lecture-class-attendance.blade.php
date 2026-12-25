<!-- Logic-free Class Attendance sub-navigation page for Kelas Kuliah > Presensi Kelas -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @if (! empty($this->validationBannerMessage))
            <x-filament::callout
                color="warning"
                icon="heroicon-o-exclamation-triangle"
                :description="$this->validationBannerMessage"
            >
                <x-slot name="controls">
                    <x-filament::icon-button
                        type="button"
                        icon="heroicon-m-x-mark"
                        color="warning"
                        size="sm"
                        wire:click="dismissValidationBanner"
                        :label="__('academic.class_data.class_attendance.actions.close')"
                    />
                </x-slot>
            </x-filament::callout>
        @endif

        <!-- Top Read-Only Light-Blue Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->summaryViewData,
            'showParticipantsRatio' => false,
        ])

        <!-- Native Filament 5 Session Attendance Table -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
