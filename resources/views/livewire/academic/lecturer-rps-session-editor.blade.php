<section x-data="{ saved: false }" x-on:session-plan-saved="saved = true">
    <h3>{{ __('lecturer_home.sessions') }}</h3>
    <button type="button" class="pill" wire:click="newPlan">{{ __('lecturer_home.new_session_plan') }}</button>
    <select wire:model.live="planId" aria-label="{{ __('lecturer_home.meetings') }}" style="padding:10px;background:var(--paper);border:1px solid var(--line)">
        <option value="">—</option>
        @foreach ($plans as $plan)
            <option value="{{ $plan->id }}">#{{ $plan->session_number }}</option>
        @endforeach
    </select>
    @if (($planId || $creating) && $form)
        <form wire:submit="{{ $creating ? 'createPlan' : 'save' }}" x-on:input="saved = false" style="display:grid;gap:12px">
            @if ($creating)
                <label>{{ __('lecturer_home.session_number') }}
                    <input type="number" min="1" max="65535" wire:model="sessionNumber" required>
                </label>
                @error('sessionNumber') <small role="alert">{{ $message }}</small> @enderror
                <label>{{ __('lecturer_home.meeting_type') }}
                    <select wire:model="meetingTypeId" required>
                        <option value="">—</option>
                        @foreach ($meetingTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </label>
                @error('meetingTypeId') <small role="alert">{{ $message }}</small> @enderror
            @endif
            <fieldset>
                <legend>CPMK</legend>
                @forelse ($cpmks as $cpmk)
                    <label style="display:flex;align-items:start;gap:8px">
                        <input type="checkbox" value="{{ $cpmk->id }}" wire:model="cpmkIds">
                        <span>{{ $cpmk->code }} · {{ app()->isLocale('en') && filled($cpmk->description_en) ? $cpmk->description_en : $cpmk->description_id }}</span>
                    </label>
                @empty
                    <p>{{ __('lecturer_home.no_cpmk') }}</p>
                @endforelse
                @error('cpmkIds') <small role="alert">{{ $message }}</small> @enderror
                @error('cpmkIds.*') <small role="alert">{{ $message }}</small> @enderror
            </fieldset>
            @foreach (['material_id','material_en','assessment_indicator','assessment_criteria','offline_method','online_method'] as $field)
                <label>{{ __('academic.curriculum_management.courses.learning_plans.fields.'.$field) }}
                    <textarea wire:model="form.{{ $field }}" rows="3" maxlength="20000" style="width:100%;padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--paper)"></textarea>
                </label>
                @error('form.'.$field) <small role="alert">{{ $message }}</small> @enderror
            @endforeach
            <label>{{ __('academic.curriculum_management.courses.learning_plans.fields.assessment_weight') }}
                <input type="number" min="0" max="100" step="0.01" wire:model="form.assessment_weight">
            </label>
            @error('form.assessment_weight') <small role="alert">{{ $message }}</small> @enderror
            @error('form') <p role="alert">{{ $message }}</p> @enderror
            <button class="pill" wire:loading.attr="disabled">{{ __('lecturer_home.save') }}</button>
            <span x-show="saved" x-cloak role="status">{{ __('lecturer_home.rps_saved') }}</span>
        </form>
    @endif
</section>
