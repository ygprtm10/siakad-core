<!-- Read-only target summary card for Step 1 of Ketentuan Akademik copy Wizard modals, logic-free Blade template -->
<x-filament::section compact>
    <div style="display: grid; gap: 0.45rem; border-left: 3px solid #16A34A; padding-left: 0.75rem;">
        <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; opacity: 0.72;">
            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.target_heading') }}
        </span>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.5rem 1rem; font-size: 0.875rem;">
            <div>
                <span style="opacity: 0.72;">{{ __('academic.curriculum_management.curriculum_years.fields.year') }}:</span>
                <strong>{{ $year }}</strong>
            </div>
            <div>
                <span style="opacity: 0.72;">{{ __('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.education_level') }}:</span>
                <strong>{{ $level }}</strong>
            </div>
            @if ($period)
                <div>
                    <span style="opacity: 0.72;">{{ __('academic.curriculum_management.study_program_curricula.grade_scales.fields.effective_period') }}:</span>
                    <strong>{{ $period }}</strong>
                </div>
            @endif
        </div>
    </div>
</x-filament::section>
