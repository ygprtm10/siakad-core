@props(['offering'])

<!-- SEVIMA-exact Registration Track Card with solid-primary header box, 4-row summary, and outlined CTA -->
<article class="flex flex-col justify-between rounded-2xl bg-white p-4 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <div>
        <!-- Top solid-primary header box -->
        <div class="rounded-xl bg-primary-600 p-4 text-white dark:bg-primary-900">
            <!-- Top badge row: status pill + optional Promo & KIP-K badges -->
            <div class="flex flex-wrap items-center gap-1.5">
                <span @class([
                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
                    'bg-emerald-600 text-white' => $offering['status'] === 'open',
                    'bg-gray-200 text-gray-800' => $offering['status'] === 'closed',
                    'bg-white/20 text-white' => $offering['status'] === 'upcoming',
                ])>
                    {{ $offering['status_label'] }}
                </span>

                @if ($offering['is_promo'])
                    <span class="inline-flex items-center rounded-full bg-white px-2.5 py-0.5 text-[11px] font-semibold text-primary-700">
                        {{ __('pmb.tracks.promo_badge') }}
                    </span>
                @endif

                @if ($offering['is_kipk'])
                    <span class="inline-flex items-center rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-semibold text-white ring-1 ring-white/40">
                        {{ __('pmb.tracks.kipk_badge') }}
                    </span>
                @endif
            </div>

            <!-- Track title -->
            <h3 class="mt-3 text-base font-bold leading-snug text-white">
                <a
                    href="{{ $offering['is_closed'] ? $offering['interest_url'] : $offering['detail_url'] }}"
                    class="transition hover:underline"
                >
                    {{ $offering['track_name'] }}
                </a>
            </h3>

            <!-- Compact subtitle -->
            <p class="mt-1 line-clamp-2 text-xs text-white/90">
                {{ $offering['wave_name'] }} &middot; {{ $offering['academic_period_name'] }}
            </p>

            <!-- Registration window -->
            <p class="mt-2 text-xs font-medium text-white/95">
                {{ __('pmb.tracks.registration_prefix') }}: {{ $offering['schedule_label'] }}
            </p>
        </div>

        <!-- Middle 4-row key-value summary with aligned colons -->
        <dl class="mt-4 space-y-2.5 px-1 text-sm">
            <div class="grid grid-cols-[7.25rem_0.75rem_1fr] items-baseline gap-1">
                <dt class="text-gray-500 dark:text-gray-400">{{ __('pmb.tracks.card_start_lecture') }}</dt>
                <span class="text-gray-400 dark:text-gray-500" aria-hidden="true">:</span>
                <dd class="font-medium text-gray-900 dark:text-white">{{ $offering['start_lecture_label'] }}</dd>
            </div>

            <div class="grid grid-cols-[7.25rem_0.75rem_1fr] items-baseline gap-1">
                <dt class="text-gray-500 dark:text-gray-400">{{ __('pmb.tracks.card_degree') }}</dt>
                <span class="text-gray-400 dark:text-gray-500" aria-hidden="true">:</span>
                <dd class="font-medium text-gray-900 dark:text-white">{{ $offering['degree_level'] }}</dd>
            </div>

            <div class="grid grid-cols-[7.25rem_0.75rem_1fr] items-baseline gap-1">
                <dt class="text-gray-500 dark:text-gray-400">{{ __('pmb.tracks.card_form_fee') }}</dt>
                <span class="text-gray-400 dark:text-gray-500" aria-hidden="true">:</span>
                <dd @class([
                    'font-bold',
                    'text-emerald-600 dark:text-emerald-400' => $offering['is_free'],
                    'text-primary-600 dark:text-primary-400' => ! $offering['is_free'],
                ])>
                    {{ $offering['effective_fee_label'] }}
                </dd>
            </div>

            <div class="grid grid-cols-[7.25rem_0.75rem_1fr] items-baseline gap-1">
                <dt class="text-gray-500 dark:text-gray-400">{{ __('pmb.tracks.card_learning_system') }}</dt>
                <span class="text-gray-400 dark:text-gray-500" aria-hidden="true">:</span>
                <dd class="font-medium text-gray-900 dark:text-white">{{ $offering['learning_system'] }}</dd>
            </div>
        </dl>
    </div>

    <!-- Bottom full-width outlined CTA button -->
    <div class="mt-5">
        @if ($offering['is_closed'])
            <a
                href="{{ $offering['interest_url'] }}"
                class="block w-full rounded-xl border border-primary-600 py-2.5 text-center text-sm font-semibold text-primary-600 transition hover:bg-primary-50 dark:border-primary-400 dark:text-primary-400 dark:hover:bg-primary-950/50"
            >
                {{ __('pmb.tracks.register_as_interest') }}
            </a>
        @else
            <a
                href="{{ $offering['detail_url'] }}"
                class="block w-full rounded-xl border border-primary-600 py-2.5 text-center text-sm font-semibold text-primary-600 transition hover:bg-primary-50 dark:border-primary-400 dark:text-primary-400 dark:hover:bg-primary-950/50"
            >
                {{ __('pmb.tracks.register_now_card') }}
            </a>
        @endif
    </div>
</article>
