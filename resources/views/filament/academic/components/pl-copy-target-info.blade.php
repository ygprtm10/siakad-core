<!-- Read-only target curriculum metadata box inside Salin Data PL modal, logic-free Blade component -->
<x-filament::section compact>
    <div style="display: grid; grid-template-columns: 9.5rem 1fr; gap: 0.45rem 0.75rem; font-size: 0.875rem; align-items: baseline;">
        <span style="font-weight: 600; opacity: 0.72;">
            {{ __('academic.curriculum_management.outcome_management.pl.copy_modal.target_year') }}
        </span>
        <span style="font-weight: 600;">
            {{ $curriculumYear }}
        </span>

        <span style="font-weight: 600; opacity: 0.72;">
            {{ __('academic.curriculum_management.outcome_management.pl.copy_modal.target_program') }}
        </span>
        <span style="font-weight: 600;">
            {{ $studyProgramName }}
        </span>
    </div>
</x-filament::section>
