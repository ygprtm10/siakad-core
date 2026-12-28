@if (! $rps && $plans->isEmpty())
    <p>{{ __('lecturer_home.no_rps') }}</p>
@else
    <style>
        .lecturer .plan{display:grid;gap:16px}
        .lecturer .plan dl{display:grid;gap:6px}
        .lecturer .plan dt{font-weight:650;margin-top:8px}
        .lecturer .plan dd{white-space:pre-line}
        .lecturer .plan summary{cursor:pointer;font-weight:600;padding:12px 0}
        .lecturer .plan details{border-top:1px solid var(--line)}
    </style>
    <div class="plan">
        <div class="course-actions">
            <a href="{{ route('academic.lecturer.rps.print', $selected->id) }}" target="_blank" rel="noopener">{{ __('lecturer_home.print_rps') }} ↗</a>
            @if ($document = $rps?->document_url)
                <a href="{{ $document }}" target="_blank" rel="noopener">{{ $rps->document_display_name }} ↗</a>
            @endif
        </div>
        @if ($rps)
            <dl>
                @foreach (['compiled_date', 'rps_version', $description, 'objectives', 'learning_materials', 'primary_references', 'secondary_references', 'software_media', 'hardware_media'] as $field)
                    @if (filled($rps->$field))
                        <dt>{{ __($prefix.'rps.fields.'.$field) }}</dt>
                        <dd>{{ $field === 'compiled_date' ? $rps->compiled_date->format('d/m/Y') : $plain($rps->$field) }}</dd>
                    @endif
                @endforeach
            </dl>
        @endif
        @if ($plans->isNotEmpty())
            <h3>{{ __('lecturer_home.sessions') }}</h3>
            @if ($weightedPlans)
                <p>{{ __('lecturer_home.total_weight') }} · {{ number_format($weight, 2) }}%</p>
            @endif
            <div x-data="{ search: '', expanded: false }">
            <div class="course-actions">
                <input type="search" x-model="search" aria-label="{{ __('lecturer_home.search_sessions') }}"
                    placeholder="{{ __('lecturer_home.search_sessions') }}" style="padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--paper);max-width:100%">
                <button type="button" class="pill" x-on:click="expanded = !expanded; $el.closest('.plan').querySelectorAll('details').forEach(item => item.open = expanded)"
                    x-text="expanded ? @js(__('lecturer_home.collapse_sessions')) : @js(__('lecturer_home.expand_sessions'))"></button>
            </div>
            @foreach ($plans as $plan)
                <details x-show="$el.textContent.toLowerCase().includes(search.trim().toLowerCase())">
                    <summary>{{ __('lecturer_home.meetings') }} #{{ $plan->session_number }} · {{ Str::limit($plain($english && filled($plan->material_en) ? $plan->material_en : $plan->material_id), 90) }}</summary>
                    @if ($plan->meetingType)
                        <p>{{ $plan->meetingType->name }}</p>
                    @endif
                    @if ($plan->cpmks->isNotEmpty())
                        <ul>
                            @foreach ($plan->cpmks as $outcome)
                                <li><strong>{{ $outcome->code }}</strong> · {{ $plain($english && filled($outcome->description_en) ? $outcome->description_en : $outcome->description_id) }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <dl>
                        @foreach (['material_id', 'material_en', 'offline_method', 'online_method', 'assessment_indicator', 'assessment_criteria', 'assessment_weight'] as $field)
                            @if (filled($plan->$field))
                                <dt>{{ __($prefix.'learning_plans.fields.'.$field) }}</dt>
                                <dd>{{ $plain($plan->$field) }}</dd>
                            @endif
                        @endforeach
                    </dl>
                </details>
            @endforeach
            </div>
        @endif
    </div>
@endif
