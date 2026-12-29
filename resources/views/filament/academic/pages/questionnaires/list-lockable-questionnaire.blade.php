<!-- Logic-free lockable Kuesioner list page (Daftar Pertanyaan & Daftar Jawaban) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; min-width: 0; width: 100%; max-width: 100%;">
        @if ($this->isLocked)
            <x-filament::callout
                color="info"
                icon="heroicon-o-information-circle"
                :description="$this->lockedNoticeMessage"
            />
        @endif

        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
