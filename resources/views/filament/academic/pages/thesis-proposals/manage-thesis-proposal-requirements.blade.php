<!-- Logic-free Syarat Ujian Proposal sub-navigation page (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.thesis-proposal-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        @forelse ($this->requirementGroups as $group)
            <x-filament::section :heading="$group['stage_name']" style="min-width: 0; width: 100%; max-width: 100%;">
                <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); background: rgba(148, 163, 184, 0.08);">
                                <th style="padding: 0.65rem 0.75rem; text-align: center; width: 3.5rem; white-space: nowrap;">
                                    {{ __('academic.thesis_proposals.requirements.columns.no') }}
                                </th>
                                <th style="padding: 0.65rem 0.75rem; text-align: left; min-width: 16rem;">
                                    {{ __('academic.thesis_proposals.requirements.columns.name') }}
                                </th>
                                <th style="padding: 0.65rem 0.75rem; text-align: left; min-width: 10rem;">
                                    {{ __('academic.thesis_proposals.requirements.columns.description') }}
                                </th>
                                <th style="padding: 0.65rem 0.75rem; text-align: left; min-width: 13rem;">
                                    {{ __('academic.thesis_proposals.requirements.columns.file_or_link') }}
                                </th>
                                <th style="padding: 0.65rem 0.75rem; text-align: center; white-space: nowrap; min-width: 9rem;">
                                    {{ __('academic.thesis_proposals.requirements.columns.validated_at') }}
                                </th>
                                <th style="padding: 0.65rem 0.75rem; text-align: center; white-space: nowrap; width: 8rem;">
                                    <label style="display: inline-flex; align-items: center; gap: 0.45rem; cursor: pointer; font-weight: 600;">
                                        <x-filament::input.checkbox
                                            wire:click="toggleStageAll({{ $group['stage_id'] }})"
                                            :checked="! empty($group['all_validated'])"
                                            :disabled="! $this->canManage()"
                                            :aria-label="__('academic.thesis_proposals.requirements.columns.validate_all')"
                                        />
                                        <span>{{ __('academic.thesis_proposals.requirements.columns.validate_all') }}</span>
                                    </label>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($group['items'] as $item)
                                <tr wire:key="req-row-{{ $item['requirement_id'] }}" style="border-bottom: 1px solid rgba(148, 163, 184, 0.22);">
                                    <td style="padding: 0.65rem 0.75rem; text-align: center; font-variant-numeric: tabular-nums; vertical-align: top;">
                                        {{ $item['no'] }}
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; font-weight: 500; vertical-align: top;">
                                        {{ $item['name'] }}
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; opacity: 0.85; vertical-align: top;">
                                        {{ $item['description'] !== '' ? $item['description'] : '-' }}
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; vertical-align: top;">
                                        <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 0.35rem;">
                                            @if (! empty($item['file_url']))
                                                <a href="{{ $item['file_url'] }}" target="_blank" rel="noopener noreferrer" style="color: #0284C7; text-decoration: underline; font-size: 0.8rem; word-break: break-all;">
                                                    {{ $item['file_name'] ?? __('academic.thesis_proposals.requirements.actions.open_file') }}
                                                </a>
                                            @endif
                                            @if (! empty($item['link_url']))
                                                <a href="{{ $item['link_url'] }}" target="_blank" rel="noopener noreferrer" style="color: #0284C7; text-decoration: underline; font-size: 0.8rem; word-break: break-all;">
                                                    {{ __('academic.thesis_proposals.requirements.actions.open_link') }}
                                                </a>
                                            @endif
                                            @if ($this->canManage())
                                                <x-filament::button
                                                    size="xs"
                                                    color="info"
                                                    outlined
                                                    icon="heroicon-o-paper-clip"
                                                    wire:click="mountAction('uploadRequirement', { requirementId: {{ $item['requirement_id'] }} })"
                                                >
                                                    {{ __('academic.thesis_proposals.requirements.actions.upload_or_link') }}
                                                </x-filament::button>
                                            @endif
                                        </div>
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; text-align: center; white-space: nowrap; font-variant-numeric: tabular-nums; vertical-align: top;">
                                        {{ $item['validated_at_formatted'] }}
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; text-align: center; vertical-align: top;">
                                        <x-filament::input.checkbox
                                            wire:model.live="checks.{{ $item['requirement_id'] }}.is_validated"
                                            :disabled="! $this->canManage()"
                                            :aria-label="$item['name']"
                                        />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @empty
            <x-filament::section>
                <p style="margin: 0; font-size: 0.875rem; opacity: 0.75; text-align: center;">
                    {{ __('academic.thesis_proposals.requirements.empty_groups') }}
                </p>
            </x-filament::section>
        @endforelse
    </div>
</x-filament-panels::page>
