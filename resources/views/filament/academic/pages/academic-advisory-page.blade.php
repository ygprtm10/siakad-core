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
                    <select
                        id="advising-period"
                        wire:model.live="selectedPeriodId"
                        style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.5rem 0.75rem; font-size: 0.875rem; background: transparent;"
                    >
                        @foreach ($this->periodOptions as $opt)
                            <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="advising-status" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('academic.study_plans.fields.status') }}
                    </label>
                    <select
                        id="advising-status"
                        wire:model.live="statusFilter"
                        style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.5rem 0.75rem; font-size: 0.875rem; background: transparent;"
                    >
                        <option value="all">{{ __('academic.lecturer_portal.advising.status_all') }}</option>
                        <option value="submitted">{{ __('academic.study_plan_statuses.submitted') }}</option>
                        <option value="approved">{{ __('academic.study_plan_statuses.approved') }}</option>
                        <option value="rejected">{{ __('academic.study_plan_statuses.rejected') }}</option>
                        <option value="draft">{{ __('academic.study_plan_statuses.draft') }}</option>
                    </select>
                </div>

                <div>
                    <label for="advising-search" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('academic.lecturer_portal.advising.search_label') }}
                    </label>
                    <input
                        id="advising-search"
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('academic.lecturer_portal.advising.search_placeholder') }}"
                        style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.5rem 0.75rem; font-size: 0.875rem; background: transparent;"
                    >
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

                <div style="overflow-x: auto; margin-bottom: 1rem;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); text-align: left;">
                                <th style="padding: 0.5rem;">{{ __('academic.courses.fields.code') }}</th>
                                <th style="padding: 0.5rem;">{{ __('academic.courses.fields.name') }}</th>
                                <th style="padding: 0.5rem;">{{ __('academic.course_classes.fields.name') }}</th>
                                <th style="padding: 0.5rem;">{{ __('academic.courses.fields.total_credits') }}</th>
                                <th style="padding: 0.5rem;">{{ __('academic.course_classes.sections.schedule') }}</th>
                                <th style="padding: 0.5rem;">{{ __('academic.rooms.label') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->reviewingDetail['courses'] as $course)
                                <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                    <td style="padding: 0.5rem; font-family: monospace; font-weight: 600;">{{ $course['code'] }}</td>
                                    <td style="padding: 0.5rem;">{{ $course['name'] }}</td>
                                    <td style="padding: 0.5rem;">{{ $course['class_name'] }}</td>
                                    <td style="padding: 0.5rem;">{{ $course['credits'] }}</td>
                                    <td style="padding: 0.5rem;">{{ $course['schedule'] }}</td>
                                    <td style="padding: 0.5rem;">{{ $course['room'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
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
                                <div style="margin-top: 0.25rem; font-size: 0.75rem; color: rgb(225, 29, 72);">{{ $message }}</div>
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

        <!-- Advisee KRS Table -->
        <x-filament::section
            :heading="__('academic.lecturer_portal.advising.list_heading')"
            icon="heroicon-o-users"
        >
            @if ($this->adviseeRows === [])
                <p style="font-size: 0.875rem; opacity: 0.75;">
                    {{ __('academic.lecturer_portal.advising.empty_advisees') }}
                </p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); text-align: left;">
                                <th style="padding: 0.65rem 0.5rem;">{{ __('admission.applicants.fields.nim') }}</th>
                                <th style="padding: 0.65rem 0.5rem;">{{ __('admission.applicants.fields.full_name') }}</th>
                                <th style="padding: 0.65rem 0.5rem;">{{ __('academic.study_plans.fields.total_credits') }}</th>
                                <th style="padding: 0.65rem 0.5rem;">{{ __('academic.student_portal.study_plan.financial_status') }}</th>
                                <th style="padding: 0.65rem 0.5rem;">{{ __('academic.study_plans.fields.status') }}</th>
                                <th style="padding: 0.65rem 0.5rem;">{{ __('academic.lecturer_portal.advising.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->adviseeRows as $row)
                                <tr wire:key="advisee-plan-{{ $row['id'] }}" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                    <td style="padding: 0.6rem 0.5rem; font-family: monospace; font-weight: 600;">{{ $row['nim'] }}</td>
                                    <td style="padding: 0.6rem 0.5rem; font-weight: 600;">{{ $row['student_name'] }}</td>
                                    <td style="padding: 0.6rem 0.5rem;">{{ $row['credits_label'] }} ({{ $row['items_count'] }})</td>
                                    <td style="padding: 0.6rem 0.5rem;">
                                        <x-filament::badge :color="$row['is_financially_clear'] ? 'success' : 'danger'" size="sm">
                                            {{ $row['is_financially_clear'] ? __('finance.blocking.eligible') : __('finance.blocking.blocked') }}
                                        </x-filament::badge>
                                    </td>
                                    <td style="padding: 0.6rem 0.5rem;">
                                        <x-filament::badge :color="$row['status_color']">
                                            {{ $row['status_label'] }}
                                        </x-filament::badge>
                                    </td>
                                    <td style="padding: 0.6rem 0.5rem;">
                                        <div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                                            <x-filament::button
                                                wire:click="openReview({{ $row['id'] }})"
                                                size="xs"
                                                color="info"
                                                outlined
                                            >
                                                {{ __('academic.lecturer_portal.advising.review_krs') }}
                                            </x-filament::button>

                                            @if ($row['can_decide'])
                                                <x-filament::button
                                                    wire:click="approveStudyPlan({{ $row['id'] }})"
                                                    size="xs"
                                                    color="success"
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
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>

