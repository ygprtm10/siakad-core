<!-- Shared logic-free summary strip for Kampus Berdampak > Mahasiswa sub-navigation pages -->
<x-filament::section compact style="background: rgba(14, 165, 233, 0.08); border-color: rgba(14, 165, 233, 0.30); min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem 1.5rem; width: 100%; min-width: 0;">
        <div style="display: grid; gap: 0.5rem; min-width: 0;">
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 9.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('kampus_berdampak.students.fields.nim') }}</span>
                <span style="font-weight: 600;">{{ $summary['nim'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 9.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('kampus_berdampak.students.fields.name') }}</span>
                <span style="font-weight: 600;">{{ $summary['name'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 9.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('kampus_berdampak.students.fields.origin_university_name') }}</span>
                <span>{{ $summary['origin_university'] ?? '-' }}</span>
            </div>
        </div>

        <div style="display: grid; gap: 0.5rem; min-width: 0;">
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 9.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('kampus_berdampak.students.fields.origin_study_program_name') }}</span>
                <span>{{ $summary['origin_study_program'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 9.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('kampus_berdampak.students.fields.target_study_program') }}</span>
                <span>{{ $summary['target_study_program'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 9.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('kampus_berdampak.students.fields.status') }}</span>
                <span>
                    <x-filament::badge :color="$summary['status_color'] ?? 'gray'" size="sm">
                        {{ $summary['status_label'] ?? '-' }}
                    </x-filament::badge>
                </span>
            </div>
        </div>
    </div>
</x-filament::section>
