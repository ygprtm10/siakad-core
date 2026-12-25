<!-- Logic-free Berhenti Studi (Riwayat Berhenti Studi Mahasiswa) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Red Dismissible Alert Banner When Student Is Ineligible -->
        @if (! ($this->eligibility['eligible'] ?? false) && $this->showIneligibleBanner)
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; border-radius: 0.5rem; border: 1px solid rgba(220, 38, 38, 0.45); background: rgba(239, 68, 68, 0.12); padding: 0.85rem 1.1rem; color: #991B1B; font-size: 0.875rem; font-weight: 500; min-width: 0; width: 100%; box-sizing: border-box;">
                <span>{{ $this->eligibility['reason'] ?? __('academic.student_study_leaves.ineligible_banner') }}</span>
                <button
                    type="button"
                    wire:click="dismissIneligibleBanner"
                    style="background: transparent; border: none; color: #991B1B; font-weight: 700; font-size: 1rem; cursor: pointer; padding: 0.1rem 0.35rem; line-height: 1;"
                    aria-label="{{ __('academic.student_study_leaves.actions.dismiss') }}"
                >
                    &times;
                </button>
            </div>
        @endif

        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- Study Leave History Table (Overflow-Safe) -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem; min-width: 860px;">
                    <thead>
                        <tr style="background: #0E4D82; color: #FFFFFF;">
                            <th style="padding: 0.65rem 0.65rem; border: 1px solid #0C3E69; text-align: center; width: 3.25rem; font-weight: 600;">{{ __('academic.student_study_leaves.columns.no') }}</th>
                            <th style="padding: 0.65rem 0.65rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_study_leaves.columns.period') }}</th>
                            <th style="padding: 0.65rem 0.65rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_study_leaves.columns.requested_status') }}</th>
                            <th style="padding: 0.65rem 0.65rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_study_leaves.columns.academic_status') }}</th>
                            <th style="padding: 0.65rem 0.65rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_study_leaves.columns.requested_at') }}</th>
                            <th style="padding: 0.65rem 0.65rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_study_leaves.columns.status') }}</th>
                            <th style="padding: 0.65rem 0.65rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_study_leaves.columns.cancelled') }}</th>
                            <th style="padding: 0.65rem 0.65rem; border: 1px solid #0C3E69; text-align: center; width: 13rem; font-weight: 600;">{{ __('academic.student_study_leaves.columns.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->studyLeavesViewData['rows'] ?? [] as $row)
                            <tr wire:key="leave-row-{{ $row['id'] }}">
                                <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['no'] }}</td>
                                <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; white-space: nowrap;">{{ $row['period_name'] }}</td>
                                <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7;">
                                    <div style="font-weight: 600;">{{ $row['requested_status_label'] }}</div>
                                    @if (filled($row['reason']))
                                        <div style="font-size: 0.78rem; opacity: 0.78; margin-top: 0.15rem;">{{ $row['reason'] }}</div>
                                    @endif
                                </td>
                                <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; white-space: nowrap;">{{ $row['current_academic_status_label'] }}</td>
                                <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; text-align: center; white-space: nowrap;">{{ $row['requested_at_display'] }}</td>
                                <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; text-align: center; white-space: nowrap;">
                                    <x-filament::badge :color="$row['approval_status_color']">
                                        {{ $row['approval_status_label'] }}
                                    </x-filament::badge>
                                </td>
                                <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; text-align: center;">
                                    @if ($row['is_cancelled'])
                                        <x-filament::badge color="danger">{{ __('academic.student_study_leaves.status.yes') }}</x-filament::badge>
                                    @else
                                        <x-filament::badge color="gray">{{ __('academic.student_study_leaves.status.no') }}</x-filament::badge>
                                    @endif
                                </td>
                                <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; text-align: center; white-space: nowrap;">
                                    @if ($row['can_decide'])
                                        <div style="display: inline-flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; justify-content: center;">
                                            <x-filament::button
                                                size="xs"
                                                color="success"
                                                wire:click="approveLeave({{ $row['id'] }})"
                                                type="button"
                                            >
                                                {{ __('academic.student_study_leaves.actions.approve') }}
                                            </x-filament::button>
                                            <x-filament::button
                                                size="xs"
                                                color="danger"
                                                wire:click="rejectLeave({{ $row['id'] }})"
                                                type="button"
                                            >
                                                {{ __('academic.student_study_leaves.actions.reject') }}
                                            </x-filament::button>
                                            <x-filament::button
                                                size="xs"
                                                color="gray"
                                                wire:click="cancelLeave({{ $row['id'] }})"
                                                type="button"
                                            >
                                                {{ __('academic.student_study_leaves.actions.cancel_request') }}
                                            </x-filament::button>
                                        </div>
                                    @elseif (! empty($row['attachment_url']))
                                        <x-filament::button
                                            tag="a"
                                            :href="$row['attachment_url']"
                                            target="_blank"
                                            size="xs"
                                            color="info"
                                            icon="heroicon-m-paper-clip"
                                        >
                                            {{ __('academic.student_study_leaves.actions.view_attachment') }}
                                        </x-filament::button>
                                    @else
                                        <span style="opacity: 0.6;">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="padding: 1.25rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; opacity: 0.72;">
                                    {{ __('academic.student_study_leaves.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <!-- Bottom Guidance Note Linking to Status Semester -->
        <div style="font-size: 0.85rem; opacity: 0.88;">
            {{ __('academic.student_study_leaves.footer_note_prefix') }}
            <a
                href="{{ $this->semesterStatusUrl }}"
                style="font-weight: 700; color: #0284C7; text-decoration: underline;"
            >
                {{ __('academic.student_study_leaves.footer_note_link') }}
            </a>
        </div>
    </div>
</x-filament-panels::page>
