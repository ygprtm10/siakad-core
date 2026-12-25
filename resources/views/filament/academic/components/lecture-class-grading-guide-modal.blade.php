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

    <x-filament::callout
        color="warning"
        icon="heroicon-o-exclamation-triangle"
        :description="__('academic.class_data.class_grades.guide_modal.krs_edit_warning')"
    />
</div>
