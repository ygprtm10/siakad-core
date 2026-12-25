<!-- Logic-free Wisuda (Data Peserta Wisuda / Detail Peserta Wisuda) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        @if (! ($this->graduationData['is_scheduled'] ?? false))
            <!-- Unscheduled Graduation Pink/Red Alert Box -->
            <div style="display: flex; align-items: center; gap: 0.75rem; background: #FEF2F2; border: 1px solid #FECACA; color: #B91C1C; border-radius: 0.75rem; padding: 1rem 1.25rem; font-size: 0.9375rem; font-weight: 600; min-width: 0; width: 100%; box-sizing: border-box;">
                <x-filament::icon icon="heroicon-o-exclamation-circle" class="h-5 w-5 shrink-0" />
                <span>{{ $this->graduationData['unscheduled_message'] ?? '' }}</span>
            </div>
        @else
            <!-- Scheduled Graduation 2-Column Detail Peserta Wisuda Card -->
            <x-filament::section
                :heading="__('academic.student_graduation.subheading')"
                compact
                style="min-width: 0; width: 100%; max-width: 100%;"
            >
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(270px, 1fr)); gap: 0.85rem 2rem; min-width: 0; width: 100%;">
                    <!-- Left Column: Ceremony Schedule & Logistics -->
                    <div style="display: grid; gap: 0.65rem; min-width: 0;">
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.graduation_period_name') }}</span>
                            <span style="font-weight: 600;">{{ $this->graduationData['graduation']['graduation_period_name'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.session_group') }}</span>
                            <span>{{ $this->graduationData['graduation']['session_group'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.graduation_date') }}</span>
                            <span style="font-variant-numeric: tabular-nums;">{{ $this->graduationData['graduation']['graduation_date'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.venue') }}</span>
                            <span style="min-width: 0; overflow-wrap: break-word;">{{ $this->graduationData['graduation']['venue'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.seat_number') }}</span>
                            <span style="font-weight: 600; font-variant-numeric: tabular-nums;">{{ $this->graduationData['graduation']['seat_number'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.registered_at') }}</span>
                            <span style="font-variant-numeric: tabular-nums;">{{ $this->graduationData['graduation']['registered_at'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.gown_size') }}</span>
                            <span style="font-weight: 600;">{{ $this->graduationData['graduation']['gown_size'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.invitation_count') }}</span>
                            <span style="font-variant-numeric: tabular-nums;">{{ $this->graduationData['graduation']['invitation_count'] ?? 0 }}</span>
                        </div>
                    </div>

                    <!-- Right Column: Yudisium, Predicate, Attendance & Validation -->
                    <div style="display: grid; gap: 0.65rem; min-width: 0;">
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.yudisium_period_name') }}</span>
                            <span>{{ $this->graduationData['graduation']['yudisium_period_name'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.yudisium_sk_number') }}</span>
                            <span style="min-width: 0; overflow-wrap: break-word;">{{ $this->graduationData['graduation']['yudisium_sk_number'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.graduated_at') }}</span>
                            <span style="font-variant-numeric: tabular-nums;">{{ $this->graduationData['graduation']['graduated_at'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.graduation_predicate') }}</span>
                            <span style="font-weight: 600;">{{ $this->graduationData['graduation']['graduation_predicate'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.attendance_status') }}</span>
                            <div>
                                <x-filament::badge :color="$this->graduationData['graduation']['attendance_status_color'] ?? 'gray'">
                                    {{ $this->graduationData['graduation']['attendance_status_label'] ?? '-' }}
                                </x-filament::badge>
                            </div>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.validation_status') }}</span>
                            <div>
                                <x-filament::badge :color="$this->graduationData['graduation']['validation_status_color'] ?? 'gray'">
                                    {{ $this->graduationData['graduation']['validation_status_label'] ?? '-' }}
                                </x-filament::badge>
                            </div>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_graduation.fields.notes') }}</span>
                            <span style="min-width: 0; overflow-wrap: break-word;">{{ $this->graduationData['graduation']['notes'] ?? '-' }}</span>
                        </div>
                    </div>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
