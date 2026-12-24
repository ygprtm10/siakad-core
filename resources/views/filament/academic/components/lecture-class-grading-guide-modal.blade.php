<!-- Logic-free modal content for Panduan Pengisian Nilai on ManageLectureClassGrades -->
<div style="display: grid; gap: 1rem; font-size: 0.875rem; line-height: 1.6;">
    <p style="margin: 0; font-weight: 500;">
        {{ __('academic.class_data.class_grades.guide_modal.intro') }}
    </p>

    <ol style="margin: 0; padding-left: 1.35rem; display: grid; gap: 0.5rem; list-style-type: decimal;">
        <li>{{ __('academic.class_data.class_grades.guide_modal.steps.1') }}</li>
        <li>{{ __('academic.class_data.class_grades.guide_modal.steps.2') }}</li>
        <li>{{ __('academic.class_data.class_grades.guide_modal.steps.3') }}</li>
        <li>{{ __('academic.class_data.class_grades.guide_modal.steps.4') }}</li>
        <li>{{ __('academic.class_data.class_grades.guide_modal.steps.5') }}</li>
        <li>{{ __('academic.class_data.class_grades.guide_modal.steps.6') }}</li>
    </ol>

    <div style="padding: 0.85rem 1rem; border-radius: 0.5rem; background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(217, 119, 6, 0.38); display: flex; align-items: flex-start; gap: 0.65rem;">
        <x-filament::icon
            icon="heroicon-o-exclamation-triangle"
            style="width: 1.2rem; height: 1.2rem; color: #D97706; flex-shrink: 0; margin-top: 0.15rem;"
        />
        <span style="min-width: 0; overflow-wrap: break-word;">
            {{ __('academic.class_data.class_grades.guide_modal.krs_edit_warning') }}
        </span>
    </div>
</div>
