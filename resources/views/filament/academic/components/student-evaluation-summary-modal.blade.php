<!-- Logic-free Ringkasan Evaluasi Mahasiswa modal content -->
<div style="display: grid; gap: 1rem; font-size: 0.9rem; line-height: 1.55;">
    <div style="border-radius: 0.5rem; background: rgba(14, 77, 130, 0.08); border: 1px solid rgba(14, 77, 130, 0.22); padding: 0.75rem 1rem;">
        <div style="font-weight: 700; color: #0E4D82;">{{ $unitLabel }} · {{ $periodName }}</div>
        @if (! empty($computedAt))
            <div style="font-size: 0.8rem; opacity: 0.75; margin-top: 0.15rem;">
                {{ __('academic.administrasi.student_evaluation.hero.updated_at', ['time' => $computedAt]) }}
            </div>
        @endif
    </div>

    <div>
        <h4 style="margin: 0 0 0.35rem 0; font-size: 0.9rem; font-weight: 700; color: #0E4D82;">
            {{ __('academic.administrasi.student_evaluation.summary.kondisi_umum_label') }}
        </h4>
        <p style="margin: 0;">
            {{ $summary['kondisi_umum'] ?? __('academic.administrasi.student_evaluation.empty_table') }}
        </p>
    </div>

    @if (! empty($summary['saran_utama']))
        <div>
            <h4 style="margin: 0 0 0.35rem 0; font-size: 0.9rem; font-weight: 700; color: #0E4D82;">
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
