<!-- Logic-free 5 live KPI summary cards for Generate Peserta Kelas Semester Pendek (dark & light mode native Filament 5 styling) -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.875rem; width: 100%; min-width: 0;">
    <div class="fi-wi-stats-overview-stat" style="padding: 1rem 1.125rem; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.28); display: flex; flex-direction: column; gap: 0.375rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
            <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.85;">
                {{ __('short_semester.participants.kpi.total_registered.title') }}
            </span>
            <x-filament::icon icon="heroicon-o-users" style="width: 1.125rem; height: 1.125rem; opacity: 0.7;" />
        </div>
        <div style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
            {{ $stats['total_registered'] ?? 0 }}
        </div>
        <p style="font-size: 0.75rem; line-height: 1.4; opacity: 0.72; margin: 0;">
            {{ __('short_semester.participants.kpi.total_registered.description', ['period' => $stats['period_name'] ?? '-']) }}
        </p>
    </div>

    <div class="fi-wi-stats-overview-stat" style="padding: 1rem 1.125rem; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.28); display: flex; flex-direction: column; gap: 0.375rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
            <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.85;">
                {{ __('short_semester.participants.kpi.not_filled_krs.title') }}
            </span>
            <x-filament::icon icon="heroicon-o-document-minus" style="width: 1.125rem; height: 1.125rem; opacity: 0.7;" />
        </div>
        <div style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
            {{ $stats['not_filled_krs'] ?? 0 }}
        </div>
        <p style="font-size: 0.75rem; line-height: 1.4; opacity: 0.72; margin: 0;">
            {{ __('short_semester.participants.kpi.not_filled_krs.description') }}
        </p>
    </div>

    <div class="fi-wi-stats-overview-stat" style="padding: 1rem 1.125rem; border-radius: 0.75rem; border: 1px solid rgba(245, 158, 11, 0.45); display: flex; flex-direction: column; gap: 0.375rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
            <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.85;">
                {{ __('short_semester.participants.kpi.krs_submitted.title') }}
            </span>
            <x-filament::icon icon="heroicon-o-exclamation-triangle" style="width: 1.125rem; height: 1.125rem; color: #d97706;" />
        </div>
        <div style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
            {{ $stats['krs_submitted_followup'] ?? 0 }}
        </div>
        <p style="font-size: 0.75rem; line-height: 1.4; opacity: 0.72; margin: 0;">
            {{ __('short_semester.participants.kpi.krs_submitted.description') }}
        </p>
        <div style="margin-top: 0.125rem; font-size: 0.75rem; font-weight: 600; color: #d97706; display: inline-flex; align-items: center; gap: 0.25rem;">
            <x-filament::icon icon="heroicon-m-exclamation-circle" style="width: 0.875rem; height: 0.875rem;" />
            <span>{{ __('short_semester.participants.kpi.krs_submitted.warning') }}</span>
        </div>
    </div>

    <div class="fi-wi-stats-overview-stat" style="padding: 1rem 1.125rem; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.28); display: flex; flex-direction: column; gap: 0.375rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
            <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.85;">
                {{ __('short_semester.participants.kpi.needs_validation.title') }}
            </span>
            <x-filament::icon icon="heroicon-o-clipboard-document-check" style="width: 1.125rem; height: 1.125rem; opacity: 0.7;" />
        </div>
        <div style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
            {{ $stats['needs_krs_validation'] ?? 0 }}
        </div>
        <p style="font-size: 0.75rem; line-height: 1.4; opacity: 0.72; margin: 0;">
            {{ __('short_semester.participants.kpi.needs_validation.description') }}
        </p>
    </div>

    <div class="fi-wi-stats-overview-stat" style="padding: 1rem 1.125rem; border-radius: 0.75rem; border: 1px solid rgba(16, 185, 129, 0.38); display: flex; flex-direction: column; gap: 0.375rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
            <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.85;">
                {{ __('short_semester.participants.kpi.active_students.title') }}
            </span>
            <x-filament::icon icon="heroicon-o-check-badge" style="width: 1.125rem; height: 1.125rem; color: #059669;" />
        </div>
        <div style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
            {{ $stats['active_students'] ?? 0 }}
        </div>
        <p style="font-size: 0.75rem; line-height: 1.4; opacity: 0.72; margin: 0;">
            {{ __('short_semester.participants.kpi.active_students.description') }}
        </p>
    </div>
</div>
