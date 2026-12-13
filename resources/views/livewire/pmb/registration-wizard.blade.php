<!-- SEVIMA-style Structured Public PMB Registration Form (/pmb/register) -->
<div>
    <!-- Solid-primary header banner -->
    <section class="bg-primary-600 py-10 text-white dark:bg-primary-900 dark:text-white">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <nav class="flex flex-wrap items-center gap-2 text-xs font-medium text-white/80" aria-label="Breadcrumb">
                <a href="{{ route('pmb.home') }}" class="transition hover:text-white">
                    {{ __('pmb.programs.detail.breadcrumb_home') }}
                </a>
                <span>&gt;</span>
                <a href="{{ route('pmb.tracks') }}" class="transition hover:text-white">
                    {{ __('pmb.track_detail.breadcrumb_tracks') }}
                </a>
                <span>&gt;</span>
                <span class="font-semibold text-white">{{ __('pmb.register_form.title') }}</span>
            </nav>

            <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                {{ __('pmb.register_form.title') }}
            </h1>
            <p class="mt-2 text-sm leading-relaxed text-white/90 sm:text-base">
                {{ __('pmb.register_form.subtitle') }}
            </p>
        </div>
    </section>

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <!-- Progress accent bar -->
        <div class="mb-6 overflow-hidden rounded-full bg-gray-200 dark:bg-white/10">
            <div class="h-2 w-1/2 rounded-full bg-primary-600 dark:bg-primary-500"></div>
        </div>

        <!-- Selected Track bordered summary box with Switch Track link -->
        @if ($this->selectedOffering)
            <div class="mb-8 rounded-2xl border-2 border-primary-600/30 bg-white p-5 shadow-xs dark:border-primary-400/30 dark:bg-gray-900 sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-primary-600 dark:text-primary-400">
                            {{ __('pmb.register_form.selected_track_heading') }}
                        </p>
                        <h2 class="text-lg font-bold text-gray-950 dark:text-white">
                            {{ $this->selectedOffering['track_name'] }}
                        </h2>
                        <p class="text-xs font-medium text-gray-600 dark:text-gray-400">
                            {{ $this->selectedOffering['wave_name'] }} &middot; {{ $this->selectedOffering['learning_system'] }} &middot;
                            <span class="font-semibold text-gray-950 dark:text-white">{{ $this->selectedOffering['effective_fee_label'] }}</span>
                        </p>
                    </div>

                    <div class="shrink-0">
                        <x-filament::button
                            tag="a"
                            :href="route('pmb.tracks')"
                            color="gray"
                            outlined
                            size="sm"
                            icon="heroicon-o-arrows-right-left"
                        >
                            {{ __('pmb.register_form.switch_track') }}
                        </x-filament::button>
                    </div>
                </div>
            </div>
        @endif

        <!-- Structured 3-section Registration Form -->
        <form wire:submit="submit" class="space-y-6">
            <!-- Section 1: Personal Information -->
            <x-filament::section
                :heading="__('pmb.register_form.sections.personal')"
                :description="__('pmb.register_form.sections.personal_desc')"
                icon="heroicon-o-user"
                icon-color="primary"
            >
                <div class="grid gap-5 sm:grid-cols-2">
                    <!-- Full Name -->
                    <div class="sm:col-span-2">
                        <label for="reg-full-name" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.register_form.fields.full_name') }} <span class="text-danger-600">*</span>
                        </label>
                        <x-filament::input.wrapper :valid="! $errors->has('fullName')">
                            <x-filament::input
                                id="reg-full-name"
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

                    <!-- Gender radio -->
                    <div class="sm:col-span-2">
                        <span class="mb-2 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.register_form.fields.gender') }} <span class="text-danger-600">*</span>
                        </span>
                        <div class="flex flex-wrap items-center gap-4">
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-medium text-gray-800 transition hover:border-primary-500 dark:border-white/10 dark:text-gray-200">
                                <input
                                    type="radio"
                                    name="gender"
                                    value="M"
                                    wire:model="gender"
                                    class="h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-600"
                                >
                                <span>{{ __('pmb.register_form.genders.M') }}</span>
                            </label>

                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-medium text-gray-800 transition hover:border-primary-500 dark:border-white/10 dark:text-gray-200">
                                <input
                                    type="radio"
                                    name="gender"
                                    value="F"
                                    wire:model="gender"
                                    class="h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-600"
                                >
                                <span>{{ __('pmb.register_form.genders.F') }}</span>
                            </label>
                        </div>
                        @error('gender')
                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Phone / WhatsApp -->
                    <div>
                        <label for="reg-phone" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.register_form.fields.phone') }} <span class="text-danger-600">*</span>
                        </label>
                        <x-filament::input.wrapper :valid="! $errors->has('phone')">
                            <x-filament::input
                                id="reg-phone"
                                type="tel"
                                wire:model="phone"
                                :placeholder="__('pmb.wizard.placeholders.phone')"
                                required
                            />
                        </x-filament::input.wrapper>
                        @error('phone')
                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Active Email -->
                    <div>
                        <label for="reg-email" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.register_form.fields.email') }} <span class="text-danger-600">*</span>
                        </label>
                        <x-filament::input.wrapper :valid="! $errors->has('email')">
                            <x-filament::input
                                id="reg-email"
                                type="email"
                                wire:model="email"
                                :placeholder="__('pmb.wizard.placeholders.email')"
                                required
                            />
                        </x-filament::input.wrapper>
                        @error('email')
                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Date of Birth -->
                    <div>
                        <label for="reg-dob" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.register_form.fields.date_of_birth') }} <span class="text-danger-600">*</span>
                        </label>
                        <x-filament::input.wrapper :valid="! $errors->has('dateOfBirth')">
                            <x-filament::input
                                id="reg-dob"
                                type="date"
                                wire:model="dateOfBirth"
                                required
                            />
                        </x-filament::input.wrapper>
                        <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                            {{ __('pmb.wizard.fields.date_of_birth_helper') }}
                        </p>
                        @error('dateOfBirth')
                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Birth Place -->
                    <div>
                        <label for="reg-birth-place" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.register_form.fields.birth_place') }} <span class="text-danger-600">*</span>
                        </label>
                        <x-filament::input.wrapper :valid="! $errors->has('birthPlace')">
                            <x-filament::input
                                id="reg-birth-place"
                                type="text"
                                wire:model="birthPlace"
                                :placeholder="__('pmb.register_form.placeholders.birth_place')"
                                required
                            />
                        </x-filament::input.wrapper>
                        @error('birthPlace')
                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Nationality -->
                    <div>
                        <label for="reg-nationality" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.register_form.fields.nationality') }} <span class="text-danger-600">*</span>
                        </label>
                        <x-filament::input.wrapper :valid="! $errors->has('nationality')">
                            <x-filament::input
                                id="reg-nationality"
                                type="text"
                                wire:model="nationality"
                                required
                            />
                        </x-filament::input.wrapper>
                        @error('nationality')
                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- National ID (NIK) -->
                    <div>
                        <label for="reg-nik" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.register_form.fields.national_id_number') }} <span class="text-danger-600">*</span>
                        </label>
                        <x-filament::input.wrapper :valid="! $errors->has('nationalIdNumber')">
                            <x-filament::input
                                id="reg-nik"
                                type="text"
                                maxlength="16"
                                wire:model="nationalIdNumber"
                                :placeholder="__('pmb.wizard.placeholders.national_id_number')"
                                required
                            />
                        </x-filament::input.wrapper>
                        @error('nationalIdNumber')
                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </x-filament::section>

            <!-- Section 2: School Origin (with cascading ref_regions Province -> Regency/City) -->
            <x-filament::section
                :heading="__('pmb.register_form.sections.school')"
                :description="__('pmb.register_form.sections.school_desc')"
                icon="heroicon-o-building-library"
                icon-color="primary"
            >
                <div class="grid gap-5 sm:grid-cols-2">
                    <!-- School Province -->
                    <div>
                        <label for="reg-school-province" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.register_form.fields.school_province') }} <span class="text-danger-600">*</span>
                        </label>
                        <x-filament::input.wrapper :valid="! $errors->has('schoolProvinceId')">
                            <x-filament::input.select
                                id="reg-school-province"
                                wire:model.live="schoolProvinceId"
                                required
                            >
                                <option value="">{{ __('pmb.register_form.placeholders.select_province') }}</option>
                                @foreach ($this->provinceOptions as $province)
                                    <option value="{{ $province['id'] }}">{{ $province['name'] }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                        @error('schoolProvinceId')
                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- School Regency / City -->
                    <div>
                        <label for="reg-school-regency" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.register_form.fields.school_regency') }} <span class="text-danger-600">*</span>
                        </label>
                        <x-filament::input.wrapper :valid="! $errors->has('schoolRegencyId')">
                            <x-filament::input.select
                                id="reg-school-regency"
                                wire:model="schoolRegencyId"
                                :disabled="! filled($schoolProvinceId)"
                                required
                            >
                                <option value="">{{ __('pmb.register_form.placeholders.select_regency') }}</option>
                                @foreach ($this->regencyOptions as $regency)
                                    <option value="{{ $regency['id'] }}">{{ $regency['name'] }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                        @error('schoolRegencyId')
                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- School Type -->
                    <div>
                        <label for="reg-school-type" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.register_form.fields.school_type') }} <span class="text-danger-600">*</span>
                        </label>
                        <x-filament::input.wrapper :valid="! $errors->has('schoolType')">
                            <x-filament::input.select id="reg-school-type" wire:model="schoolType" required>
                                @foreach ($this->schoolTypeOptions as $typeKey => $typeLabel)
                                    <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                        @error('schoolType')
                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- NPSN / School Name -->
                    <div>
                        <label for="reg-school-name" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.register_form.fields.school_npsn_name') }} <span class="text-danger-600">*</span>
                        </label>
                        <x-filament::input.wrapper :valid="! $errors->has('schoolNpsnName')">
                            <x-filament::input
                                id="reg-school-name"
                                type="text"
                                wire:model="schoolNpsnName"
                                :placeholder="__('pmb.register_form.placeholders.school_npsn_name')"
                                required
                            />
                        </x-filament::input.wrapper>
                        @error('schoolNpsnName')
                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- School Major -->
                    <div>
                        <label for="reg-school-major" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.register_form.fields.school_major') }} <span class="text-danger-600">*</span>
                        </label>
                        <x-filament::input.wrapper :valid="! $errors->has('schoolMajor')">
                            <x-filament::input.select id="reg-school-major" wire:model.live="schoolMajor" required>
                                @foreach ($this->schoolMajorOptions as $majorKey => $majorLabel)
                                    <option value="{{ $majorKey }}">{{ $majorLabel }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                        @error('schoolMajor')
                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Graduation Year -->
                    <div>
                        <label for="reg-graduation-year" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.register_form.fields.graduation_year') }} <span class="text-danger-600">*</span>
                        </label>
                        <x-filament::input.wrapper :valid="! $errors->has('graduationYear')">
                            <x-filament::input.select id="reg-graduation-year" wire:model="graduationYear" required>
                                @foreach ($this->graduationYearOptions as $year)
                                    <option value="{{ $year }}">{{ $year }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                        @error('graduationYear')
                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </x-filament::section>

            <!-- Section 3: Study Program Choices -->
            <x-filament::section
                :heading="__('pmb.register_form.sections.programs')"
                :description="__('pmb.register_form.sections.programs_desc_dynamic', ['mandatory' => $this->mandatoryProgramChoices, 'max' => $this->maxProgramChoices])"
                icon="heroicon-o-academic-cap"
                icon-color="primary"
            >
                <div class="grid gap-5 sm:grid-cols-2">
                    @if ($this->trackProgramTypes->isNotEmpty())
                        <!-- Program Type (Jenis Program) Selector -->
                        <div class="sm:col-span-2">
                            <label for="reg-program-type" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                {{ __('pmb.register_form.fields.program_type') }} <span class="text-danger-600">*</span>
                            </label>
                            <x-filament::input.wrapper :valid="! $errors->has('selectedProgramTypeId')">
                                <x-filament::input.select id="reg-program-type" wire:model.live="selectedProgramTypeId" required>
                                    @foreach ($this->trackProgramTypes as $trackProgramType)
                                        <option value="{{ $trackProgramType->getKey() }}">
                                            {{ $trackProgramType->programType?->name ?? '-' }} — {{ __('pmb.register_form.program_type_rule_summary', [
                                                'max' => $trackProgramType->max_program_choices,
                                                'mandatory' => $trackProgramType->mandatory_program_choices,
                                            ]) }}
                                        </option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                            @error('selectedProgramTypeId')
                                <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <!-- Dynamic Study Program Choice Dropdowns (1..maxProgramChoices) -->
                    @foreach ($this->programChoiceFields as $choiceField)
                        <div wire:key="program-choice-{{ $choiceField['index'] }}">
                            <label for="{{ $choiceField['input_id'] }}" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                {{ $choiceField['label'] }}
                                @if ($choiceField['is_required'])
                                    <span class="text-danger-600">*</span>
                                @endif
                            </label>
                            <x-filament::input.wrapper :valid="! $errors->has($choiceField['property'])">
                                <x-filament::input.select
                                    id="{{ $choiceField['input_id'] }}"
                                    wire:model="{{ $choiceField['property'] }}"
                                    :required="$choiceField['is_required']"
                                >
                                    <option value="">{{ $choiceField['placeholder'] }}</option>
                                    @foreach ($this->studyProgramOptions as $program)
                                        <option value="{{ $program['id'] }}">{{ $program['label'] }}</option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                            @error($choiceField['property'])
                                <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach

                    @if ($this->allowsReferral)
                        <!-- Referral / Recommendation Code (Optional) -->
                        <div class="sm:col-span-2">
                            <label for="reg-referral-code" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                {{ __('pmb.register_form.fields.referral_code') }}
                            </label>
                            <x-filament::input.wrapper :valid="! $errors->has('referralCode')">
                                <x-filament::input
                                    id="reg-referral-code"
                                    type="text"
                                    maxlength="40"
                                    wire:model="referralCode"
                                    :placeholder="__('pmb.register_form.placeholders.referral_code')"
                                />
                            </x-filament::input.wrapper>
                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                {{ __('pmb.register_form.helpers.referral_code') }}
                            </p>
                            @error('referralCode')
                                <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                </div>
            </x-filament::section>

            <!-- Submit CTA row -->
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ __('pmb.wizard.actions.already_have_account') }}
                    <a href="{{ url('/spmbfront/login') }}" class="font-semibold text-primary-600 hover:underline dark:text-primary-400">
                        {{ __('pmb.wizard.actions.login_here') }}
                    </a>
                </p>

                <x-filament::button
                    type="submit"
                    color="primary"
                    size="lg"
                    icon="heroicon-o-arrow-right"
                    icon-position="after"
                >
                    {{ __('pmb.register_form.submit_cta') }}
                </x-filament::button>
            </div>
        </form>
    </div>
</div>
