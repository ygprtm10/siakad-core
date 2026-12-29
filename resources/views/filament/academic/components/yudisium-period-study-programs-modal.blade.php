<!-- Logic-free grouped study programs display used in Lihat Semua modal & ViewYudisiumPeriod -->
<div style="display: flex; flex-direction: column; gap: 1rem;">
    @if (! empty($groups))
        @foreach ($groups as $group)
            <div
                wire:key="yudisium-period-group-{{ $group['faculty_id'] }}"
                style="border: 1px solid rgba(148, 163, 184, 0.25); border-radius: 0.75rem; padding: 0.875rem 1rem;"
            >
                <div style="font-weight: 700; font-size: 0.875rem; margin-bottom: 0.625rem;">
                    {{ $group['faculty_name'] }}
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.5rem 1.25rem;">
                    @foreach ($group['programs'] as $program)
                        <div
                            wire:key="yudisium-period-group-prodi-{{ $program['id'] }}"
                            style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; min-width: 0;"
                        >
                            <span style="display: inline-flex; flex-shrink: 0; color: #16a34a;">
                                <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.125rem; height: 1.125rem;" />
                            </span>
                            <span style="white-space: normal; word-break: break-word;">{{ $program['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    @else
        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
            :description="__('yudisium.periods.empty_study_programs')"
        />
    @endif
</div>
