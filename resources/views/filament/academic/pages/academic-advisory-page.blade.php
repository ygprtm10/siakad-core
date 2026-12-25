<!-- Academic Advisory (Perwalian) Custom Page on /academic -->
<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <!-- Filter bar -->
        <x-filament::section
            :heading="__('academic.lecturer_portal.advising.filter_heading')"
            icon="heroicon-o-funnel"
            icon-color="primary"
        >
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 1rem;">
                <div>
                    <label for="advising-period" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('academic.fields.academic_period') }}
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select
                            id="advising-period"
                            wire:model.live="selectedPeriodId"
                        >
                            @foreach ($this->periodOptions as $opt)
                                <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label for="advising-status" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('academic.study_plans.fields.status') }}
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select
                            id="advising-status"
                            wire:model.live="statusFilter"
                        >
                            <option value="all">{{ __('academic.lecturer_portal.advising.status_all') }}</option>
                            <option value="submitted">{{ __('academic.study_plan_statuses.submitted') }}</option>
                            <option value="approved">{{ __('academic.study_plan_statuses.approved') }}</option>
                            <option value="rejected">{{ __('academic.study_plan_statuses.rejected') }}</option>
                            <option value="draft">{{ __('academic.study_plan_statuses.draft') }}</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label for="advising-search" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('academic.lecturer_portal.advising.search_label') }}
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input
                            id="advising-search"
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            :placeholder="__('academic.lecturer_portal.advising.search_placeholder')"
                        />
                    </x-filament::input.wrapper>
                </div>
            </div>
        </x-filament::section>

        <!-- Inline KRS Course Review Panel when an advisee is selected -->
        @if ($this->reviewingDetail !== null)
            <x-filament::section
                :heading="$this->reviewingDetail['nim'].' — '.$this->reviewingDetail['student_name']"
                :description="$this->reviewingDetail['program_name'].' • '.$this->reviewingDetail['period_name'].' • '.$this->reviewingDetail['credits_label']"
                icon="heroicon-o-document-magnifying-glass"
                icon-color="info"
            >
                <x-slot name="afterHeader">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <x-filament::badge :color="$this->reviewingDetail['status_color']">
                            {{ $this->reviewingDetail['status_label'] }}
                        </x-filament::badge>
                        <x-filament::button wire:click="closeReview" size="xs" color="gray" outlined>
                            {{ __('academic.lecturer_portal.advising.close_review') }}
                        </x-filament::button>
                    </div>
                </x-slot>

                <div class="fi-ta-ctn" style="margin-bottom: 1rem;">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn">
                            <table class="fi-ta-table siakad-ta-table">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell">{{ __('academic.courses.fields.code') }}</th>
                                        <th class="fi-ta-header-cell">{{ __('academic.courses.fields.name') }}</th>
                                        <th class="fi-ta-header-cell">{{ __('academic.course_classes.fields.name') }}</th>
                                        <th class="fi-ta-header-cell fi-align-center">{{ __('academic.courses.fields.total_credits') }}</th>
                                        <th class="fi-ta-header-cell">{{ __('academic.course_classes.sections.schedule') }}</th>
                                        <th class="fi-ta-header-cell">{{ __('academic.rooms.label') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->reviewingDetail['courses'] as $course)
                                        <tr class="fi-ta-row">
                                            <td style="font-family: monospace; font-weight: 600;">{{ $course['code'] }}</td>
                                            <td>{{ $course['name'] }}</td>
                                            <td>{{ $course['class_name'] }}</td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $course['credits'] }}</td>
                                            <td>{{ $course['schedule'] }}</td>
                                            <td>{{ $course['room'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                @if ($this->reviewingDetail['can_decide'])
                    <div style="display: flex; flex-direction: column; gap: 0.75rem; border-top: 1px solid rgba(148, 163, 184, 0.25); padding-top: 1rem;">
                        <div>
                            <label for="revision-note-input" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                                {{ __('academic.study_plans.fields.rejection_note') }}
                            </label>
                            <textarea
                                id="revision-note-input"
                                rows="2"
                                wire:model="revisionNote"
                                placeholder="{{ __('academic.lecturer_portal.advising.revision_note_placeholder') }}"
                                style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.5rem 0.75rem; font-size: 0.85rem; background: transparent;"
                            ></textarea>
                            @error('revisionNote')
                                <div style="margin-top: 0.25rem; font-size: 0.75rem; color: var(--danger-600);">{{ $message }}</div>
                            @enderror
                        </div>

                        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                            <x-filament::button
                                wire:click="approveStudyPlan({{ $this->reviewingDetail['id'] }})"
                                color="success"
                                icon="heroicon-o-check-circle"
                            >
                                {{ __('academic.actions.approve_krs') }}
                            </x-filament::button>
                            <x-filament::button
                                wire:click="rejectStudyPlan({{ $this->reviewingDetail['id'] }})"
                                color="danger"
                                outlined
                                icon="heroicon-o-x-circle"
                            >
                                {{ __('academic.actions.reject_krs') }}
                            </x-filament::button>
                        </div>
                    </div>
                @endif
            </x-filament::section>
        @endif

        <!-- Advisee KRS Table (Native Filament 5 fi-ta-*) -->
        <x-filament::section
            :heading="__('academic.lecturer_portal.advising.list_heading')"
            icon="heroicon-o-users"
        >
            @if ($this->adviseeRows === [])
                <p style="font-size: 0.875rem; opacity: 0.75;">
                    {{ __('academic.lecturer_portal.advising.empty_advisees') }}
                </p>
            @else
                <div class="fi-ta-ctn">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn">
                            <table class="fi-ta-table siakad-ta-table">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell">{{ __('admission.applicants.fields.nim') }}</th>
                                        <th class="fi-ta-header-cell">{{ __('admission.applicants.fields.full_name') }}</th>
                                        <th class="fi-ta-header-cell">{{ __('academic.study_plans.fields.total_credits') }}</th>
                                        <th class="fi-ta-header-cell">{{ __('academic.student_portal.study_plan.financial_status') }}</th>
                                        <th class="fi-ta-header-cell">{{ __('academic.study_plans.fields.status') }}</th>
                                        <th class="fi-ta-header-cell">{{ __('academic.lecturer_portal.advising.actions_column') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->adviseeRows as $row)
                                        <tr class="fi-ta-row" wire:key="advisee-plan-{{ $row['id'] }}">
                                            <td style="font-family: monospace; font-weight: 600;">{{ $row['nim'] }}</td>
                                            <td style="font-weight: 600;">{{ $row['student_name'] }}</td>
                                            <td>{{ $row['credits_label'] }} ({{ $row['items_count'] }})</td>
                                            <td>
                                                <x-filament::badge :color="$row['is_financially_clear'] ? 'success' : 'danger'" size="sm">
                                                    {{ $row['is_financially_clear'] ? __('finance.blocking.eligible') : __('finance.blocking.blocked') }}
                                                </x-filament::badge>
                                            </td>
                                            <td>
                                                <x-filament::badge :color="$row['status_color']">
                                                    {{ $row['status_label'] }}
                                                </x-filament::badge>
                                            </td>
                                            <td>
                                                <div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                                                    <x-filament::button
                                                        wire:click="openReview({{ $row['id'] }})"
                                                        size="sm"
                                                        color="info"
                                                        icon="heroicon-o-eye"
                                                        :tooltip="__('academic.lecturer_portal.advising.review_krs')"
                                                        label-sr-only
                                                    >
                                                        {{ __('academic.lecturer_portal.advising.review_krs') }}
                                                    </x-filament::button>

                                                    @if ($row['can_decide'])
                                                        <x-filament::button
                                                            wire:click="approveStudyPlan({{ $row['id'] }})"
                                                            size="sm"
                                                            color="success"
                                                            icon="heroicon-o-check-circle"
                                                            :tooltip="__('academic.actions.approve_krs')"
                                                            label-sr-only
                                                        >
                                                            {{ __('academic.actions.approve_krs') }}
                                                        </x-filament::button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
