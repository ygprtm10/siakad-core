<!-- Numbered Import Data CPL instructions and important download note, logic-free Blade component -->
<div style="display: grid; gap: 0.75rem; font-size: 0.875rem; line-height: 1.5;">
    <ol style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.35rem;">
        <li>{{ __('academic.curriculum_management.outcome_management.cpl.import.step_1') }}</li>
        <li>{{ __('academic.curriculum_management.outcome_management.cpl.import.step_2') }}</li>
        <li>{{ __('academic.curriculum_management.outcome_management.cpl.import.step_3') }}</li>
    </ol>

    <div style="display: flex; align-items: flex-start; gap: 0.6rem; padding: 0.65rem 0.85rem; border-radius: 0.5rem; border-left: 3px solid #0891B2; background-color: rgba(8, 145, 178, 0.08); font-size: 0.825rem;">
        <x-filament::icon
            icon="heroicon-o-information-circle"
            style="width: 1.15rem; height: 1.15rem; color: #0891B2; flex-shrink: 0; margin-top: 0.1rem;"
        />
        <span>{{ __('academic.curriculum_management.outcome_management.cpl.import.important_note') }}</span>
    </div>
</div>
