<!-- Logic-free Sunting KRS Detail page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <x-slot name="heading">
                {{ __('academic.student_krs_edits.detail_subheading') }}
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.85rem 2rem; min-width: 0; width: 100%;">
                <!-- Left Column: Periode, Kurikulum, Mata Kuliah, Nama Kelas, Nilai Numerik, Nilai Huruf -->
                <div style="display: grid; gap: 0.65rem; min-width: 0;">
                    <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_krs_edits.fields.period') }}</span>
                        <span style="font-weight: 600;">{{ $this->detailViewData['period_label'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_krs_edits.fields.curriculum') }}</span>
                        <span style="font-variant-numeric: tabular-nums;">{{ $this->detailViewData['curriculum_year'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_krs_edits.fields.course') }}</span>
                        <span style="font-weight: 500; min-width: 0; overflow-wrap: break-word;">{{ $this->detailViewData['course_label'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_krs_edits.fields.class_name') }}</span>
                        <span style="font-weight: 600;">{{ $this->detailViewData['class_name'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_krs_edits.fields.numeric_score') }}</span>
                        <span style="font-variant-numeric: tabular-nums;">{{ $this->detailViewData['numeric_score_formatted'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_krs_edits.fields.grade_letter') }}</span>
                        <span style="font-weight: 700;">{{ $this->detailViewData['grade_letter'] ?? '-' }}</span>
                    </div>
                </div>

                <!-- Right Column: Lulus, Nilai Pemutihan, MK Mengulang, Nilai Tunda, Sunting KRS, Valid (Kunci Nilai) -->
                <div style="display: grid; gap: 0.65rem; min-width: 0;">
                    <div style="display: grid; grid-template-columns: minmax(10rem, 12rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_krs_edits.fields.is_passed') }}</span>
                        <div>
                            @if ($this->detailViewData['is_passed'] ?? false)
                                <x-filament::badge color="success" icon="heroicon-m-check">{{ __('academic.student_krs_edits.badges.yes') }}</x-filament::badge>
                            @else
                                <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_krs_edits.badges.no') }}</x-filament::badge>
                            @endif
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(10rem, 12rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_krs_edits.fields.is_default_grade') }}</span>
                        <div>
                            @if ($this->detailViewData['is_default_grade'] ?? false)
                                <x-filament::badge color="success" icon="heroicon-m-check">{{ __('academic.student_krs_edits.badges.yes') }}</x-filament::badge>
                            @else
                                <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_krs_edits.badges.no') }}</x-filament::badge>
                            @endif
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(10rem, 12rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_krs_edits.fields.is_retake') }}</span>
                        <div>
                            @if ($this->detailViewData['is_retake'] ?? false)
                                <x-filament::badge color="warning" icon="heroicon-m-check">{{ __('academic.student_krs_edits.badges.yes') }}</x-filament::badge>
                            @else
                                <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_krs_edits.badges.no') }}</x-filament::badge>
                            @endif
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(10rem, 12rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_krs_edits.fields.is_grade_deferred') }}</span>
                        <div>
                            @if ($this->detailViewData['is_grade_deferred'] ?? false)
                                <x-filament::badge color="warning" icon="heroicon-m-check">{{ __('academic.student_krs_edits.badges.yes') }}</x-filament::badge>
                            @else
                                <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_krs_edits.badges.no') }}</x-filament::badge>
                            @endif
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(10rem, 12rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_krs_edits.fields.is_krs_edited') }}</span>
                        <div>
                            @if ($this->detailViewData['is_krs_edited'] ?? false)
                                <x-filament::badge color="success" icon="heroicon-m-check">{{ __('academic.student_krs_edits.badges.yes') }}</x-filament::badge>
                            @else
                                <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_krs_edits.badges.no') }}</x-filament::badge>
                            @endif
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(10rem, 12rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_krs_edits.fields.is_valid_locked') }}</span>
                        <div>
                            @if ($this->detailViewData['is_valid_locked'] ?? false)
                                <x-filament::badge color="success" icon="heroicon-m-check">{{ __('academic.student_krs_edits.badges.yes') }}</x-filament::badge>
                            @else
                                <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_krs_edits.badges.no') }}</x-filament::badge>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
