<!-- Logic-free Syarat Ujian Proposal sub-navigation page (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.thesis-proposal-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        @forelse ($this->requirementGroups as $group)
            <div class="fi-ta-ctn fi-ta-ctn-with-header">
                <div class="fi-ta-main">
                    <div class="fi-ta-header">
                        <h3 class="fi-ta-header-heading">{{ $group['stage_name'] }}</h3>
                    </div>
                    <div class="fi-ta-content-ctn">
                        <table class="fi-ta-table siakad-ta-table">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 3.5rem;">
                                        {{ __('academic.thesis_proposals.requirements.columns.no') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="min-width: 16rem;">
                                        {{ __('academic.thesis_proposals.requirements.columns.name') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="min-width: 10rem;">
                                        {{ __('academic.thesis_proposals.requirements.columns.description') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="min-width: 13rem;">
                                        {{ __('academic.thesis_proposals.requirements.columns.file_or_link') }}
                                    </th>
                                    <th class="fi-ta-header-cell fi-align-center" style="min-width: 9rem;">
                                        {{ __('academic.thesis_proposals.requirements.columns.validated_at') }}
                                    </th>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 8rem;">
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
                                    <tr class="fi-ta-row" wire:key="req-row-{{ $item['requirement_id'] }}">
                                        <td style="text-align: center; font-variant-numeric: tabular-nums; vertical-align: top;">
                                            {{ $item['no'] }}
                                        </td>
                                        <td style="font-weight: 500; white-space: normal; vertical-align: top;">
                                            {{ $item['name'] }}
                                        </td>
                                        <td style="opacity: 0.85; white-space: normal; vertical-align: top;">
                                            {{ $item['description'] !== '' ? $item['description'] : '-' }}
                                        </td>
                                        <td style="vertical-align: top;">
                                            <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 0.35rem;">
                                                @if (! empty($item['file_url']))
                                                    <a href="{{ $item['file_url'] }}" target="_blank" rel="noopener noreferrer" class="fi-link" style="text-decoration: underline; font-size: 0.8rem; word-break: break-all;">
                                                        {{ $item['file_name'] ?? __('academic.thesis_proposals.requirements.actions.open_file') }}
                                                    </a>
                                                @endif
                                                @if (! empty($item['link_url']))
                                                    <a href="{{ $item['link_url'] }}" target="_blank" rel="noopener noreferrer" class="fi-link" style="text-decoration: underline; font-size: 0.8rem; word-break: break-all;">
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
                                        <td style="text-align: center; white-space: nowrap; font-variant-numeric: tabular-nums; vertical-align: top;">
                                            {{ $item['validated_at_formatted'] }}
                                        </td>
                                        <td style="text-align: center; vertical-align: top;">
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
                </div>
            </div>
        @empty
            <x-filament::callout
                color="info"
                icon="heroicon-o-information-circle"
                :description="__('academic.thesis_proposals.requirements.empty_groups')"
            />
        @endforelse
    </div>
</x-filament-panels::page>
