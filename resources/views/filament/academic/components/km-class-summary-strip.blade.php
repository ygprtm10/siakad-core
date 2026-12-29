<!-- Shared logic-free summary strip for Kampus Berdampak > Kelas Kuliah sub-navigation pages -->
<x-filament::section compact style="background: rgba(14, 165, 233, 0.08); border-color: rgba(14, 165, 233, 0.30); min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem 1.5rem; width: 100%; min-width: 0;">
        <div style="display: grid; gap: 0.5rem; min-width: 0;">
            <div style="display: grid; grid-template-columns: minmax(8rem, 9rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('kampus_berdampak.classes.fields.period') }}</span>
                <span style="font-weight: 500;">{{ $summary['period'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8rem, 9rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('kampus_berdampak.classes.fields.study_program') }}</span>
                <span style="font-weight: 500;">{{ $summary['study_program'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8rem, 9rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('kampus_berdampak.classes.fields.course') }}</span>
                <span style="font-weight: 600;">{{ $summary['course'] ?? '-' }}</span>
            </div>
        </div>

        <div style="display: grid; gap: 0.5rem; min-width: 0;">
            <div style="display: grid; grid-template-columns: minmax(8rem, 9rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('kampus_berdampak.classes.fields.name') }}</span>
                <span style="font-weight: 600;">{{ $summary['class_name'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8rem, 9rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('kampus_berdampak.classes.columns.participants') }}</span>
                <span style="font-variant-numeric: tabular-nums;">{{ $summary['participants_ratio'] ?? '0 / 0' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8rem, 9rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('kampus_berdampak.classes.fields.is_grades_locked') }}</span>
                <span>
                    @if (! empty($summary['is_grades_locked']))
                        <x-filament::badge color="success" icon="heroicon-m-lock-closed" size="sm">
                            {{ __('kampus_berdampak.classes.grades.status_locked') }}
                        </x-filament::badge>
                    @else
                        <x-filament::badge color="warning" icon="heroicon-m-lock-open" size="sm">
                            {{ __('kampus_berdampak.classes.grades.status_unlocked') }}
                        </x-filament::badge>
                    @endif
                </span>
            </div>
        </div>
    </div>
</x-filament::section>
