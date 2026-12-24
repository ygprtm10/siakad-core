<!-- Logic-free Class Attendance sub-navigation page for Kelas Kuliah > Presensi Kelas -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @if (! empty($this->validationBannerMessage))
            <div
                role="alert"
                style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.85rem 1rem; border-radius: 0.5rem; border: 1px solid rgba(217, 119, 6, 0.45); background: rgba(245, 158, 11, 0.14); color: inherit; font-size: 0.875rem; font-weight: 500; min-width: 0;"
            >
                <div style="display: flex; align-items: center; gap: 0.55rem; min-width: 0;">
                    <x-filament::icon icon="heroicon-o-information-circle" style="width: 1.2rem; height: 1.2rem; flex-shrink: 0; color: #D97706;" />
                    <span style="min-width: 0; overflow-wrap: break-word;">{{ $this->validationBannerMessage }}</span>
                </div>
                <button
                    type="button"
                    wire:click="dismissValidationBanner"
                    aria-label="{{ __('academic.class_data.class_attendance.actions.close') }}"
                    style="display: inline-flex; align-items: center; justify-content: center; border: none; background: transparent; color: inherit; opacity: 0.72; cursor: pointer; padding: 0.2rem; flex-shrink: 0;"
                >
                    <x-filament::icon icon="heroicon-m-x-mark" style="width: 1.1rem; height: 1.1rem;" />
                </button>
            </div>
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
