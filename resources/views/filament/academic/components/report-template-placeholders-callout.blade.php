<!-- Subtle tinted info box listing supported letter number placeholder tokens -->
<div class="rounded-xl border border-info-200 bg-info-50/70 p-4 text-sm text-gray-800 dark:border-info-500/30 dark:bg-info-950/30 dark:text-gray-200">
    <div class="font-semibold text-info-800 dark:text-info-300">
        {{ __('academic.report_templates.active_student_letter.callout_title') }}
    </div>
    <p class="mt-1 text-xs text-gray-700 dark:text-gray-300">
        {{ __('academic.report_templates.active_student_letter.callout_heading') }}
    </p>

    <dl class="mt-3 space-y-1.5 text-xs sm:text-sm">
        @foreach ($placeholders as $placeholder)
            <div class="grid grid-cols-1 gap-1 sm:grid-cols-[12rem_0.75rem_1fr] sm:items-baseline">
                <dt class="font-mono font-semibold text-info-900 dark:text-info-200">
                    {{ $placeholder['token'] }}
                </dt>
                <span class="hidden text-gray-500 sm:inline dark:text-gray-400">:</span>
                <dd class="text-gray-700 dark:text-gray-300">
                    {{ $placeholder['description'] }}
                </dd>
            </div>
        @endforeach
    </dl>
</div>
