<!-- Logic-free Detail Tugas Akhir (ViewFinalThesis) page -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.final-thesis-stage-stepper', [
            'steps' => $this->stageSteps,
            'mode' => 'view',
            'canManage' => $this->canManage(),
        ])

        <x-filament::section :heading="__('academic.final_theses.sections.data')" style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.9rem 1.5rem; min-width: 0;">
                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.student') }}</div>
                    <div style="font-size: 0.9rem; font-weight: 600; margin-top: 0.15rem; overflow-wrap: break-word;">{{ $this->detailViewData['student_display'] ?? '-' }}</div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.study_program') }}</div>
                    <div style="font-size: 0.9rem; margin-top: 0.15rem; overflow-wrap: break-word;">{{ $this->detailViewData['study_program'] ?? '-' }}</div>
                </div>

                <div style="grid-column: 1 / -1; min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.title') }}</div>
                    <div style="font-size: 0.9rem; font-weight: 600; margin-top: 0.15rem; overflow-wrap: break-word;">{{ $this->detailViewData['title_plain'] ?? '-' }}</div>
                </div>

                <div style="grid-column: 1 / -1; min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.title_en') }}</div>
                    <div style="font-size: 0.9rem; margin-top: 0.15rem; overflow-wrap: break-word;">{{ $this->detailViewData['title_en_plain'] ?? '-' }}</div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.topic') }}</div>
                    <div style="font-size: 0.9rem; margin-top: 0.15rem; overflow-wrap: break-word;">{{ $this->detailViewData['topic'] ?? '-' }}</div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.topic_en') }}</div>
                    <div style="font-size: 0.9rem; margin-top: 0.15rem; overflow-wrap: break-word;">{{ $this->detailViewData['topic_en'] ?? '-' }}</div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.submission_date') }}</div>
                    <div style="font-size: 0.9rem; margin-top: 0.15rem;">{{ $this->detailViewData['submission_date'] ?? '-' }}</div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.status') }}</div>
                    <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap; margin-top: 0.25rem;">
                        <x-filament::badge :color="$this->detailViewData['status_color'] ?? 'gray'">
                            {{ $this->detailViewData['status_label'] ?? '-' }}
                        </x-filament::badge>
                        @if (! empty($this->detailViewData['is_rule_changed']))
                            <x-filament::badge color="warning">
                                {{ __('academic.final_theses.rule_changed_badge') }}
                            </x-filament::badge>
                        @endif
                    </div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.start_date') }}</div>
                    <div style="font-size: 0.9rem; margin-top: 0.15rem;">{{ $this->detailViewData['start_date'] ?? '-' }}</div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.end_date') }}</div>
                    <div style="font-size: 0.9rem; margin-top: 0.15rem;">{{ $this->detailViewData['end_date'] ?? '-' }}</div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.sk_date') }}</div>
                    <div style="font-size: 0.9rem; margin-top: 0.15rem;">{{ $this->detailViewData['sk_date'] ?? '-' }}</div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.sk_number') }}</div>
                    <div style="font-size: 0.9rem; margin-top: 0.15rem; overflow-wrap: break-word;">{{ $this->detailViewData['sk_number'] ?? '-' }}</div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.start_period') }}</div>
                    <div style="font-size: 0.9rem; margin-top: 0.15rem;">{{ $this->detailViewData['start_period'] ?? '-' }}</div>
                </div>

                <div style="min-width: 0;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.end_period') }}</div>
                    <div style="font-size: 0.9rem; margin-top: 0.15rem;">{{ $this->detailViewData['end_period'] ?? '-' }}</div>
                </div>

                <div style="grid-column: 1 / -1; min-width: 0; padding-top: 0.5rem; border-top: 1px solid rgba(148, 163, 184, 0.22);">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.fields.abstract') }}</div>
                    <div style="font-size: 0.9rem; margin-top: 0.25rem; white-space: pre-line; overflow-wrap: break-word;">{{ $this->detailViewData['abstract'] ?? '-' }}</div>
                </div>

                <div style="grid-column: 1 / -1; min-width: 0; padding-top: 0.5rem; border-top: 1px solid rgba(148, 163, 184, 0.22);">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72; margin-bottom: 0.35rem;">
                        {{ __('academic.final_theses.fields.final_file_skripsi') }}
                    </div>

                    @if (! empty($this->detailViewData['has_final_file']))
                        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                            <a
                                href="{{ $this->detailViewData['final_file_url'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                style="color: #0284C7; font-size: 0.875rem; font-weight: 600; text-decoration: underline; overflow-wrap: anywhere;"
                            >
                                {{ $this->detailViewData['final_file_name'] }}
                            </a>

                            @if ($this->canManage())
                                <x-filament::button
                                    type="button"
                                    size="xs"
                                    color="danger"
                                    icon="heroicon-o-trash"
                                    wire:click="mountAction('deleteFinalFile')"
                                >
                                    {{ __('academic.final_theses.actions.delete_file') }}
                                </x-filament::button>
                            @endif
                        </div>
                    @else
                        <span style="font-size: 0.875rem; opacity: 0.65;">-</span>
                    @endif
                </div>
            </div>
        </x-filament::section>

        <x-filament::section :heading="__('academic.final_theses.sections.supervisors')" style="min-width: 0; width: 100%; max-width: 100%;">
            <div class="fi-ta-ctn">
                <div class="fi-ta-main">
                    <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                        <table class="fi-ta-table siakad-ta-table" style="min-width: 38rem; width: 100%;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell" style="width: 10rem;">
                                        {{ __('academic.final_theses.supervisors.columns.role') }}
                                    </th>
                                    <th class="fi-ta-header-cell">
                                        {{ __('academic.final_theses.supervisors.columns.lecturer_name') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 12rem;">
                                        {{ __('academic.final_theses.supervisors.columns.nip') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 14rem;">
                                        {{ __('academic.final_theses.supervisors.columns.supervision_list') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->supervisorSlots as $slot)
                                    <tr class="fi-ta-row">
                                        <td style="font-weight: 600; white-space: nowrap;">
                                            {{ $slot['role_label'] }}
                                        </td>
                                        <td>
                                            @if ($slot['has_lecturer'])
                                                <span style="font-weight: 500;">{{ $slot['lecturer_name'] }}</span>
                                            @else
                                                <span style="opacity: 0.58; font-style: italic;">{{ $slot['lecturer_name'] }}</span>
                                            @endif
                                        </td>
                                        <td style="font-variant-numeric: tabular-nums; white-space: nowrap;">
                                            @if ($slot['has_nip'])
                                                {{ $slot['nip'] }}
                                            @else
                                                <span style="opacity: 0.58; font-style: italic;">{{ $slot['nip'] }}</span>
                                            @endif
                                        </td>
                                        <td style="white-space: nowrap;">
                                            @if ($slot['has_lecturer'] && $slot['employee_id'] !== null)
                                                <x-filament::button
                                                    type="button"
                                                    size="xs"
                                                    color="info"
                                                    icon="heroicon-o-list-bullet"
                                                    wire:click="mountAction('viewAdvisees', { employee_id: {{ $slot['employee_id'] }} })"
                                                >
                                                    {{ __('academic.final_theses.actions.view_advisees') }}
                                                </x-filament::button>
                                            @else
                                                <span style="opacity: 0.58; font-style: italic; font-size: 0.8125rem;">
                                                    {{ __('academic.final_theses.supervisors.no_advisees') }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
