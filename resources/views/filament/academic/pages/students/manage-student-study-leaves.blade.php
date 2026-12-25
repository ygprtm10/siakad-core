<!-- Logic-free Berhenti Studi (Riwayat Berhenti Studi Mahasiswa) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Native Filament 5 Dismissible Danger Callout When Student Is Ineligible -->
        @if (! ($this->eligibility['eligible'] ?? false) && $this->showIneligibleBanner)
            <x-filament::callout
                color="danger"
                icon="heroicon-o-exclamation-circle"
                :description="$this->eligibility['reason'] ?? __('academic.student_study_leaves.ineligible_banner')"
            >
                <x-slot name="controls">
                    <x-filament::icon-button
                        type="button"
                        icon="heroicon-m-x-mark"
                        color="danger"
                        size="sm"
                        wire:click="dismissIneligibleBanner"
                        :label="__('academic.student_study_leaves.actions.dismiss')"
                    />
                </x-slot>
            </x-filament::callout>
        @endif

        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- Native Filament 5 Study Leave History Table -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>

        <!-- Native Filament 5 Guidance Callout Linking to Status Semester -->
        <x-filament::callout color="info" icon="heroicon-o-information-circle">
            <x-slot name="description">
                {{ __('academic.student_study_leaves.footer_note_prefix') }}
                <a
                    href="{{ $this->semesterStatusUrl }}"
                    class="fi-link font-semibold underline"
                >
                    {{ __('academic.student_study_leaves.footer_note_link') }}
                </a>
            </x-slot>
        </x-filament::callout>
    </div>
</x-filament-panels::page>
