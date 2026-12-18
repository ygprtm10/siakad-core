<!-- Grouped study program lecture date overrides for an academic period (read-only and editable modes) -->
<div class="space-y-4">
    <!-- Amber warning callout explaining when per-study-program date overrides are needed -->
    <div class="rounded-xl border border-warning-300 bg-warning-50/80 p-4 text-sm text-warning-900 dark:border-warning-500/40 dark:bg-warning-950/30 dark:text-warning-200">
        <div class="flex items-start gap-3">
            <x-filament::icon
                icon="heroicon-o-exclamation-triangle"
                class="mt-0.5 h-5 w-5 shrink-0 text-warning-600 dark:text-warning-400"
            />
            <p class="leading-relaxed">
                {{ __('academic.academic_periods.callout.study_program_dates') }}
            </p>
        </div>
    </div>

    @if (empty($facultyGroups))
        <div class="rounded-xl border border-gray-200 bg-gray-50 p-6 text-center text-sm text-gray-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-400">
            {{ __('academic.academic_periods.empty.study_programs') }}
        </div>
    @else
        <!-- Faculty-grouped study program lecture date table -->
        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
            <table class="w-full table-auto divide-y divide-gray-200 text-left text-sm dark:divide-white/10">
                <thead class="bg-gray-50 dark:bg-white/5">
                    <tr>
                        <th class="w-32 px-4 py-3 font-semibold text-gray-700 dark:text-gray-200">
                            {{ __('academic.academic_periods.columns.study_program_code') }}
                        </th>
                        <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-200">
                            {{ __('academic.academic_periods.columns.study_program_name') }}
                        </th>
                        <th class="w-56 px-4 py-3 font-semibold text-gray-700 dark:text-gray-200">
                            {{ __('academic.academic_periods.columns.study_program_lecture_start') }}
                        </th>
                        <th class="w-56 px-4 py-3 font-semibold text-gray-700 dark:text-gray-200">
                            {{ __('academic.academic_periods.columns.study_program_lecture_end') }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white dark:divide-white/10 dark:bg-gray-900">
                    @foreach ($facultyGroups as $group)
                        <!-- Faculty group header row -->
                        <tr class="bg-gray-100/90 dark:bg-white/10">
                            <td colspan="4" class="px-4 py-2.5 text-xs font-bold uppercase tracking-wide text-gray-800 dark:text-gray-100">
                                {{ $group['faculty_code'] }} — {{ $group['faculty_name'] }}
                            </td>
                        </tr>

                        @foreach ($group['programs'] as $program)
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-white/5">
                                <td class="px-4 py-2.5 font-mono text-xs font-medium text-gray-700 dark:text-gray-300">
                                    {{ $program['code'] }}
                                </td>
                                <td class="px-4 py-2.5 text-gray-900 dark:text-gray-100">
                                    {{ $program['name'] }}
                                </td>
                                <td class="px-4 py-2.5">
                                    @if ($editable)
                                        <input
                                            type="date"
                                            wire:model="studyProgramDates.{{ $program['id'] }}.lecture_start_date"
                                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-900 shadow-xs transition focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/20 dark:bg-white/5 dark:text-white dark:focus:border-primary-400"
                                        />
                                        @error('studyProgramDates.' . $program['id'] . '.lecture_start_date')
                                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                        @enderror
                                    @else
                                        <span class="text-gray-700 dark:text-gray-300">
                                            {{ $program['lecture_start_formatted'] ?? '-' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5">
                                    @if ($editable)
                                        <input
                                            type="date"
                                            wire:model="studyProgramDates.{{ $program['id'] }}.lecture_end_date"
                                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-900 shadow-xs transition focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/20 dark:bg-white/5 dark:text-white dark:focus:border-primary-400"
                                        />
                                        @error('studyProgramDates.' . $program['id'] . '.lecture_end_date')
                                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                        @enderror
                                    @else
                                        <span class="text-gray-700 dark:text-gray-300">
                                            {{ $program['lecture_end_formatted'] ?? '-' }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
