<!-- Numbered Import Data CPL instructions and important download note, logic-free Blade component -->
<div style="display: grid; gap: 0.75rem; font-size: 0.875rem; line-height: 1.5;">
    <ol style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.35rem;">
        <li>{{ __('academic.curriculum_management.outcome_management.cpl.import.step_1') }}</li>
        <li>{{ __('academic.curriculum_management.outcome_management.cpl.import.step_2') }}</li>
        <li>{{ __('academic.curriculum_management.outcome_management.cpl.import.step_3') }}</li>
    </ol>

    <x-filament::callout
        color="info"
        icon="heroicon-o-information-circle"
        :description="__('academic.curriculum_management.outcome_management.cpl.import.important_note')"
    />
</div>
