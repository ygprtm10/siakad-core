<x-filament-panels::page>
    <!-- Pemetaan CPL -> MK (CPL to Course Mapping Matrix) workspace, logic-free Blade template -->
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; width: 100%; max-width: 100%; min-width: 0;">
        <!-- Top Curriculum Summary Strip -->
        @include('filament.academic.components.curriculum-summary-strip', $this->getSummaryStripData())

        @if (count($this->cpls) === 0)
            <!-- Empty CPL Guard -->
            <div style="width: 100%; max-width: 100%; min-width: 0;">
                <x-filament::section compact>
                    <div style="padding: 2.25rem 1rem; text-align: center; display: grid; gap: 0.65rem; justify-items: center;">
                        <x-filament::icon
                            icon="heroicon-o-table-cells"
                            style="width: 2rem; height: 2rem; opacity: 0.45;"
                        />
                        <div style="font-size: 0.9375rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.outcome_management.mapping.empty.no_cpls_heading') }}
                        </div>
                        <div style="font-size: 0.84rem; opacity: 0.72; max-width: 34rem;">
                            {{ __('academic.curriculum_management.outcome_management.mapping.empty.no_cpls_description') }}
                        </div>
                        <div style="margin-top: 0.25rem;">
                            <x-filament::button
                                tag="a"
                                :href="$this->getManageCplsUrl()"
                                color="info"
                                icon="heroicon-o-check-badge"
                            >
                                {{ __('academic.curriculum_management.outcome_management.mapping.actions.go_to_cpl') }}
                            </x-filament::button>
                        </div>
                    </div>
                </x-filament::section>
            </div>
        @else
            <!-- Aktif / Nonaktif Tabs (visible in both View Mode and Edit Mode) -->
            <div style="width: 100%; max-width: 100%; min-width: 0;">
                <x-filament::tabs>
                    <x-filament::tabs.item
                        wire:key="cpl-mk-tab-active"
                        :active="$this->activeTab === 'active'"
                        :badge="count($this->activeCourses)"
                        :badge-color="$this->activeTab === 'active' ? 'primary' : 'gray'"
                        wire:click="setActiveTab('active')"
                    >
                        {{ __('academic.curriculum_management.outcome_management.mapping.tabs.active') }}
                    </x-filament::tabs.item>

                    <x-filament::tabs.item
                        wire:key="cpl-mk-tab-inactive"
                        :active="$this->activeTab === 'inactive'"
                        :badge="count($this->inactiveCourses)"
                        :badge-color="$this->activeTab === 'inactive' ? 'warning' : 'gray'"
                        wire:click="setActiveTab('inactive')"
                    >
                        {{ __('academic.curriculum_management.outcome_management.mapping.tabs.inactive') }}
                    </x-filament::tabs.item>
                </x-filament::tabs>
            </div>

            <!-- Read-Only Info Note on Nonaktif Tab -->
            @if ($this->activeTab === 'inactive')
                <div style="width: 100%; max-width: 100%; min-width: 0;">
                    <x-filament::section compact>
                        <div style="display: flex; align-items: center; gap: 0.75rem; border-left: 3px solid #0891B2; padding-left: 0.875rem;">
                            <x-filament::icon
                                icon="heroicon-o-information-circle"
                                style="width: 1.25rem; height: 1.25rem; color: #0891B2; flex-shrink: 0;"
                            />
                            <span style="font-size: 0.875rem;">
                                {{ __('academic.curriculum_management.outcome_management.mapping.inactive_note') }}
                            </span>
                        </div>
                    </x-filament::section>
                </div>
            @endif

            <!-- Matrix Card -->
            <div style="width: 100%; max-width: 100%; min-width: 0;">
                <x-filament::section
                    compact
                    wire:key="cpl-mk-matrix-{{ $this->isEditing ? 'edit' : 'view' }}-{{ $this->activeTab }}"
                >
                    <div style="width: 100%; max-width: 100%; min-width: 0; overflow-x: auto;">
                        <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th
                                        class="fi-ta-header-cell"
                                        rowspan="2"
                                        style="width: 78px; text-align: center; padding: 0.7rem 0.65rem; font-size: 0.8125rem; font-weight: 600; vertical-align: middle; border-right: 1px solid rgba(128, 128, 128, 0.22);"
                                    >
                                        {{ __('academic.curriculum_management.outcome_management.mapping.columns.semester') }}
                                    </th>
                                    <th
                                        class="fi-ta-header-cell"
                                        rowspan="2"
                                        style="min-width: 240px; text-align: left; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600; vertical-align: middle; border-right: 1px solid rgba(128, 128, 128, 0.22);"
                                    >
                                        {{ __('academic.curriculum_management.outcome_management.mapping.columns.course') }}
                                    </th>
                                    <th
                                        class="fi-ta-header-cell"
                                        colspan="{{ count($this->cpls) }}"
                                        style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 700;"
                                    >
                                        {{ __('academic.curriculum_management.outcome_management.mapping.columns.mapping_group') }}
                                    </th>
                                </tr>
                                <tr style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                    @foreach ($this->cpls as $cpl)
                                        <th
                                            class="fi-ta-header-cell"
                                            title="{{ $cpl['description_id'] }}"
                                            style="min-width: 78px; text-align: center; padding: 0.55rem 0.5rem; font-size: 0.8rem; font-weight: 600; white-space: nowrap; cursor: help;"
                                        >
                                            {{ $cpl['code'] }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>

                            <tbody>
                                @if ($this->activeTab === 'active')
                                    <!-- Unmapped CPL Amber Warning Row (Aktif tab, View Mode only) -->
                                    @if (! $this->isEditing && $this->hasUnmappedCpl)
                                        <tr style="border-top: 1px solid rgba(217, 119, 6, 0.28); background-color: rgba(245, 158, 11, 0.10);">
                                            <td
                                                colspan="2"
                                                style="padding: 0.65rem 0.85rem; font-size: 0.825rem; font-weight: 600; color: #B45309; border-right: 1px solid rgba(128, 128, 128, 0.18);"
                                            >
                                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                                    <x-filament::icon
                                                        icon="heroicon-o-exclamation-triangle"
                                                        style="width: 1.1rem; height: 1.1rem; color: #D97706; flex-shrink: 0;"
                                                    />
                                                    <span>{{ __('academic.curriculum_management.outcome_management.mapping.unmapped_warning') }}</span>
                                                </div>
                                            </td>
                                            @foreach ($this->cpls as $cpl)
                                                <td style="padding: 0.65rem 0.5rem; text-align: center;">
                                                    @if ($cpl['is_unmapped'])
                                                        <span
                                                            title="{{ __('academic.curriculum_management.outcome_management.mapping.unmapped_cpl_tooltip', ['code' => $cpl['code']]) }}"
                                                            style="display: inline-flex; align-items: center; justify-content: center;"
                                                        >
                                                            <x-filament::icon
                                                                icon="heroicon-o-exclamation-circle"
                                                                style="width: 1.2rem; height: 1.2rem; color: #D97706;"
                                                            />
                                                        </span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endif

                                    <!-- Active Curriculum Course Rows -->
                                    @forelse ($this->activeCourses as $row)
                                        <tr
                                            class="fi-ta-row"
                                            wire:key="active-course-row-{{ $row['course_id'] }}"
                                            style="border-top: 1px solid rgba(128, 128, 128, 0.18); vertical-align: middle;"
                                        >
                                            <td style="text-align: center; padding: 0.7rem 0.65rem; font-size: 0.875rem; font-weight: 600; border-right: 1px solid rgba(128, 128, 128, 0.18);">
                                                {{ $row['semester'] }}
                                            </td>
                                            <td style="padding: 0.7rem 0.85rem; border-right: 1px solid rgba(128, 128, 128, 0.18);">
                                                <div style="display: grid; gap: 0.25rem;">
                                                    <a
                                                        href="{{ $row['course_url'] }}"
                                                        style="font-size: 0.875rem; font-weight: 600; color: #2563EB; text-decoration: none; line-height: 1.35; word-break: break-word;"
                                                    >
                                                        {{ $row['name'] }}
                                                    </a>
                                                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.45rem; font-size: 0.78rem; opacity: 0.72;">
                                                        <span>{{ $row['code'] }} &bull; {{ $row['credits'] }} {{ __('academic.curriculum_management.outcome_management.mapping.labels.sks') }}</span>
                                                        @if ($row['is_mku'])
                                                            <x-filament::badge
                                                                color="warning"
                                                                size="sm"
                                                                icon="heroicon-m-lock-closed"
                                                            >
                                                                {{ __('academic.curriculum_management.outcome_management.mapping.labels.mku') }}
                                                            </x-filament::badge>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>

                                            @foreach ($this->cpls as $cpl)
                                                <td style="text-align: center; padding: 0.65rem 0.5rem;">
                                                    @if ($this->isEditing)
                                                        @if (! $row['is_mku'])
                                                            <input
                                                                type="checkbox"
                                                                wire:key="matrix-cb-{{ $row['course_id'] }}-{{ $cpl['id'] }}"
                                                                wire:model="matrix.{{ $row['course_id'] }}.{{ $cpl['id'] }}"
                                                                aria-label="{{ $row['code'] }} - {{ $cpl['code'] }}"
                                                                style="width: 1rem; height: 1rem; cursor: pointer;"
                                                            />
                                                        @else
                                                            <span
                                                                title="{{ __('academic.curriculum_management.outcome_management.mapping.mku_locked_tooltip') }}"
                                                                style="opacity: 0.55; font-weight: 600;"
                                                            >
                                                                -
                                                            </span>
                                                        @endif
                                                    @else
                                                        @if (! empty($this->mappedLookup[$row['course_id']][$cpl['id']]))
                                                            <span style="display: inline-flex; align-items: center; justify-content: center;">
                                                                <x-filament::icon
                                                                    icon="heroicon-m-check"
                                                                    style="width: 1.2rem; height: 1.2rem; color: #16A34A;"
                                                                />
                                                            </span>
                                                        @else
                                                            <span style="opacity: 0.45;">-</span>
                                                        @endif
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @empty
                                        <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                            <td colspan="{{ count($this->cpls) + 2 }}" style="padding: 1.75rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.72;">
                                                {{ __('academic.curriculum_management.outcome_management.mapping.empty.no_active_courses') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                @else
                                    <!-- Inactive Curriculum Course Rows (ALWAYS Read-Only) -->
                                    @forelse ($this->inactiveCourses as $row)
                                        <tr
                                            class="fi-ta-row"
                                            wire:key="inactive-course-row-{{ $row['course_id'] }}"
                                            style="border-top: 1px solid rgba(128, 128, 128, 0.18); vertical-align: middle;"
                                        >
                                            <td style="text-align: center; padding: 0.7rem 0.65rem; font-size: 0.875rem; font-weight: 600; border-right: 1px solid rgba(128, 128, 128, 0.18);">
                                                {{ $row['semester'] }}
                                            </td>
                                            <td style="padding: 0.7rem 0.85rem; border-right: 1px solid rgba(128, 128, 128, 0.18);">
                                                <div style="display: grid; gap: 0.25rem;">
                                                    <a
                                                        href="{{ $row['course_url'] }}"
                                                        style="font-size: 0.875rem; font-weight: 600; color: #2563EB; text-decoration: none; line-height: 1.35; word-break: break-word;"
                                                    >
                                                        {{ $row['name'] }}
                                                    </a>
                                                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.45rem; font-size: 0.78rem; opacity: 0.72;">
                                                        <span>{{ $row['code'] }} &bull; {{ $row['credits'] }} {{ __('academic.curriculum_management.outcome_management.mapping.labels.sks') }}</span>
                                                        @if ($row['is_mku'])
                                                            <x-filament::badge
                                                                color="warning"
                                                                size="sm"
                                                                icon="heroicon-m-lock-closed"
                                                            >
                                                                {{ __('academic.curriculum_management.outcome_management.mapping.labels.mku') }}
                                                            </x-filament::badge>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>

                                            @foreach ($this->cpls as $cpl)
                                                <td style="text-align: center; padding: 0.65rem 0.5rem;">
                                                    @if (! empty($this->mappedLookup[$row['course_id']][$cpl['id']]))
                                                        <span style="display: inline-flex; align-items: center; justify-content: center;">
                                                            <x-filament::icon
                                                                icon="heroicon-m-check"
                                                                style="width: 1.2rem; height: 1.2rem; color: #16A34A;"
                                                            />
                                                        </span>
                                                    @else
                                                        <span style="opacity: 0.45;">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @empty
                                        <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                            <td colspan="{{ count($this->cpls) + 2 }}" style="padding: 1.75rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.72;">
                                                {{ __('academic.curriculum_management.outcome_management.mapping.empty.no_inactive_courses') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            </div>
        @endif
    </div>
</x-filament-panels::page>
