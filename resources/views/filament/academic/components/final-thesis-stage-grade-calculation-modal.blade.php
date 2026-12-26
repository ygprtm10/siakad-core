<!-- Logic-free Rincian Perhitungan Nilai Tahap modal content -->
<div style="display: grid; gap: 1rem; min-width: 0; width: 100%; max-width: 100%;">
    <x-filament::callout
        color="info"
        icon="heroicon-o-calculator"
        :description="__('academic.final_theses.stage_grades.modals.calculation_intro', [
            'stage' => $steps['stage_label'] ?? '-',
            'weight' => $steps['stage_weight_label'] ?? '100,00%',
        ])"
    />

    @foreach ($steps['roles'] ?? [] as $role)
        <div style="border: 1px solid rgba(148, 163, 184, 0.35); border-radius: 0.5rem; padding: 0.85rem 1rem; display: grid; gap: 0.5rem;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem;">
                <span style="font-weight: 700; font-size: 0.9rem;">{{ $role['role_label'] }}</span>
                <x-filament::badge color="info">
                    {{ __('academic.final_theses.stage_grades.columns.role_weight') }}: {{ $role['role_weight_label'] }}
                </x-filament::badge>
            </div>

            @if (! empty($role['has_lecturers']))
                <div style="display: grid; gap: 0.35rem; font-size: 0.85rem;">
                    @foreach ($role['lecturers'] as $lect)
                        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.5rem; padding: 0.25rem 0; border-bottom: 1px dashed rgba(148, 163, 184, 0.25);">
                            <span>{{ $lect['role_label'] }} — {{ $lect['name'] }}</span>
                            <span style="font-variant-numeric: tabular-nums;">
                                {{ $lect['total_score_formatted'] }} &times; {{ $lect['portion_formatted'] }} = <strong>{{ $lect['weighted_portion_formatted'] }}</strong>
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <div style="font-size: 0.8125rem; opacity: 0.72; font-style: italic;">
                    {{ __('academic.final_theses.stage_grades.modals.no_lecturers_in_role') }}
                </div>
            @endif

            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.5rem; font-size: 0.875rem; padding-top: 0.25rem;">
                <span>{{ __('academic.final_theses.stage_grades.columns.role_score') }}: <strong>{{ $role['role_score_formatted'] }}</strong></span>
                <span>{{ __('academic.final_theses.stage_grades.columns.contribution') }}: <strong>{{ $role['role_score_formatted'] }} &times; {{ $role['role_weight_label'] }} = {{ $role['contribution_formatted'] }}</strong></span>
            </div>
        </div>
    @endforeach

    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; padding: 0.85rem 1rem; border-radius: 0.5rem; background: rgba(14, 165, 233, 0.08); border: 1px solid rgba(14, 165, 233, 0.30);">
        <span style="font-weight: 700;">{{ __('academic.final_theses.stage_grades.stage_total_label') }}</span>
        <span style="font-weight: 800; font-size: 1.125rem; font-variant-numeric: tabular-nums;">
            {{ $steps['stage_score_formatted'] ?? '0,00' }}
        </span>
    </div>
</div>
