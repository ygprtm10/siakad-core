<x-filament-panels::page>
    <!-- Study Program Curriculum Course Equivalencies (Ekivalensi Mata Kuliah) workspace, logic-free Blade template -->
    <div style="display: grid; gap: 1.25rem;">
        <!-- Top Curriculum Summary Strip -->
        @include('filament.academic.components.curriculum-summary-strip', $this->getSummaryStripData())

        <!-- Filter & Action Bar: Dari Tahun Kurikulum + Edit-Mode Rekomendasi Button -->
        <x-filament::section compact>
            <div style="display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem;">
                <div style="flex: 1 1 18rem; max-width: 24rem;">
                    {{ $this->sourceYearFilterForm }}
                </div>

                @if ($this->isEditing && $this->canManage())
                    <div style="display: flex; align-items: center;">
                        <x-filament::button
                            type="button"
                            color="primary"
                            icon="heroicon-m-sparkles"
                            wire:click="applyRecommendations"
                            wire:loading.attr="disabled"
                            wire:target="applyRecommendations"
                        >
                            {{ __('academic.curriculum_management.study_program_curricula.equivalencies.actions.recommend') }}
                        </x-filament::button>
                    </div>
                @endif
            </div>
        </x-filament::section>

        <!-- Aktif / Nonaktif Tabs (visible in both View Mode and Edit Mode) -->
        <div>
            <x-filament::tabs>
                <x-filament::tabs.item
                    wire:key="equivalency-tab-active"
                    :active="$this->activeTab === 'active'"
                    :badge="$this->activeCount"
                    :badge-color="$this->activeTab === 'active' ? 'primary' : 'gray'"
                    wire:click="setActiveTab('active')"
                >
                    {{ __('academic.curriculum_management.study_program_curricula.tabs.active') }}
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    wire:key="equivalency-tab-inactive"
                    :active="$this->activeTab === 'inactive'"
                    :badge="$this->inactiveCount"
                    :badge-color="$this->activeTab === 'inactive' ? 'warning' : 'gray'"
                    wire:click="setActiveTab('inactive')"
                >
                    {{ __('academic.curriculum_management.study_program_curricula.tabs.inactive') }}
                </x-filament::tabs.item>
            </x-filament::tabs>
        </div>

        <!-- Subtle Info Note on Nonaktif Tab -->
        @if ($this->activeTab === 'inactive')
            <x-filament::section compact>
                <div style="display: flex; align-items: center; gap: 0.75rem; border-left: 3px solid #0891B2; padding-left: 0.875rem;">
                    <x-filament::icon
                        icon="heroicon-o-information-circle"
                        style="width: 1.25rem; height: 1.25rem; color: #0891B2; flex-shrink: 0;"
                    />
                    <span style="font-size: 0.875rem;">
                        {{ __('academic.curriculum_management.study_program_curricula.equivalencies.inactive_note') }}
                    </span>
                </div>
            </x-filament::section>
        @endif

        <!-- 2-Group Equivalency Table (View Mode vs Edit Mode) -->
        <x-filament::section
            compact
            wire:key="equivalency-table-{{ $this->isEditing ? 'edit' : 'view' }}-{{ $this->activeTab }}-{{ $this->selectedSourceYear }}"
        >
            @if (! $this->isEditing)
                <!-- View Mode: 6-Column 2-Group Read-Only Table -->
                <div style="overflow-x: auto;">
                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th
                                    class="fi-ta-header-cell"
                                    colspan="3"
                                    style="text-align: center; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 700; border-right: 1px solid rgba(128, 128, 128, 0.24);"
                                >
                                    {{ $this->getTargetGroupHeading() }}
                                </th>
                                <th
                                    class="fi-ta-header-cell"
                                    colspan="3"
                                    style="text-align: center; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 700;"
                                >
                                    {{ $this->getSourceGroupHeading() }}
                                </th>
                            </tr>
                            <tr style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                <th class="fi-ta-header-cell" style="width: 7.5rem; text-align: left; padding: 0.65rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.columns.code') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.columns.course_name') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 4.5rem; text-align: right; padding: 0.65rem 0.85rem; font-size: 0.8125rem; font-weight: 600; border-right: 1px solid rgba(128, 128, 128, 0.24);">
                                    {{ __('academic.curriculum_management.study_program_curricula.columns.credits') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 7.5rem; text-align: left; padding: 0.65rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.columns.code') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.columns.course_name') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 4.5rem; text-align: right; padding: 0.65rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.columns.credits') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->getCurrentViewRows() as $row)
                                <tr
                                    class="fi-ta-row"
                                    wire:key="view-row-{{ $this->activeTab }}-{{ $row['target_course_id'] }}-0"
                                    style="border-top: 1px solid rgba(128, 128, 128, 0.18);"
                                >
                                    <td
                                        rowspan="{{ $row['rowspan'] }}"
                                        style="vertical-align: top; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-weight: 600; white-space: nowrap;"
                                    >
                                        {{ $row['code'] }}
                                    </td>
                                    <td
                                        rowspan="{{ $row['rowspan'] }}"
                                        style="vertical-align: top; padding: 0.7rem 0.85rem; font-size: 0.875rem;"
                                    >
                                        {{ $row['name'] }}
                                    </td>
                                    <td
                                        rowspan="{{ $row['rowspan'] }}"
                                        style="vertical-align: top; text-align: right; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums; border-right: 1px solid rgba(128, 128, 128, 0.24);"
                                    >
                                        {{ $row['credits'] }}
                                    </td>
                                    <td style="vertical-align: top; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-weight: 600; white-space: nowrap;">
                                        {{ $row['first_equivalent']['code'] ?? '' }}
                                    </td>
                                    <td style="vertical-align: top; padding: 0.7rem 0.85rem; font-size: 0.875rem;">
                                        {{ $row['first_equivalent']['name'] ?? '' }}
                                    </td>
                                    <td style="vertical-align: top; text-align: right; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                        {{ $row['first_equivalent']['credits'] ?? '' }}
                                    </td>
                                </tr>

                                @foreach ($row['extra_equivalents'] as $extraEquivalent)
                                    <tr
                                        class="fi-ta-row"
                                        wire:key="view-row-{{ $this->activeTab }}-{{ $row['target_course_id'] }}-{{ $loop->iteration }}"
                                        style="border-top: 1px dashed rgba(128, 128, 128, 0.16);"
                                    >
                                        <td style="vertical-align: top; padding: 0.65rem 0.85rem; font-size: 0.875rem; font-weight: 600; white-space: nowrap;">
                                            {{ $extraEquivalent['code'] }}
                                        </td>
                                        <td style="vertical-align: top; padding: 0.65rem 0.85rem; font-size: 0.875rem;">
                                            {{ $extraEquivalent['name'] }}
                                        </td>
                                        <td style="vertical-align: top; text-align: right; padding: 0.65rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $extraEquivalent['credits'] }}
                                        </td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                    <td colspan="6" style="padding: 1.75rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.72;">
                                        {{ $this->getCurrentEmptyMessage() }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <!-- Edit Mode: 5-Column 2-Group Editable Table with Dynamic Multi-Select Slots -->
                <form wire:submit="saveEquivalencies">
                    <div style="overflow-x: auto;">
                        <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th
                                        class="fi-ta-header-cell"
                                        colspan="3"
                                        style="text-align: center; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 700; border-right: 1px solid rgba(128, 128, 128, 0.24);"
                                    >
                                        {{ $this->getTargetGroupHeading() }}
                                    </th>
                                    <th
                                        class="fi-ta-header-cell"
                                        colspan="2"
                                        style="text-align: center; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 700;"
                                    >
                                        {{ $this->getSourceGroupHeading() }}
                                    </th>
                                </tr>
                                <tr style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                    <th class="fi-ta-header-cell" style="width: 7.5rem; text-align: left; padding: 0.65rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.columns.code') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.columns.course_name') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 4.5rem; text-align: right; padding: 0.65rem 0.85rem; font-size: 0.8125rem; font-weight: 600; border-right: 1px solid rgba(128, 128, 128, 0.24);">
                                        {{ __('academic.curriculum_management.study_program_curricula.columns.credits') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="min-width: 18rem; text-align: left; padding: 0.65rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.columns.course_name') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 4.5rem; text-align: center; padding: 0.65rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.columns.actions') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($this->getCurrentEditRows() as $row)
                                    <tr
                                        class="fi-ta-row"
                                        wire:key="edit-row-{{ $this->activeTab }}-{{ $row['target_course_id'] }}-0"
                                        style="border-top: 1px solid rgba(128, 128, 128, 0.18);"
                                    >
                                        <td
                                            rowspan="{{ $row['rowspan'] }}"
                                            style="vertical-align: top; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-weight: 600; white-space: nowrap;"
                                        >
                                            {{ $row['code'] }}
                                        </td>
                                        <td
                                            rowspan="{{ $row['rowspan'] }}"
                                            style="vertical-align: top; padding: 0.7rem 0.85rem; font-size: 0.875rem;"
                                        >
                                            {{ $row['name'] }}
                                        </td>
                                        <td
                                            rowspan="{{ $row['rowspan'] }}"
                                            style="vertical-align: top; text-align: right; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums; border-right: 1px solid rgba(128, 128, 128, 0.24);"
                                        >
                                            {{ $row['credits'] }}
                                        </td>
                                        <td style="vertical-align: middle; padding: 0.55rem 0.85rem;">
                                            <x-filament::input.wrapper>
                                                <x-filament::input.select
                                                    wire:key="edit-select-{{ $row['target_course_id'] }}-0"
                                                    wire:model="editMappings.{{ $row['target_course_id'] }}.0"
                                                    aria-label="{{ $row['code'] }} - {{ $row['name'] }}"
                                                >
                                                    <option value="">
                                                        {{ __('academic.curriculum_management.study_program_curricula.equivalencies.placeholders.select_source_course') }}
                                                    </option>
                                                    @foreach ($this->sourceCourseOptions as $sourceCourseId => $sourceCourseLabel)
                                                        <option value="{{ $sourceCourseId }}">{{ $sourceCourseLabel }}</option>
                                                    @endforeach
                                                </x-filament::input.select>
                                            </x-filament::input.wrapper>
                                        </td>
                                        <td style="vertical-align: middle; text-align: center; padding: 0.55rem 0.75rem;">
                                            <x-filament::icon-button
                                                type="button"
                                                icon="heroicon-m-plus"
                                                color="success"
                                                size="sm"
                                                :label="__('academic.curriculum_management.study_program_curricula.actions.add')"
                                                :tooltip="__('academic.curriculum_management.study_program_curricula.equivalencies.actions.add_slot')"
                                                wire:click="addMappingSlot({{ $row['target_course_id'] }})"
                                            />
                                        </td>
                                    </tr>

                                    @foreach ($row['extra_slots'] as $slot)
                                        <tr
                                            class="fi-ta-row"
                                            wire:key="edit-row-{{ $this->activeTab }}-{{ $row['target_course_id'] }}-{{ $slot['index'] }}"
                                            style="border-top: 1px dashed rgba(128, 128, 128, 0.16);"
                                        >
                                            <td style="vertical-align: middle; padding: 0.5rem 0.85rem;">
                                                <x-filament::input.wrapper>
                                                    <x-filament::input.select
                                                        wire:key="edit-select-{{ $row['target_course_id'] }}-{{ $slot['index'] }}"
                                                        wire:model="editMappings.{{ $row['target_course_id'] }}.{{ $slot['index'] }}"
                                                        aria-label="{{ $row['code'] }} - {{ $row['name'] }} ({{ $slot['index'] + 1 }})"
                                                    >
                                                        <option value="">
                                                            {{ __('academic.curriculum_management.study_program_curricula.equivalencies.placeholders.select_source_course') }}
                                                        </option>
                                                        @foreach ($this->sourceCourseOptions as $sourceCourseId => $sourceCourseLabel)
                                                            <option value="{{ $sourceCourseId }}">{{ $sourceCourseLabel }}</option>
                                                        @endforeach
                                                    </x-filament::input.select>
                                                </x-filament::input.wrapper>
                                            </td>
                                            <td style="vertical-align: middle; text-align: center; padding: 0.5rem 0.75rem;">
                                                <x-filament::icon-button
                                                    type="button"
                                                    icon="heroicon-o-trash"
                                                    color="danger"
                                                    size="sm"
                                                    :label="__('academic.curriculum_management.study_program_curricula.actions.delete')"
                                                    :tooltip="__('academic.curriculum_management.study_program_curricula.equivalencies.actions.remove_slot')"
                                                    wire:click="removeMappingSlot({{ $row['target_course_id'] }}, {{ $slot['index'] }})"
                                                />
                                            </td>
                                        </tr>
                                    @endforeach
                                @empty
                                    <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                        <td colspan="5" style="padding: 1.75rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.72;">
                                            {{ $this->getCurrentEmptyMessage() }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </form>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
