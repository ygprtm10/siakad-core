<!-- Dynamic employee status code legend footer rendered from ref_employee_active_statuses -->
@if (! empty($statuses))
    <div class="rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-xs dark:border-white/10 dark:bg-gray-900">
        <div class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
            {{ $heading }}
        </div>
        <div class="grid grid-cols-2 gap-x-6 gap-y-1 text-xs text-gray-700 sm:grid-cols-3 lg:grid-cols-4 dark:text-gray-300">
            @foreach ($statuses as $status)
                <div class="flex items-baseline gap-1.5">
                    <span class="font-semibold text-gray-950 dark:text-white">{{ $status['code'] }}</span>
                    <span class="text-gray-400">:</span>
                    <span>{{ $status['name'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endif
