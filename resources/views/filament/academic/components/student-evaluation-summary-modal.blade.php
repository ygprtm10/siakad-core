<!-- Logic-free Ringkasan Evaluasi Mahasiswa modal content -->
<div style="display: grid; gap: 1rem; font-size: 0.9rem; line-height: 1.55;">
    <x-filament::callout
        color="info"
        icon="heroicon-o-chart-bar"
        :heading="$unitLabel . ' · ' . $periodName"
        :description="! empty($computedAt) ? __('academic.administrasi.student_evaluation.hero.updated_at', ['time' => $computedAt]) : null"
    />

    <div>
        <h4 style="margin: 0 0 0.35rem 0; font-size: 0.9rem; font-weight: 700;">
            {{ __('academic.administrasi.student_evaluation.summary.kondisi_umum_label') }}
        </h4>
        <p style="margin: 0; opacity: 0.88;">
            {{ $summary['kondisi_umum'] ?? __('academic.administrasi.student_evaluation.empty_table') }}
        </p>
    </div>

    @if (! empty($summary['saran_utama']))
        <div>
            <h4 style="margin: 0 0 0.35rem 0; font-size: 0.9rem; font-weight: 700;">
                {{ __('academic.administrasi.student_evaluation.summary.saran_utama_label') }}
            </h4>
            <ul style="margin: 0; padding-left: 1.25rem; list-style-type: disc; display: grid; gap: 0.35rem;">
                @foreach ($summary['saran_utama'] as $bullet)
                    <li>{{ $bullet }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
