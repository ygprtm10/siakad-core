<section class="campus-card service-panel">
    <div class="service-tools">
        <select wire:model.live="selectedPeriodId" aria-label="{{ __('academic.fields.academic_period') }}">
            @foreach ($this->periodOptions as $opt)
                <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
            @endforeach
        </select>
        <select wire:model.live="statusFilter" aria-label="{{ __('academic.study_plans.fields.status') }}">
            <option value="all">{{ __('academic.lecturer_portal.advising.status_all') }}</option>
            @foreach (['submitted','approved','rejected','draft'] as $status)
                <option value="{{ $status }}">{{ __('academic.study_plan_statuses.'.$status) }}</option>
            @endforeach
        </select>
        <input type="search" wire:model.live.debounce.300ms="search" aria-label="{{ __('academic.lecturer_portal.advising.search_label') }}" placeholder="{{ __('academic.lecturer_portal.advising.search_placeholder') }}">
    </div>
    <h2>{{ __('academic.lecturer_portal.advising.list_heading') }} ({{ count($this->adviseeRows) }})</h2>
    @forelse ($this->adviseeRows as $row)
        <article class="entry" wire:key="plan-{{ $row['id'] }}">
            <div class="service-tools">
                <div>
                    <strong>{{ $row['student_name'] }}</strong>
                    <small>{{ $row['nim'] }} · {{ $row['program_name'] }} · {{ $row['period_code'] }}</small>
                </div>
                <div>{{ $row['credits_label'] }} · {{ $row['status_label'] }}
                    <small>{{ __('academic.student_portal.study_plan.financial_status') }} · {{ $row['is_financially_clear'] ? __('finance.blocking.eligible') : __('finance.blocking.blocked') }}</small>
                </div>
                @if ($reviewingStudyPlanId === $row['id'])
                    <button class="service-button" wire:click="closeReview">{{ __('academic.lecturer_portal.advising.close_review') }}</button>
                @else
                    <button class="service-button" wire:click="openReview({{ $row['id'] }})">{{ __('academic.lecturer_portal.advising.review_krs') }}</button>
                @endif
            </div>
            @if ($reviewingStudyPlanId === $row['id'] && ($review = $this->reviewingDetail))
                @foreach ($review['courses'] as $course)
                    <div class="campus-row">
                        <div>{{ $course['code'] }} · {{ $course['name'] }} · {{ $course['class_name'] }} ({{ $course['credits'] }} SKS)
                            <small>{{ $course['schedule'] }} · {{ $course['room'] }}</small>
                        </div>
                    </div>
                @endforeach
                @if ($review['rejection_note'])
                    <p>{{ __('academic.study_plans.fields.rejection_note') }} · {{ $review['rejection_note'] }}</p>
                @endif
                @if ($review['can_decide'])
                    <label>{{ __('academic.study_plans.fields.rejection_note') }}
                        <textarea style="width:100%" maxlength="1000" wire:model="revisionNote" placeholder="{{ __('academic.lecturer_portal.advising.revision_note_placeholder') }}"></textarea>
                    </label>
                    @error('revisionNote') <p role="alert">{{ $message }}</p> @enderror
                    <div class="service-tools">
                        <button class="service-button" wire:loading.attr="disabled" wire:click="rejectStudyPlan({{ $row['id'] }})">{{ __('academic.actions.reject_krs') }}</button>
                        <button class="service-button primary" wire:loading.attr="disabled" wire:confirm="{{ __('academic.actions.approve_krs') }} — {{ $row['student_name'] }}?" wire:click="approveStudyPlan({{ $row['id'] }})">{{ __('academic.actions.approve_krs') }}</button>
                    </div>
                @endif
            @endif
        </article>
    @empty
        <p>{{ __('academic.lecturer_portal.advising.empty_advisees') }}</p>
    @endforelse
</section>
