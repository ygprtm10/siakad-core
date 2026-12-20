<!-- Reactive live lecturer SKS load banner for Create/Edit LectureClass, logic-free Blade template -->
@if (! empty($summaries))
    <div style="display: grid; gap: 0.5rem;">
        @foreach ($summaries as $summary)
            <div
                style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; padding: 0.7rem 0.9rem; border-radius: 0.5rem; border: 1px solid {{ $summary['is_over_limit'] ? 'rgba(217, 119, 6, 0.45)' : 'rgba(14, 165, 233, 0.35)' }}; background: {{ $summary['is_over_limit'] ? 'rgba(217, 119, 6, 0.10)' : 'rgba(14, 165, 233, 0.08)' }};"
            >
                <x-filament::icon
                    :icon="$summary['is_over_limit'] ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-information-circle'"
                    style="width: 1.15rem; height: 1.15rem; flex-shrink: 0; color: {{ $summary['is_over_limit'] ? '#D97706' : '#0284C7' }};"
                />
                <div style="font-size: 0.8125rem; line-height: 1.4;">
                    @if ($show_lecturer_name)
                        <strong>{{ $summary['employee_label'] }}:</strong>
                    @endif
                    <span>
                        {{ __('academic.class_data.lecture_classes.sks_banner.summary', [
                            'taught' => $summary['taught_sks_display'],
                            'after' => $summary['after_this_class_sks_display'],
                            'max' => $summary['max_sks_display'],
                        ]) }}
                    </span>
                </div>
                @if ($summary['is_over_limit'])
                    <x-filament::badge color="warning" size="sm" style="white-space: nowrap; min-width: max-content;">
                        {{ __('academic.class_data.lecture_classes.sks_banner.over_limit_badge') }}
                    </x-filament::badge>
                @endif
            </div>
        @endforeach
    </div>
@endif
