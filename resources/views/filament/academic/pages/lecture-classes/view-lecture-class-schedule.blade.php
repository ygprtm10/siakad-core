<!-- Logic-free View Lecture Schedule sub-page inside Kelas Kuliah > Jadwal Perkuliahan -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Read-Only Light-Blue Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->summaryViewData,
            'showParticipantsRatio' => false,
        ])

        <!-- Section 1: Detail Jadwal -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <x-slot name="heading">
                {{ __('academic.class_data.class_schedules.detail.sections.schedule_detail') }}
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem 2rem; min-width: 0; width: 100%;">
                <div style="display: grid; gap: 0.65rem; min-width: 0;">
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_schedules.fields.session_number') }}</span>
                        <span style="font-weight: 600; font-variant-numeric: tabular-nums;">{{ $this->detailViewData['session_number'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_schedules.detail.fields.session_date') }}</span>
                        <span>{{ $this->detailViewData['formatted_date'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_schedules.fields.start_time') }}</span>
                        <span style="font-variant-numeric: tabular-nums;">{{ $this->detailViewData['start_time'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_schedules.fields.end_time') }}</span>
                        <span style="font-variant-numeric: tabular-nums;">{{ $this->detailViewData['end_time'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_schedules.fields.meeting_type') }}</span>
                        <span>{{ $this->detailViewData['meeting_type'] ?? '-' }}</span>
                    </div>
                </div>

                <div style="display: grid; gap: 0.65rem; min-width: 0;">
                    <div style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_schedules.columns.status') }}</span>
                        <div>
                            <x-filament::badge :color="$this->detailViewData['status_color'] ?? 'gray'" size="sm">
                                {{ $this->detailViewData['status_label'] ?? '-' }}
                            </x-filament::badge>
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_schedules.fields.learning_method') }}</span>
                        <span>{{ $this->detailViewData['learning_method'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_schedules.fields.room') }}</span>
                        <span style="min-width: 0; overflow-wrap: break-word;">{{ $this->detailViewData['room'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_schedules.detail.fields.room_notes') }}</span>
                        <span style="min-width: 0; overflow-wrap: break-word;">{{ $this->detailViewData['room_notes'] ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </x-filament::section>

        <!-- Section 2: Dosen Pengajar -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <x-slot name="heading">
                {{ __('academic.class_data.class_schedules.detail.sections.lecturers') }}
            </x-slot>

            @if (! empty($this->detailViewData['lecturers']))
                <div style="display: grid; gap: 0.6rem; min-width: 0;">
                    @foreach ($this->detailViewData['lecturers'] as $lecturer)
                        <div style="display: grid; grid-template-columns: minmax(7rem, 9rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ $lecturer['label'] }}</span>
                            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; min-width: 0;">
                                <span style="font-weight: 500; overflow-wrap: break-word;">{{ $lecturer['display'] }}</span>
                                @if ($lecturer['is_substitute'])
                                    <x-filament::badge color="warning" size="sm">
                                        {{ __('academic.class_data.class_schedules.detail.roles.substitute') }}
                                    </x-filament::badge>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div style="font-size: 0.875rem; opacity: 0.6;">-</div>
            @endif
        </x-filament::section>

        <!-- Section 3: Materi -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <x-slot name="heading">
                {{ __('academic.class_data.class_schedules.detail.sections.materials') }}
            </x-slot>

            <div style="display: grid; gap: 1.1rem; min-width: 0;">
                <!-- Lampiran Materi -->
                <div style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: start;">
                    <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_schedules.detail.fields.material_attachments') }}</span>
                    <div style="display: grid; gap: 0.45rem; min-width: 0;">
                        @if (! empty($this->detailViewData['material_attachments']))
                            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                                @foreach ($this->detailViewData['material_attachments'] as $item)
                                    <a
                                        href="{{ $item['url'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.35rem 0.7rem; border-radius: 0.45rem; border: 1px solid rgba(2, 132, 199, 0.3); background: rgba(14, 165, 233, 0.08); color: #0369A1; font-size: 0.8125rem; font-weight: 600; text-decoration: none; max-width: 100%; overflow-wrap: anywhere;"
                                    >
                                        <x-filament::icon icon="heroicon-o-paper-clip" style="width: 1rem; height: 1rem; flex-shrink: 0;" />
                                        <span>{{ $item['name'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        @if (! empty($this->detailViewData['material_url']))
                            <div>
                                <a
                                    href="{{ $this->detailViewData['material_url'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    style="display: inline-flex; align-items: center; gap: 0.4rem; color: #0284C7; font-size: 0.85rem; font-weight: 500; text-decoration: underline; overflow-wrap: anywhere;"
                                >
                                    <x-filament::icon icon="heroicon-o-link" style="width: 1rem; height: 1rem; flex-shrink: 0;" />
                                    <span>{{ $this->detailViewData['material_url'] }}</span>
                                </a>
                            </div>
                        @endif

                        @if (empty($this->detailViewData['material_attachments']) && empty($this->detailViewData['material_url']))
                            <span style="opacity: 0.6;">-</span>
                        @endif
                    </div>
                </div>

                <!-- Dokumen Presensi -->
                <div style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                    <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_schedules.detail.fields.attendance_document') }}</span>
                    <div style="min-width: 0;">
                        @if (! empty($this->detailViewData['attendance_document_url']))
                            <a
                                href="{{ $this->detailViewData['attendance_document_url'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                style="display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.4rem 0.75rem; border-radius: 0.45rem; border: 1px solid rgba(2, 132, 199, 0.3); background: rgba(14, 165, 233, 0.08); color: #0369A1; font-size: 0.8125rem; font-weight: 600; text-decoration: none; max-width: 100%; overflow-wrap: anywhere;"
                            >
                                <x-filament::icon icon="heroicon-o-document-arrow-down" style="width: 1rem; height: 1rem; flex-shrink: 0;" />
                                <span>{{ $this->detailViewData['attendance_document_filename'] }}</span>
                            </a>
                        @else
                            <span style="opacity: 0.6;">-</span>
                        @endif
                    </div>
                </div>

                <!-- Dokumen Jurnal -->
                <div style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                    <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_schedules.detail.fields.journal_document') }}</span>
                    <div style="min-width: 0;">
                        @if (! empty($this->detailViewData['journal_document_url']))
                            <a
                                href="{{ $this->detailViewData['journal_document_url'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                style="display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.4rem 0.75rem; border-radius: 0.45rem; border: 1px solid rgba(2, 132, 199, 0.3); background: rgba(14, 165, 233, 0.08); color: #0369A1; font-size: 0.8125rem; font-weight: 600; text-decoration: none; max-width: 100%; overflow-wrap: anywhere;"
                            >
                                <x-filament::icon icon="heroicon-o-document-arrow-down" style="width: 1rem; height: 1rem; flex-shrink: 0;" />
                                <span>{{ $this->detailViewData['journal_document_filename'] }}</span>
                            </a>
                        @else
                            <span style="opacity: 0.6;">-</span>
                        @endif
                    </div>
                </div>

                <!-- Rencana Materi -->
                <div style="display: grid; gap: 0.4rem; min-width: 0; border-top: 1px solid rgba(148, 163, 184, 0.22); padding-top: 0.9rem;">
                    <span style="font-size: 0.875rem; font-weight: 600; opacity: 0.82;">
                        {{ __('academic.class_data.class_schedules.detail.fields.planned_topic') }}
                    </span>
                    @if ($this->sanitizedPlannedTopicHtml)
                        <div
                            class="fi-prose"
                            style="min-width: 0; max-width: 100%; overflow-wrap: break-word; padding: 0.8rem 1rem; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.25); background: rgba(148, 163, 184, 0.04); font-size: 0.875rem; line-height: 1.6;"
                        >
                            {{ $this->sanitizedPlannedTopicHtml }}
                        </div>
                    @else
                        <span style="font-size: 0.875rem; opacity: 0.6;">-</span>
                    @endif
                </div>

                <!-- Realisasi Materi -->
                <div style="display: grid; gap: 0.4rem; min-width: 0; border-top: 1px solid rgba(148, 163, 184, 0.22); padding-top: 0.9rem;">
                    <span style="font-size: 0.875rem; font-weight: 600; opacity: 0.82;">
                        {{ __('academic.class_data.class_schedules.detail.fields.actual_topic') }}
                    </span>
                    @if ($this->sanitizedActualTopicHtml)
                        <div
                            class="fi-prose"
                            style="min-width: 0; max-width: 100%; overflow-wrap: break-word; padding: 0.8rem 1rem; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.25); background: rgba(148, 163, 184, 0.04); font-size: 0.875rem; line-height: 1.6;"
                        >
                            {{ $this->sanitizedActualTopicHtml }}
                        </div>
                    @else
                        <span style="font-size: 0.875rem; opacity: 0.6;">-</span>
                    @endif

                    @if (! empty($this->detailViewData['topic_filler']))
                        <div style="font-size: 0.8rem; opacity: 0.72;">
                            {{ __('academic.class_data.lecture_sessions.fields.topic_filler') }}: {{ $this->detailViewData['topic_filler'] }}
                        </div>
                    @endif
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
