<section class="campus-card service-panel">
    <section class="campus-card" aria-label="{{ __('lecturer_home.thesis_summary') }}">
        <h2>{{ __('lecturer_home.thesis_summary') }}</h2>
        <div class="service-tools">
            <span>{{ __('lecturer_home.assigned_projects') }} · <strong>{{ $summary['projects'] }}</strong></span>
            <span>{{ __('academic.final_projects.roles.supervisor') }} · <strong>{{ $summary['supervised'] }}</strong></span>
            <span>{{ __('lecturer_home.my_logs') }} · <strong>{{ $summary['logs'] }}</strong></span>
        </div>
        <details>
            <summary style="cursor:pointer">{{ __('academic.fields.academic_period') }}</summary>
            @foreach ($breakdown as $row)
                <div class="campus-row">
                    <strong>{{ $row['name'] }}</strong>
                    <span>{{ __('lecturer_home.assigned_projects') }} · {{ $row['projects'] }}</span>
                    <span>{{ __('lecturer_home.my_logs') }} · {{ $row['logs'] }}</span>
                </div>
            @endforeach
        </details>
    </section>
    <div class="service-tools">
        <select wire:model.live="periodId" aria-label="{{ __('academic.fields.academic_period') }}">
            <option value="">{{ __('lecturer_home.all_periods') }}</option>
            @foreach ($periods as $period)
                <option value="{{ $period->id }}">{{ $period->name }}</option>
            @endforeach
        </select>
        <input type="search" wire:model.live.debounce.400ms="search" maxlength="160" placeholder="{{ __('lecturer_home.search_students') }}">
        <select wire:model.live="status" aria-label="{{ __('academic.fields.status') }}">
            <option value="all">{{ __('lecturer_home.all_statuses') }}</option>
            @foreach (\App\Enums\FinalProjectStatus::cases() as $state)
                <option value="{{ $state->value }}">{{ $state->getLabel() }}</option>
            @endforeach
        </select>
    </div>
    @if ($selected)
        <article class="entry">
            <h3>{{ $selected->title }}</h3>
            @error('action') <p role="alert">{{ $message }}</p> @enderror
            @if ($mode === 'history')
                @forelse ($selected->logs as $log)
                    <p>{{ $log->guidance_date?->format('d/m/Y') }} · {{ $log->notes }}</p>
                @empty
                    <p>{{ __('lecturer_home.no_meetings') }}</p>
                @endforelse
            @else
                <form wire:submit="save" style="display:grid;gap:12px">
                    <label>{{ __('academic.final_projects.fields.guidance_date') }} / {{ __('academic.final_projects.fields.defense_date') }}
                        <input type="date" wire:model="date" required>
                    </label>
                    @error('date') <small role="alert">{{ $message }}</small> @enderror
                    @if ($mode === 'log')
                        <textarea wire:model="notes" required rows="4" maxlength="10000" aria-label="{{ __('academic.final_projects.fields.guidance_notes') }}"></textarea>
                        @error('notes') <small role="alert">{{ $message }}</small> @enderror
                    @else
                        <input type="number" wire:model="score" min="0" max="100" step="0.01" required aria-label="{{ __('academic.final_projects.fields.final_score') }}">
                        @error('score') <small role="alert">{{ $message }}</small> @enderror
                    @endif
                    <button class="service-button primary" wire:loading.attr="disabled">{{ __('lecturer_home.save') }}</button>
                </form>
            @endif
            <button class="service-button" wire:click="close">{{ __('academic.actions.cancel') }}</button>
        </article>
    @endif
    @forelse ($projects as $project)
        <article class="entry" wire:key="project-{{ $project->id }}">
            <strong>{{ $project->student?->full_name }} · {{ $project->student?->nim }}</strong>
            <p>{{ $project->title }}</p>
            <small>{{ $project->academicPeriod?->name }} · {{ $project->status?->getLabel() }}</small>
            <div class="service-tools">
                <button class="service-button" wire:click="open({{ $project->id }}, 'history')">{{ __('lecturer_home.history') }} ({{ $project->logs->count() }})</button>
                @if ($project->isSupervisor($lecturer) && in_array($project->status, [\App\Enums\FinalProjectStatus::Approved, \App\Enums\FinalProjectStatus::InProgress, \App\Enums\FinalProjectStatus::Defended], true))
                    <button class="service-button" wire:click="open({{ $project->id }}, 'log')">{{ __('academic.notifications.supervision_log_recorded') }}</button>
                @endif
                @if (in_array($project->status, [\App\Enums\FinalProjectStatus::Approved, \App\Enums\FinalProjectStatus::InProgress, \App\Enums\FinalProjectStatus::Defended, \App\Enums\FinalProjectStatus::Failed], true))
                    <button class="service-button" wire:click="open({{ $project->id }}, 'grade')">{{ __('academic.actions.record_defense_grade') }}</button>
                @endif
            </div>
        </article>
    @empty
        <p>{{ __('lecturer_home.no_proposals') }}</p>
    @endforelse
</section>
