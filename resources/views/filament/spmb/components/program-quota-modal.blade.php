<!-- Native Blade view for Rekomendasi Prodi Quota Summary Modal -->
<div class="space-y-4">
    @if ($rows === [])
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ __('spmb.graduation.recommendations.quota_modal.empty') }}
        </p>
    @else
        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="w-full divide-y divide-gray-200 text-left text-sm dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-800/60">
                    <tr>
                        <th class="px-4 py-2.5 font-semibold text-gray-700 dark:text-gray-200">
                            {{ __('spmb.graduation.recommendations.quota_modal.columns.track') }}
                        </th>
                        <th class="px-4 py-2.5 font-semibold text-gray-700 dark:text-gray-200">
                            {{ __('spmb.graduation.recommendations.quota_modal.columns.study_program') }}
                        </th>
                        <th class="px-4 py-2.5 text-right font-semibold text-gray-700 dark:text-gray-200">
                            {{ __('spmb.graduation.recommendations.quota_modal.columns.quota') }}
                        </th>
                        <th class="px-4 py-2.5 text-right font-semibold text-gray-700 dark:text-gray-200">
                            {{ __('spmb.graduation.recommendations.quota_modal.columns.accepted') }}
                        </th>
                        <th class="px-4 py-2.5 text-right font-semibold text-gray-700 dark:text-gray-200">
                            {{ __('spmb.graduation.recommendations.quota_modal.columns.remaining') }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-900">
                    @foreach ($rows as $row)
                        <tr>
                            <td class="px-4 py-2.5 text-gray-600 dark:text-gray-300">
                                {{ $row['track_name'] }}
                            </td>
                            <td class="px-4 py-2.5 font-medium text-gray-900 dark:text-gray-100">
                                {{ $row['program_name'] }}
                            </td>
                            <td class="px-4 py-2.5 text-right font-medium text-gray-900 dark:text-gray-100">
                                {{ $row['quota'] !== null ? number_format($row['quota'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-4 py-2.5 text-right font-semibold text-success-600 dark:text-success-400">
                                {{ number_format($row['accepted'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-2.5 text-right font-semibold text-primary-600 dark:text-primary-400">
                                {{ $row['remaining'] !== null ? number_format($row['remaining'], 0, ',', '.') : '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
