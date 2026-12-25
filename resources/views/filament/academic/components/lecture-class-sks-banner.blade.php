<!-- Reactive live lecturer SKS load callout for Create/Edit LectureClass, logic-free Blade template -->
@if (! empty($summaries))
    <div style="display: grid; gap: 0.5rem;">
        @foreach ($summaries as $summary)
            <x-filament::callout
                :color="$summary['is_over_limit'] ? 'warning' : 'info'"
                :icon="$summary['is_over_limit'] ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-information-circle'"
                :heading="$show_lecturer_name ? $summary['employee_label'] : null"
                :description="__('academic.class_data.lecture_classes.sks_banner.summary', [
                    'taught' => $summary['taught_sks_display'],
                    'after' => $summary['after_this_class_sks_display'],
                    'max' => $summary['max_sks_display'],
                ])"
            >
                @if ($summary['is_over_limit'])
                    <x-slot name="controls">
                        <x-filament::badge color="warning" size="sm" style="white-space: nowrap; min-width: max-content;">
                            {{ __('academic.class_data.lecture_classes.sks_banner.over_limit_badge') }}
                        </x-filament::badge>
                    </x-slot>
                @endif
            </x-filament::callout>
        @endforeach
    </div>
@endif
