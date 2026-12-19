<!-- Reusable compact Curriculum Summary Header shared across Kurikulum Prodi detail pages -->
<x-filament::section compact>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem 1.5rem; border-left: 3px solid #2563EB; padding-left: 0.875rem;">
        <div style="display: grid; gap: 0.5rem;">
            <div style="display: grid; grid-template-columns: 10.5rem 1fr; gap: 0.5rem; align-items: baseline;">
                <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ $labels['program_code'] }}</span>
                <span style="font-size: 0.875rem; font-weight: 600;">{{ $summary['program_code'] }}</span>
            </div>
            <div style="display: grid; grid-template-columns: 10.5rem 1fr; gap: 0.5rem; align-items: baseline;">
                <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ $labels['study_program'] }}</span>
                <span style="font-size: 0.875rem; font-weight: 600;">{{ $summary['study_program'] }}</span>
            </div>
        </div>
        <div style="display: grid; gap: 0.5rem; align-content: start;">
            <div style="display: grid; grid-template-columns: 10.5rem 1fr; gap: 0.5rem; align-items: baseline;">
                <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ $labels['curriculum_year'] }}</span>
                <span style="font-size: 0.875rem; font-weight: 600;">{{ $summary['curriculum_year'] }}</span>
            </div>
        </div>
    </div>
</x-filament::section>
