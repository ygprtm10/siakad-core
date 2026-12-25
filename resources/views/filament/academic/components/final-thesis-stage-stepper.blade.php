<!-- Interactive 4-step Progres Tahap stepper shared by ViewFinalThesis & EditFinalThesis; logic-free Blade template -->
<x-filament::section :heading="__('academic.final_theses.sections.stage_progress')" style="min-width: 0; width: 100%; max-width: 100%;">
    <div style="display: grid; gap: 1rem; min-width: 0; width: 100%;">
        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
            :description="($mode ?? 'view') === 'edit'
                ? __('academic.final_theses.stage_progress.edit_helper')
                : __('academic.final_theses.stage_progress.view_helper')"
        />

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 0.75rem; min-width: 0; width: 100%;">
            @foreach ($steps as $step)
                <div
                    style="
                        border-radius: 0.75rem;
                        padding: 0.875rem;
                        display: flex;
                        flex-direction: column;
                        justify-content: space-between;
                        gap: 0.75rem;
                        min-width: 0;
                        border: 1px solid {{ $step['is_current'] ? 'rgba(14, 165, 233, 0.70)' : ($step['is_completed'] ? 'rgba(34, 197, 94, 0.45)' : 'rgba(148, 163, 184, 0.30)') }};
                        background: {{ $step['is_current'] ? 'rgba(14, 165, 233, 0.08)' : ($step['is_completed'] ? 'rgba(34, 197, 94, 0.05)' : 'transparent') }};
                    "
                >
                    <div style="display: flex; align-items: flex-start; gap: 0.65rem; min-width: 0;">
                        <div
                            style="
                                width: 1.75rem;
                                height: 1.75rem;
                                border-radius: 9999px;
                                flex-shrink: 0;
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                font-size: 0.75rem;
                                font-weight: 700;
                                color: {{ $step['is_completed'] || $step['is_current'] ? '#FFFFFF' : 'inherit' }};
                                background: {{ $step['is_completed'] ? '#16A34A' : ($step['is_current'] ? '#0284C7' : 'rgba(148, 163, 184, 0.28)') }};
                            "
                        >
                            @if ($step['is_completed'])
                                <x-filament::icon icon="heroicon-m-check" style="width: 1rem; height: 1rem;" />
                            @else
                                {{ $step['order'] }}
                            @endif
                        </div>

                        <div style="min-width: 0; flex: 1;">
                            <div style="font-size: 0.875rem; font-weight: 700; line-height: 1.3; overflow-wrap: break-word;">
                                {{ $step['order'] }}. {{ $step['name'] }}
                            </div>
                            <div style="font-size: 0.75rem; opacity: 0.72; margin-top: 0.15rem;">
                                {{ $step['stage_type_label'] }}
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                        <x-filament::badge
                            :color="$step['is_completed'] ? 'success' : ($step['is_current'] ? 'info' : 'gray')"
                            size="sm"
                        >
                            {{ $step['status_label'] }}
                        </x-filament::badge>

                        @if (($mode ?? 'view') === 'edit')
                            <x-filament::button
                                type="button"
                                size="xs"
                                :color="$step['is_current'] ? 'info' : 'gray'"
                                :outlined="! $step['is_current']"
                                wire:click="selectStage({{ \Illuminate\Support\Js::from($step['name']) }})"
                            >
                                {{ $step['is_current'] ? __('academic.final_theses.stage_progress.selected_button') : __('academic.final_theses.stage_progress.select_button') }}
                            </x-filament::button>
                        @elseif ($step['is_current'])
                            <x-filament::button
                                type="button"
                                size="xs"
                                color="info"
                                disabled
                            >
                                {{ __('academic.final_theses.stage_progress.selected_button') }}
                            </x-filament::button>
                        @elseif (! empty($canManage))
                            <x-filament::button
                                type="button"
                                size="xs"
                                color="gray"
                                outlined
                                wire:click="mountAction('moveStage', { stage: {{ \Illuminate\Support\Js::from($step['name']) }} })"
                            >
                                {{ __('academic.final_theses.stage_progress.move_button') }}
                            </x-filament::button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-filament::section>
