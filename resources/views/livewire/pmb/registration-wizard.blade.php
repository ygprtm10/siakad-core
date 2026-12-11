<!-- 3-Step Public PMB Registration Wizard ("One step, one question" UX) -->
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <!-- Wizard title & subtitle -->
    <div class="text-center">
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">
            {{ __('pmb.wizard.title') }}
        </h1>
        <p class="mt-2 text-sm text-slate-600 sm:text-base">
            {{ __('pmb.wizard.subtitle') }}
        </p>
    </div>

    <!-- Clean 3-step visual stepper header -->
    <nav class="mt-8" aria-label="Registration Steps">
        <ol class="grid grid-cols-3 gap-3">
            @foreach ($this->stepperSteps as $step)
                <li>
                    <button
                        type="button"
                        wire:click="goToStep({{ $step['number'] }})"
                        @disabled(! $step['is_completed'])
                        class="flex w-full flex-col items-center gap-2 rounded-2xl border p-3.5 text-center transition {{ $step['is_active'] ? 'border-indigo-600 bg-indigo-50/70' : ($step['is_completed'] ? 'border-emerald-200 bg-emerald-50/60 hover:bg-emerald-50 cursor-pointer' : 'border-slate-200 bg-white opacity-70') }}"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold {{ $step['is_active'] ? 'bg-indigo-600 text-white' : ($step['is_completed'] ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500') }}">
                            @if ($step['is_completed'])
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                            @else
                                {{ $step['number'] }}
                            @endif
                        </span>
                        <span class="text-xs font-bold {{ $step['is_active'] ? 'text-indigo-700' : ($step['is_completed'] ? 'text-emerald-700' : 'text-slate-500') }}">
                            {{ $step['label'] }}
                        </span>
                    </button>
                </li>
            @endforeach
        </ol>
    </nav>

    <!-- Main wizard step container -->
    <div class="mt-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <!-- STEP 1: Select Period & Study Program -->
        @if ($currentStep === 1)
            <div>
                <h2 class="text-xl font-bold text-slate-900">
                    {{ __('pmb.wizard.step1_question') }}
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('pmb.wizard.step1_hint') }}
                </p>

                <!-- Period radio cards -->
                <div class="mt-6">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
                        {{ __('pmb.wizard.period_heading') }}
                    </p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        @foreach ($this->periodCards as $period)
                            <button
                                type="button"
                                wire:click="selectPeriod({{ $period['id'] }})"
                                class="flex items-start justify-between rounded-2xl border p-4 text-left transition {{ $selectedPeriodId === $period['id'] ? 'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-600/20' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                            >
                                <div>
                                    <p class="text-sm font-bold text-slate-900">{{ $period['name'] }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $period['start_label'] }}</p>
                                </div>
                                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border {{ $selectedPeriodId === $period['id'] ? 'border-indigo-600 bg-indigo-600' : 'border-slate-300 bg-white' }}">
                                    @if ($selectedPeriodId === $period['id'])
                                        <span class="h-2 w-2 rounded-full bg-white"></span>
                                    @endif
                                </span>
                            </button>
                        @endforeach
                    </div>
                    @error('selectedPeriodId')
                        <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Study Program radio cards -->
                <div class="mt-8">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
                        {{ __('pmb.wizard.program_heading') }}
                    </p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        @foreach ($this->programCards as $program)
                            <button
                                type="button"
                                wire:click="selectProgram({{ $program['id'] }})"
                                class="flex items-start justify-between gap-3 rounded-2xl border p-4 text-left transition {{ $selectedProgramId === $program['id'] ? 'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-600/20' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                            >
                                <div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-700">
                                            {{ $program['degree_level'] }}
                                        </span>
                                        @if ($program['accreditation'])
                                            <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                                                {{ $program['accreditation'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-2 text-sm font-bold text-slate-900">{{ $program['name'] }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $program['faculty_name'] }}</p>
                                </div>
                                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border {{ $selectedProgramId === $program['id'] ? 'border-indigo-600 bg-indigo-600' : 'border-slate-300 bg-white' }}">
                                    @if ($selectedProgramId === $program['id'])
                                        <span class="h-2 w-2 rounded-full bg-white"></span>
                                    @endif
                                </span>
                            </button>
                        @endforeach
                    </div>
                    @error('selectedProgramId')
                        <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-8 flex items-center justify-end border-t border-slate-100 pt-6">
                    <button
                        type="button"
                        wire:click="nextStep"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-6 py-3 text-sm font-bold text-white shadow-xs hover:bg-indigo-700 transition"
                    >
                        <span>{{ __('pmb.wizard.actions.continue') }}</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </button>
                </div>
            </div>
        @endif

        <!-- STEP 2: Select Admission Wave & Track -->
        @if ($currentStep === 2)
            <div>
                <h2 class="text-xl font-bold text-slate-900">
                    {{ __('pmb.wizard.step2_question') }}
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('pmb.wizard.step2_hint') }}
                </p>

                @if ($this->availableOfferings !== [])
                    <div class="mt-6 space-y-3.5">
                        @foreach ($this->availableOfferings as $offering)
                            <button
                                type="button"
                                wire:click="selectOffering({{ $offering['wave_id'] }}, {{ $offering['track_id'] }})"
                                class="flex w-full flex-col gap-3 rounded-2xl border p-5 text-left transition sm:flex-row sm:items-center sm:justify-between {{ $selectedOfferingKey === $offering['key'] ? 'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-600/20' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                            >
                                <div class="flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-base font-bold text-slate-900">{{ $offering['track_name'] }}</span>
                                        @if ($offering['is_free'])
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                                {{ __('pmb.tracks.waived_badge') }}
                                            </span>
                                        @elseif ($offering['has_scholarship'])
                                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                                {{ $offering['scholarship_name'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-xs font-medium text-slate-500">
                                        {{ $offering['wave_name'] }} &middot; {{ $offering['schedule_label'] }}
                                    </p>
                                    @if ($offering['summary'])
                                        <p class="mt-2 text-xs text-slate-600">{{ $offering['summary'] }}</p>
                                    @endif
                                </div>

                                <div class="flex items-center justify-between gap-4 sm:flex-col sm:items-end">
                                    <span class="text-lg font-extrabold {{ $offering['is_free'] ? 'text-emerald-600' : 'text-slate-900' }}">
                                        {{ $offering['effective_fee_label'] }}
                                    </span>
                                    <span class="flex h-5 w-5 items-center justify-center rounded-full border {{ $selectedOfferingKey === $offering['key'] ? 'border-indigo-600 bg-indigo-600' : 'border-slate-300 bg-white' }}">
                                        @if ($selectedOfferingKey === $offering['key'])
                                            <span class="h-2 w-2 rounded-full bg-white"></span>
                                        @endif
                                    </span>
                                </div>
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="mt-6 rounded-2xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-600">
                        {{ __('pmb.wizard.no_waves_available') }}
                    </div>
                @endif

                @error('selectedWaveId')
                    <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
                @error('selectedTrackId')
                    <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror

                <div class="mt-8 flex items-center justify-between border-t border-slate-100 pt-6">
                    <button
                        type="button"
                        wire:click="previousStep"
                        class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        {{ __('pmb.wizard.actions.back') }}
                    </button>
                    <button
                        type="button"
                        wire:click="nextStep"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-6 py-3 text-sm font-bold text-white shadow-xs hover:bg-indigo-700 transition"
                    >
                        <span>{{ __('pmb.wizard.actions.continue') }}</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </button>
                </div>
            </div>
        @endif

        <!-- STEP 3: Fill Initial Form & Create Account -->
        @if ($currentStep === 3)
            <form wire:submit="submit">
                <h2 class="text-xl font-bold text-slate-900">
                    {{ __('pmb.wizard.step3_question') }}
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('pmb.wizard.step3_hint') }}
                </p>

                <!-- Concise selection summary banner -->
                <div class="mt-5 rounded-2xl border border-indigo-100 bg-indigo-50/70 p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-indigo-700">
                        {{ __('pmb.wizard.selected_summary') }}
                    </p>
                    <div class="mt-2 grid gap-2 text-xs text-slate-700 sm:grid-cols-3">
                        <div>
                            <span class="text-slate-500">{{ __('pmb.journey.program_label') }}:</span>
                            <p class="font-bold text-slate-900">{{ $this->selectedSummary['program_name'] }}</p>
                        </div>
                        <div>
                            <span class="text-slate-500">{{ __('pmb.journey.wave_track_label') }}:</span>
                            <p class="font-bold text-slate-900">{{ $this->selectedSummary['track_name'] }}</p>
                        </div>
                        <div>
                            <span class="text-slate-500">{{ __('pmb.home.fee_label') }}:</span>
                            <p class="font-bold text-indigo-700">{{ $this->selectedSummary['fee_label'] }}</p>
                        </div>
                    </div>
                </div>

                <!-- Applicant account & identity fields -->
                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="wizard-full-name" class="block text-sm font-semibold text-slate-700">
                            {{ __('pmb.wizard.fields.full_name') }}
                        </label>
                        <input
                            id="wizard-full-name"
                            type="text"
                            wire:model="fullName"
                            placeholder="{{ __('pmb.wizard.placeholders.full_name') }}"
                            required
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                        @error('fullName')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="wizard-nik" class="block text-sm font-semibold text-slate-700">
                            {{ __('pmb.wizard.fields.national_id_number') }}
                        </label>
                        <input
                            id="wizard-nik"
                            type="text"
                            inputmode="numeric"
                            maxlength="16"
                            wire:model="nationalIdNumber"
                            placeholder="{{ __('pmb.wizard.placeholders.national_id_number') }}"
                            required
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                        @error('nationalIdNumber')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="wizard-phone" class="block text-sm font-semibold text-slate-700">
                            {{ __('pmb.wizard.fields.phone') }}
                        </label>
                        <input
                            id="wizard-phone"
                            type="tel"
                            wire:model="phone"
                            placeholder="{{ __('pmb.wizard.placeholders.phone') }}"
                            required
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                        @error('phone')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="wizard-email" class="block text-sm font-semibold text-slate-700">
                            {{ __('pmb.wizard.fields.email') }}
                        </label>
                        <input
                            id="wizard-email"
                            type="email"
                            wire:model="email"
                            placeholder="{{ __('pmb.wizard.placeholders.email') }}"
                            required
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                        @error('email')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="wizard-password" class="block text-sm font-semibold text-slate-700">
                            {{ __('pmb.wizard.fields.password') }}
                        </label>
                        <input
                            id="wizard-password"
                            type="password"
                            wire:model="password"
                            required
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                        @error('password')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="wizard-password-confirm" class="block text-sm font-semibold text-slate-700">
                            {{ __('pmb.wizard.fields.password_confirmation') }}
                        </label>
                        <input
                            id="wizard-password-confirm"
                            type="password"
                            wire:model="passwordConfirmation"
                            required
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                        @error('passwordConfirmation')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-6">
                    <button
                        type="button"
                        wire:click="previousStep"
                        class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        {{ __('pmb.wizard.actions.back') }}
                    </button>

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-6 py-3 text-sm font-bold text-white shadow-xs hover:bg-indigo-700 disabled:opacity-60 transition"
                    >
                        <span>{{ __('pmb.wizard.actions.submit') }}</span>
                    </button>
                </div>
            </form>
        @endif
    </div>

    <!-- Existing account link -->
    <p class="mt-6 text-center text-sm text-slate-500">
        {{ __('pmb.wizard.actions.already_have_account') }}
        <a href="{{ url('/gate/login') }}" class="font-semibold text-indigo-600 hover:text-indigo-700 transition">
            {{ __('pmb.wizard.actions.login_here') }}
        </a>
    </p>
</div>
