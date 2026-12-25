<!-- Shared logic-free 2-column overflow-safe Student Summary Strip across Status Semester, Kemajuan Belajar, and KRS -->
<x-filament::section compact style="background: rgba(14, 165, 233, 0.08); border-color: rgba(14, 165, 233, 0.30); min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem 1.75rem; width: 100%; min-width: 0;">
        <div style="display: grid; gap: 0.5rem; min-width: 0;">
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.students.summary_strip.nim') }}</span>
                <span style="font-weight: 600; font-variant-numeric: tabular-nums; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['nim'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.students.summary_strip.full_name') }}</span>
                <span style="font-weight: 600; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['full_name'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.students.summary_strip.study_program') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['study_program'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.students.summary_strip.student_status') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['student_status'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.students.summary_strip.entry_period') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['entry_period'] ?? '-' }}</span>
            </div>
        </div>

        <div style="display: grid; gap: 0.5rem; min-width: 0;">
            <div style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.students.summary_strip.curriculum_year') }}</span>
                <span style="font-weight: 500; font-variant-numeric: tabular-nums; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['curriculum_year'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.students.summary_strip.semester') }}</span>
                <span style="font-weight: 600; font-variant-numeric: tabular-nums; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['semester'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.students.summary_strip.academic_advisor') }}</span>
                <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['academic_advisor'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.students.summary_strip.passed_sks_ipk') }}</span>
                <span style="font-weight: 600; font-variant-numeric: tabular-nums; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['passed_sks_ipk'] ?? '0 / 0.00' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline; min-width: 0;">
                <span style="font-weight: 600; opacity: 0.78; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ __('academic.students.summary_strip.total_sks_ipk') }}</span>
                <span style="font-weight: 600; font-variant-numeric: tabular-nums; min-width: 0; overflow-wrap: break-word; white-space: normal;">{{ $summary['total_sks_ipk'] ?? '0 / 0.00' }}</span>
            </div>
        </div>
    </div>
</x-filament::section>
