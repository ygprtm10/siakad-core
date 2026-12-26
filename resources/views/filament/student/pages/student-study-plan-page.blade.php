<div class="campus">
    @include('filament.student.navigation', ['active' => 'krs'])
    <main class="campus-width portal">
        <section class="campus-hero">
            <a href="{{ url('/student') }}">← {{ __('student_home.home') }}</a>
            <h1>{{ $this->getTitle() }}</h1>
        </section>
        @if ($this->blockingStatus['blocked'])
            <div class="notice">
                <strong>{{ __('finance.blocking.blocked') }}</strong>
                <p>{{ $this->blockingStatus['reason'] }}</p>
                <a class="action light" href="{{ $this->blockingStatus['billing_url'] }}">{{ __('finance.student_portal.billing.navigation_label') }} →</a>
            </div>
        @endif
        <section class="campus-card">
            <div class="campus-heading">
                <h2>{{ $this->quotaSummary['period_name'] }} · {{ $this->quotaSummary['total_credits'] }} / {{ $this->quotaSummary['max_credits'] }} SKS</h2>
                <div class="tools">
                    <span class="pill">{{ $this->quotaSummary['status_label'] }}</span>
                    @if ($this->quotaSummary['can_submit'])
                        <button class="action" wire:click="submitStudyPlan" wire:confirm="{{ __('student_home.confirm') }}" wire:loading.attr="disabled">{{ __('academic.actions.submit_krs') }}</button>
                    @endif
                    @if ($this->quotaSummary['can_download_pdf'])
                        <a class="action" target="_blank" rel="noopener" href="{{ $this->quotaSummary['pdf_url'] }}">{{ __('academic.actions.print_krs_pdf') }}</a>
                    @endif
                </div>
            </div>
            <progress max="100" value="{{ $this->quotaSummary['percentage'] }}" aria-label="{{ __('academic.study_plans.fields.total_credits') }}"></progress>
            @if ($this->quotaSummary['rejection_note'])
                <p>{{ __('academic.study_plans.fields.rejection_note') }} · {{ $this->quotaSummary['rejection_note'] }}</p>
            @endif
        </section>
        <div @class(['split' => $this->quotaSummary['is_editable']])>
            <section class="campus-card">
                <div class="campus-heading"><h2>{{ __('academic.student_portal.study_plan.selected_classes_heading') }}</h2></div>
                @forelse ($this->selectedItems as $item)
                    <article class="entry" wire:key="selected-{{ $item['course_class_id'] }}">
                        <div>
                            <small>{{ $item['course_code'] }} · {{ $item['class_name'] }} · {{ $item['credits'] }} SKS</small>
                            <h3>{{ $item['course_name'] }}</h3>
                            <p>{{ $item['schedule'] }} · {{ $item['room'] }}</p>
                            <p>{{ $item['lecturer'] }}</p>
                        </div>
                        @if ($this->quotaSummary['is_editable'])
                            <button class="action warn" wire:click="removeClass({{ $item['course_class_id'] }})" wire:loading.attr="disabled">{{ __('academic.actions.remove_class') }}</button>
                        @endif
                    </article>
                @empty
                    <p>{{ __('academic.student_portal.study_plan.empty_selected') }}</p>
                @endforelse
            </section>
            @if ($this->quotaSummary['is_editable'])
                <section class="campus-card">
                    <div class="campus-heading">
                        <h2>{{ __('academic.student_portal.study_plan.catalog_heading') }}</h2>
                        <input class="field" type="search" wire:model.live.debounce.300ms="search" aria-label="{{ __('student_home.search') }}" placeholder="{{ __('student_home.search') }}">
                    </div>
                    @forelse ($this->catalog as $class)
                        <article class="entry" wire:key="offer-{{ $class['id'] }}">
                            <div>
                                <small>{{ $class['course_code'] }} · {{ $class['class_name'] }} · {{ $class['credits'] }} SKS</small>
                                <h3>{{ $class['course_name'] }}</h3>
                                <p>{{ $class['schedule'] }} · {{ $class['room'] }}</p>
                                <p>{{ $class['lecturer'] }}</p>
                                <p>{{ __('academic.course_classes.fields.seats_left') }} · {{ $class['seats_label'] }}</p>
                            </div>
                            @if ($class['is_selected'])
                                <button class="action warn" wire:click="removeClass({{ $class['id'] }})" wire:loading.attr="disabled">{{ __('academic.actions.remove_class') }}</button>
                            @else
                                <button class="action" wire:click="addClass({{ $class['id'] }})" wire:loading.attr="disabled" @disabled($class['is_full'] || $this->blockingStatus['blocked'])>{{ __('academic.actions.add_class') }}</button>
                            @endif
                        </article>
                    @empty
                        <p>{{ trim($search) === '' ? __('academic.student_portal.study_plan.empty_catalog') : __('student_home.matches') }}</p>
                    @endforelse
                </section>
            @endif
        </div>
    </main>
    <x-filament-actions::modals />
</div>
