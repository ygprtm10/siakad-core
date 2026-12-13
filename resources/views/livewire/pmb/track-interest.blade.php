<!-- SEVIMA-style Closed Track Prospective Interest Form (/pmb/tracks/{track}/interest) -->
<div>
    <!-- Top amber notice bar -->
    <div class="border-b border-warning-200 bg-warning-50 text-warning-900 dark:border-warning-500/20 dark:bg-warning-500/10 dark:text-warning-300">
        <div class="mx-auto flex max-w-7xl items-center gap-2.5 px-4 py-3 text-xs font-medium sm:px-6 sm:text-sm lg:px-8">
            <x-filament::icon icon="heroicon-m-exclamation-triangle" class="h-4 w-4 shrink-0 text-warning-600 dark:text-warning-400" />
            <span>{{ __('pmb.interest.closed_notice') }}</span>
        </div>
    </div>

    <!-- Solid-primary hero banner -->
    <section class="bg-primary-600 py-10 text-white dark:bg-primary-900 dark:text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="flex flex-wrap items-center gap-2 text-xs font-medium text-white/80" aria-label="Breadcrumb">
                <a href="{{ route('pmb.home') }}" class="transition hover:text-white">
                    {{ __('pmb.programs.detail.breadcrumb_home') }}
                </a>
                <span>&gt;</span>
                <a href="{{ route('pmb.tracks') }}" class="transition hover:text-white">
                    {{ __('pmb.track_detail.breadcrumb_tracks') }}
                </a>
                <span>&gt;</span>
                <span class="font-semibold text-white">{{ __('pmb.interest.title') }}</span>
            </nav>

            <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                {{ __('pmb.interest.title') }}
            </h1>
            <p class="mt-2 text-sm font-medium text-white/90 sm:text-base">
                {{ $this->detail['track']->name }} &middot; {{ __('pmb.interest.degree_prefix') }} {{ $this->detail['degree_label'] }}
            </p>
        </div>
    </section>

    <!-- Two-column content layout: Interest form left, sticky track summary right -->
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="grid gap-8 lg:grid-cols-12 lg:items-start">
            <!-- Left card: Prospective student data form or confirmation state -->
            <div class="lg:col-span-8">
                @if ($submitted)
                    <x-filament::section>
                        <div class="py-8 text-center">
                            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-success-50 text-success-600 dark:bg-success-500/10 dark:text-success-400">
                                <x-filament::icon icon="heroicon-o-check-circle" class="h-8 w-8" />
                            </div>
                            <h2 class="mt-4 text-xl font-bold text-gray-950 dark:text-white">
                                {{ __('pmb.interest.success_heading') }}
                            </h2>
                            <p class="mx-auto mt-2 max-w-lg text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                                {{ __('pmb.interest.success_description', ['track' => $this->detail['track']->name]) }}
                            </p>
                            <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                                <x-filament::button tag="a" :href="route('pmb.tracks')" color="primary">
                                    {{ __('pmb.interest.back_to_tracks') }}
                                </x-filament::button>
                                <x-filament::button tag="a" :href="route('pmb.programs')" color="gray" outlined>
                                    {{ __('pmb.promo.cards.programs_cta') }}
                                </x-filament::button>
                            </div>
                        </div>
                    </x-filament::section>
                @else
                    <x-filament::section
                        :heading="__('pmb.interest.card_heading')"
                        :description="__('pmb.interest.card_description')"
                        icon="heroicon-o-user-plus"
                        icon-color="primary"
                    >
                        <form wire:submit="submit" class="space-y-6">
                            <div class="grid gap-5 sm:grid-cols-2">
                                <!-- Full Name -->
                                <div>
                                    <label for="interest-full-name" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        {{ __('pmb.interest.fields.full_name') }} <span class="text-danger-600">*</span>
                                    </label>
                                    <x-filament::input.wrapper :valid="! $errors->has('fullName')">
                                        <x-filament::input
                                            id="interest-full-name"
                                            type="text"
                                            wire:model="fullName"
                                            :placeholder="__('pmb.wizard.placeholders.full_name')"
                                            required
                                        />
                                    </x-filament::input.wrapper>
                                    @error('fullName')
                                        <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- WhatsApp Number -->
                                <div>
                                    <label for="interest-whatsapp" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        {{ __('pmb.interest.fields.whatsapp_number') }} <span class="text-danger-600">*</span>
                                    </label>
                                    <x-filament::input.wrapper :valid="! $errors->has('whatsappNumber')">
                                        <x-filament::input
                                            id="interest-whatsapp"
                                            type="tel"
                                            wire:model="whatsappNumber"
                                            :placeholder="__('pmb.wizard.placeholders.phone')"
                                            required
                                        />
                                    </x-filament::input.wrapper>
                                    @error('whatsappNumber')
                                        <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Email -->
                                <div>
                                    <label for="interest-email" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        {{ __('pmb.interest.fields.email') }}
                                    </label>
                                    <x-filament::input.wrapper :valid="! $errors->has('email')">
                                        <x-filament::input
                                            id="interest-email"
                                            type="email"
                                            wire:model="email"
                                            :placeholder="__('pmb.wizard.placeholders.email')"
                                        />
                                    </x-filament::input.wrapper>
                                    @error('email')
                                        <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Birth Date -->
                                <div>
                                    <label for="interest-birth-date" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        {{ __('pmb.interest.fields.birth_date') }}
                                    </label>
                                    <x-filament::input.wrapper :valid="! $errors->has('birthDate')">
                                        <x-filament::input
                                            id="interest-birth-date"
                                            type="date"
                                            wire:model="birthDate"
                                        />
                                    </x-filament::input.wrapper>
                                    @error('birthDate')
                                        <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- School or Institution Origin -->
                                <div>
                                    <label for="interest-school-origin" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        {{ __('pmb.interest.fields.school_origin') }} <span class="text-danger-600">*</span>
                                    </label>
                                    <x-filament::input.wrapper :valid="! $errors->has('schoolOrigin')">
                                        <x-filament::input
                                            id="interest-school-origin"
                                            type="text"
                                            wire:model="schoolOrigin"
                                            :placeholder="__('pmb.interest.placeholders.school_origin')"
                                            required
                                        />
                                    </x-filament::input.wrapper>
                                    @error('schoolOrigin')
                                        <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Degree Level -->
                                <div>
                                    <label for="interest-degree-level" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        {{ __('pmb.interest.fields.degree_level') }}
                                    </label>
                                    <x-filament::input.wrapper :valid="! $errors->has('degreeLevel')">
                                        <x-filament::input.select id="interest-degree-level" wire:model="degreeLevel">
                                            @foreach ($this->degreeOptions as $key => $label)
                                                <option value="{{ $key }}">{{ $label }}</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                    @error('degreeLevel')
                                        <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Planned Entry Year -->
                                <div class="sm:col-span-2">
                                    <label for="interest-entry-year" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        {{ __('pmb.interest.fields.planned_entry_year') }} <span class="text-danger-600">*</span>
                                    </label>
                                    <x-filament::input.wrapper :valid="! $errors->has('plannedEntryYear')">
                                        <x-filament::input.select id="interest-entry-year" wire:model="plannedEntryYear" required>
                                            @foreach ($this->entryYearOptions as $yearOption)
                                                <option value="{{ $yearOption }}">{{ $yearOption }}</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                    @error('plannedEntryYear')
                                        <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Study Program Choice 1 -->
                                <div>
                                    <label for="interest-program-1" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        {{ __('pmb.interest.fields.first_study_program') }}
                                    </label>
                                    <x-filament::input.wrapper :valid="! $errors->has('firstStudyProgramId')">
                                        <x-filament::input.select id="interest-program-1" wire:model="firstStudyProgramId">
                                            <option value="">{{ __('pmb.interest.placeholders.select_program') }}</option>
                                            @foreach ($this->studyProgramOptions as $programOption)
                                                <option value="{{ $programOption['id'] }}">{{ $programOption['label'] }}</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                    @error('firstStudyProgramId')
                                        <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Study Program Choice 2 -->
                                <div>
                                    <label for="interest-program-2" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        {{ __('pmb.interest.fields.second_study_program') }}
                                    </label>
                                    <x-filament::input.wrapper :valid="! $errors->has('secondStudyProgramId')">
                                        <x-filament::input.select id="interest-program-2" wire:model="secondStudyProgramId">
                                            <option value="">{{ __('pmb.interest.placeholders.select_program_optional') }}</option>
                                            @foreach ($this->studyProgramOptions as $programOption)
                                                <option value="{{ $programOption['id'] }}">{{ $programOption['label'] }}</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                    @error('secondStudyProgramId')
                                        <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <!-- Mandatory contact consent checkbox -->
                            <div class="rounded-xl bg-gray-50 p-4 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                                <label class="flex cursor-pointer items-start gap-3">
                                    <input
                                        type="checkbox"
                                        wire:model="consentGiven"
                                        class="mt-0.5 h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-600 dark:border-white/20 dark:bg-gray-900"
                                    >
                                    <span class="text-xs leading-relaxed text-gray-700 dark:text-gray-300">
                                        {{ __('pmb.interest.consent_label') }}
                                    </span>
                                </label>
                                @error('consentGiven')
                                    <p class="mt-2 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Action buttons -->
                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 pt-5 dark:border-white/10">
                                <x-filament::button
                                    tag="a"
                                    :href="route('pmb.tracks')"
                                    color="gray"
                                    outlined
                                    icon="heroicon-o-arrow-left"
                                >
                                    {{ __('pmb.wizard.actions.back') }}
                                </x-filament::button>

                                <x-filament::button
                                    type="submit"
                                    color="primary"
                                    icon="heroicon-o-paper-airplane"
                                    icon-position="after"
                                >
                                    {{ __('pmb.interest.submit_cta') }}
                                </x-filament::button>
                            </div>
                        </form>
                    </x-filament::section>
                @endif
            </div>

            <!-- Right sticky summary card -->
            <aside class="lg:col-span-4 lg:sticky lg:top-24">
                <x-filament::section
                    :heading="__('pmb.interest.summary_heading')"
                    icon="heroicon-o-bookmark"
                    icon-color="primary"
                >
                    <div class="space-y-4">
                        <div>
                            <x-filament::badge color="warning" size="sm">
                                {{ __('pmb.tracks.status.closed') }}
                            </x-filament::badge>
                            <h2 class="mt-2.5 text-lg font-bold text-gray-950 dark:text-white">
                                {{ $this->detail['track']->name }}
                            </h2>
                            @if ($this->detail['selected_offering'])
                                <p class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">
                                    {{ $this->detail['selected_offering']['wave_name'] }}
                                </p>
                            @endif
                            <p class="mt-2.5 text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                                {{ $this->detail['description'] }}
                            </p>
                        </div>

                        @if ($this->detail['selected_offering'])
                            <dl class="space-y-2.5 border-t border-gray-200 pt-4 text-xs dark:border-white/10">
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-gray-500 dark:text-gray-400">{{ __('pmb.interest.registration_dates_label') }}</dt>
                                    <dd class="text-right font-semibold text-gray-950 dark:text-white">
                                        {{ $this->detail['selected_offering']['schedule_label'] }}
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-gray-500 dark:text-gray-400">{{ __('pmb.tracks.start_lecture_label') }}</dt>
                                    <dd class="text-right font-semibold text-gray-950 dark:text-white">
                                        {{ $this->detail['selected_offering']['start_lecture_label'] }}
                                    </dd>
                                </div>
                            </dl>
                        @endif
                    </div>
                </x-filament::section>
            </aside>
        </div>
    </div>
</div>
