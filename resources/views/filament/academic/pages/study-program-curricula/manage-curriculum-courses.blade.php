<x-filament-panels::page>
    <!-- Study Program Curriculum Courses (Mata Kuliah Kurikulum) workspace -->
    <div style="display: grid; gap: 1.25rem;">
        <!-- Top Summary Strip -->
        @include('filament.academic.components.curriculum-summary-strip', $this->getSummaryStripData())

        <!-- Inline Quick-Add Bar (normal mode only) -->
        @if (! $this->isDeactivating && $this->canManage())
            <x-filament::section compact>
                <form wire:submit="quickAddCourse" style="display: grid; gap: 1rem;">
                    {{ $this->quickAddForm }}

                    <div style="display: flex; justify-content: flex-end;">
                        <x-filament::button
                            type="submit"
                            color="success"
                            icon="heroicon-m-plus"
                            wire:loading.attr="disabled"
                            wire:target="quickAddCourse"
                        >
                            {{ __('academic.curriculum_management.study_program_curricula.actions.add') }}
                        </x-filament::button>
                    </div>
                </form>
            </x-filament::section>
        @endif

        <!-- Bulk Deactivation Native Filament 5 Warning Callout -->
        @if ($this->isDeactivating)
            <x-filament::callout
                color="warning"
                icon="heroicon-o-information-circle"
                :description="__('academic.curriculum_management.study_program_curricula.deactivation.callout')"
            />
        @endif

        <!-- Aktif / Nonaktif Tabs with live count badges (normal mode only) -->
        @if (! $this->isDeactivating)
            <div>
                <x-filament::tabs>
                    <x-filament::tabs.item
                        wire:key="curriculum-tab-active"
                        :active="$this->activeTab === 'active'"
                        :badge="$this->activeCount"
                        :badge-color="$this->activeTab === 'active' ? 'primary' : 'gray'"
                        wire:click="setActiveTab('active')"
                    >
                        {{ __('academic.curriculum_management.study_program_curricula.tabs.active') }}
                    </x-filament::tabs.item>

                    <x-filament::tabs.item
                        wire:key="curriculum-tab-inactive"
                        :active="$this->activeTab === 'inactive'"
                        :badge="$this->inactiveCount"
                        :badge-color="$this->activeTab === 'inactive' ? 'warning' : 'gray'"
                        wire:click="setActiveTab('inactive')"
                    >
                        {{ __('academic.curriculum_management.study_program_curricula.tabs.inactive') }}
                    </x-filament::tabs.item>
                </x-filament::tabs>
            </div>
        @endif

        <!-- Tab 1: Active Courses (or Deactivation Selection View) grouped by Semester 1-8 -->
        @if ($this->isDeactivating || $this->activeTab === 'active')
            @if ($this->isDeactivating && count($this->semesterGroups) === 0)
                <x-filament::section compact>
                    <div style="text-align: center; padding: 1.5rem 1rem; font-size: 0.875rem; opacity: 0.72;">
                        {{ __('academic.curriculum_management.study_program_curricula.empty.no_active_courses') }}
                    </div>
                </x-filament::section>
            @else
                <div style="display: grid; gap: 1rem;">
                    @foreach ($this->semesterGroups as $group)
                        <x-filament::section compact wire:key="semester-group-{{ $group['semester'] }}">
                            <x-slot name="heading">
                                {{ $group['heading'] }}
                            </x-slot>

                            @if (! $group['has_courses'])
                                <div style="padding: 1rem 0.75rem; text-align: center; font-size: 0.875rem; opacity: 0.68; border: 1px dashed rgba(128, 128, 128, 0.28); border-radius: 0.5rem;">
                                    {{ __('academic.curriculum_management.study_program_curricula.empty.semester') }}
                                </div>
                            @else
                                <div style="overflow-x: auto;">
                                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                                        <thead>
                                            <tr>
                                                @if ($this->isDeactivating)
                                                    <th class="fi-ta-header-cell" style="width: 3rem; text-align: center; padding: 0.65rem 0.75rem;">
                                                        <x-filament::input.checkbox
                                                            wire:click="toggleSemesterSelection({{ $group['semester'] }})"
                                                            :checked="$this->isSemesterFullySelected($group['semester'])"
                                                            :aria-label="__('academic.curriculum_management.study_program_curricula.deactivation.select_semester', ['semester' => $group['semester']])"
                                                        />
                                                    </th>
                                                @endif
                                                <th class="fi-ta-header-cell" style="width: 3.5rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                                    {{ __('academic.curriculum_management.study_program_curricula.columns.no') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 8rem; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                                    {{ __('academic.curriculum_management.study_program_curricula.columns.code') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                                    {{ __('academic.curriculum_management.study_program_curricula.columns.course_name') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 5rem; text-align: right; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                                    {{ __('academic.curriculum_management.study_program_curricula.columns.credits') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="min-width: 7.5rem; white-space: nowrap; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                                    {{ __('academic.curriculum_management.study_program_curricula.columns.status') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                                    {{ __('academic.curriculum_management.study_program_curricula.columns.min_grade') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 10rem; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                                    {{ __('academic.curriculum_management.study_program_curricula.columns.prerequisites') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 12rem; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                                    {{ __('academic.curriculum_management.study_program_curricula.columns.concentration') }}
                                                </th>
                                                @if (! $this->isDeactivating)
                                                    <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                                        {{ __('academic.curriculum_management.study_program_curricula.columns.actions') }}
                                                    </th>
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($group['rows'] as $row)
                                                <tr class="fi-ta-row" wire:key="active-course-{{ $row['id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                                    @if ($this->isDeactivating)
                                                        <td style="text-align: center; padding: 0.65rem 0.75rem;">
                                                            <x-filament::input.checkbox
                                                                wire:model.live="selectedDeactivateIds"
                                                                value="{{ $row['id'] }}"
                                                                :aria-label="$row['code'] . ' - ' . $row['name']"
                                                            />
                                                        </td>
                                                    @endif
                                                    <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                                        {{ $row['no'] }}
                                                    </td>
                                                    <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600; white-space: nowrap;">
                                                        {{ $row['code'] }}
                                                    </td>
                                                    <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                                        {{ $row['name'] }}
                                                    </td>
                                                    <td style="text-align: right; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                                        {{ $row['credits_display'] }}
                                                    </td>
                                                    <td style="text-align: center; padding: 0.65rem 0.75rem; white-space: nowrap; min-width: 7.5rem;">
                                                        <x-filament::badge
                                                            :color="$row['is_mandatory'] ? 'info' : 'warning'"
                                                            style="width: max-content; min-width: max-content; max-width: none; white-space: nowrap;"
                                                        >
                                                            {{ $row['status_label'] }}
                                                        </x-filament::badge>
                                                    </td>
                                                    <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                                        {{ $row['min_grade'] }}
                                                    </td>
                                                    <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                                        {{ $row['prerequisites_display'] }}
                                                    </td>
                                                    <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                                        {{ $row['concentration_display'] }}
                                                    </td>
                                                    @if (! $this->isDeactivating)
                                                        <td style="text-align: center; padding: 0.65rem 0.75rem; white-space: nowrap;">
                                                            <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                                                <x-filament::button
                                                                    tag="a"
                                                                    :href="$row['detail_url']"
                                                                    icon="heroicon-o-eye"
                                                                    color="info"
                                                                    size="sm"
                                                                    :tooltip="__('academic.curriculum_management.study_program_curricula.actions.view')"
                                                                    label-sr-only
                                                                >
                                                                    {{ __('academic.curriculum_management.study_program_curricula.actions.view') }}
                                                                </x-filament::button>
                                                                @if ($this->canManage())
                                                                    <x-filament::button
                                                                        type="button"
                                                                        icon="heroicon-o-trash"
                                                                        color="danger"
                                                                        size="sm"
                                                                        :tooltip="__('academic.curriculum_management.study_program_curricula.actions.delete')"
                                                                        label-sr-only
                                                                        wire:click="mountAction('deleteCourse', { item_id: {{ $row['id'] }} })"
                                                                    >
                                                                        {{ __('academic.curriculum_management.study_program_curricula.actions.delete') }}
                                                                    </x-filament::button>
                                                                @endif
                                                            </div>
                                                        </td>
                                                    @endif
                                                </tr>
                                            @endforeach

                                            <!-- Bold Per-Semester Total SKS Footer Row -->
                                            <tr style="border-top: 2px solid rgba(128, 128, 128, 0.28); font-weight: 700;">
                                                <td colspan="{{ $this->isDeactivating ? 4 : 3 }}" style="text-align: right; padding: 0.75rem; font-size: 0.875rem;">
                                                    {{ __('academic.curriculum_management.study_program_curricula.labels.total_sks') }}
                                                </td>
                                                <td style="text-align: right; padding: 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                                    {{ $group['total_credits_display'] }}
                                                </td>
                                                <td colspan="{{ $this->isDeactivating ? 4 : 5 }}" style="padding: 0.75rem;"></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </x-filament::section>
                    @endforeach
                </div>
            @endif
        @else
            <!-- Tab 2: Deactivated Courses (Nonaktif) -->
            <x-filament::section compact>
                @if (count($this->inactiveRows) === 0)
                    <div style="padding: 1.75rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.72; border: 1px dashed rgba(128, 128, 128, 0.28); border-radius: 0.5rem;">
                        {{ __('academic.curriculum_management.study_program_curricula.empty.inactive') }}
                    </div>
                @else
                    <div style="overflow-x: auto;">
                        <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell" style="width: 3.5rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.columns.no') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 6rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.columns.semester') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 8rem; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.columns.code') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.columns.course_name') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 5rem; text-align: right; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.columns.credits') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="min-width: 7.5rem; white-space: nowrap; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.columns.status') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.columns.min_grade') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 11rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.columns.actions') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->inactiveRows as $row)
                                    <tr class="fi-ta-row" wire:key="inactive-course-{{ $row['id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                        <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                            {{ $row['no'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                            {{ $row['semester'] }}
                                        </td>
                                        <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600; white-space: nowrap;">
                                            {{ $row['code'] }}
                                        </td>
                                        <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                            {{ $row['name'] }}
                                        </td>
                                        <td style="text-align: right; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['credits_display'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem; white-space: nowrap; min-width: 7.5rem;">
                                            <x-filament::badge
                                                :color="$row['is_mandatory'] ? 'info' : 'warning'"
                                                style="width: max-content; min-width: max-content; max-width: none; white-space: nowrap;"
                                            >
                                                {{ $row['status_label'] }}
                                            </x-filament::badge>
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                            {{ $row['min_grade'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem; white-space: nowrap;">
                                            <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                                @if ($this->canManage())
                                                    <x-filament::button
                                                        type="button"
                                                        color="success"
                                                        size="sm"
                                                        icon="heroicon-m-check-circle"
                                                        :tooltip="__('academic.curriculum_management.study_program_curricula.actions.reactivate')"
                                                        label-sr-only
                                                        wire:click="reactivateCourse({{ $row['id'] }})"
                                                    >
                                                        {{ __('academic.curriculum_management.study_program_curricula.actions.reactivate') }}
                                                    </x-filament::button>
                                                @endif
                                                <x-filament::button
                                                    tag="a"
                                                    :href="$row['detail_url']"
                                                    icon="heroicon-o-eye"
                                                    color="info"
                                                    size="sm"
                                                    :tooltip="__('academic.curriculum_management.study_program_curricula.actions.view')"
                                                    label-sr-only
                                                >
                                                    {{ __('academic.curriculum_management.study_program_curricula.actions.view') }}
                                                </x-filament::button>
                                                @if ($this->canManage())
                                                    <x-filament::button
                                                        type="button"
                                                        icon="heroicon-o-trash"
                                                        color="danger"
                                                        size="sm"
                                                        :tooltip="__('academic.curriculum_management.study_program_curricula.actions.delete')"
                                                        label-sr-only
                                                        wire:click="mountAction('deleteCourse', { item_id: {{ $row['id'] }} })"
                                                    >
                                                        {{ __('academic.curriculum_management.study_program_curricula.actions.delete') }}
                                                    </x-filament::button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
