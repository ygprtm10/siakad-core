<!-- 3-Step Public PMB Registration Wizard powered by Filament 5 native Wizard component -->
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <!-- Wizard page heading -->
    <div class="text-center">
        <h1 class="text-3xl font-extrabold tracking-tight text-gray-950 dark:text-white">
            {{ __('pmb.wizard.title') }}
        </h1>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400 sm:text-base">
            {{ __('pmb.wizard.subtitle') }}
        </p>
    </div>

    <!-- Native Filament 5 Wizard form -->
    <form wire:submit="submit" class="mt-8">
        {{ $this->form }}
    </form>

    <x-filament-actions::modals />

    <!-- Existing applicant portal login link -->
    <p class="mt-6 text-center text-sm text-gray-500 dark:text-gray-400">
        {{ __('pmb.wizard.actions.already_have_account') }}
        <a href="{{ url('/spmbfront/login') }}" class="font-semibold text-primary-600 hover:underline dark:text-primary-400">
            {{ __('pmb.wizard.actions.login_here') }}
        </a>
    </p>
</div>
