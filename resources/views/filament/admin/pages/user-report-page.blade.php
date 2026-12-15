<x-filament-panels::page>
    <!-- Filter controls and action toolbar for User List Report -->
    <div class="space-y-6">
        <form wire:submit.prevent="previewReport" class="space-y-4">
            {{ $this->form }}

            <div class="flex flex-wrap items-center gap-3">
                <x-filament::button type="submit" icon="heroicon-o-eye" color="primary">
                    {{ __('gate.user_report.actions.preview') }}
                </x-filament::button>

                <x-filament::button
                    tag="a"
                    :href="$this->exportUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    icon="heroicon-o-arrow-top-right-on-square"
                    color="info"
                >
                    {{ __('gate.user_report.actions.open_new_tab') }}
                </x-filament::button>
            </div>
        </form>

        @if ($this->hasPreview)
            <x-filament::section :heading="__('gate.user_report.sections.preview')">
                <!-- Optional institutional letterhead preview driven by CampusSettings -->
                @if ($this->reportData['use_letterhead'])
                    <div class="mb-6 border-b-2 border-gray-900 pb-4 text-center dark:border-gray-200">
                        @if ($this->reportData['campus']['foundation_name'])
                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                {{ $this->reportData['campus']['foundation_name'] }}
                            </p>
                        @endif
                        <h2 class="text-lg font-bold uppercase text-gray-950 dark:text-white">
                            {{ $this->reportData['campus']['letterhead_title'] }}
                        </h2>
                        @if ($this->reportData['campus']['letterhead_subtitle'])
                            <p class="text-sm text-gray-600 dark:text-gray-300">
                                {{ $this->reportData['campus']['letterhead_subtitle'] }}
                            </p>
                        @endif
                        @if ($this->reportData['campus']['address'])
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $this->reportData['campus']['address'] }}
                            </p>
                        @endif
                        @if ($this->reportData['campus']['contact_line'])
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $this->reportData['campus']['contact_line'] }}
                            </p>
                        @endif
                    </div>
                @endif

                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-gray-950 dark:text-white">
                            {{ $this->reportData['document_title'] }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ __('gate.user_report.filters.role') }}: {{ $this->reportData['filters']['role'] }}
                            &middot;
                            {{ __('gate.user_report.filters.work_unit') }}: {{ $this->reportData['filters']['work_unit'] }}
                            &middot;
                            {{ __('gate.user_report.filters.status') }}: {{ $this->reportData['filters']['status'] }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <x-filament::badge color="gray">
                            {{ __('gate.user_report.labels.total_users') }}: {{ $this->reportData['total_count'] }}
                        </x-filament::badge>
                        <x-filament::badge color="success">
                            {{ __('gate.user_report.labels.active_users') }}: {{ $this->reportData['active_count'] }}
                        </x-filament::badge>
                        <x-filament::badge color="danger">
                            {{ __('gate.user_report.labels.inactive_users') }}: {{ $this->reportData['inactive_count'] }}
                        </x-filament::badge>
                    </div>
                </div>

                <!-- Native styled Filament table preview -->
                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-white/10">
                    <table class="fi-ta-table w-full table-auto divide-y divide-gray-200 text-start text-sm dark:divide-white/5">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-3 py-2.5 text-left font-semibold text-gray-950 dark:text-white">{{ __('gate.user_report.columns.number') }}</th>
                                <th class="px-3 py-2.5 text-left font-semibold text-gray-950 dark:text-white">{{ __('gate.users.fields.username_short') }}</th>
                                <th class="px-3 py-2.5 text-left font-semibold text-gray-950 dark:text-white">{{ __('gate.users.fields.display_name') }}</th>
                                <th class="px-3 py-2.5 text-left font-semibold text-gray-950 dark:text-white">{{ __('gate.users.fields.email') }}</th>
                                <th class="px-3 py-2.5 text-left font-semibold text-gray-950 dark:text-white">{{ __('gate.users.fields.status') }}</th>
                                <th class="px-3 py-2.5 text-left font-semibold text-gray-950 dark:text-white">{{ __('gate.users.fields.role_user') }}</th>
                                <th class="px-3 py-2.5 text-left font-semibold text-gray-950 dark:text-white">{{ __('gate.work_units.label') }}</th>
                                <th class="px-3 py-2.5 text-left font-semibold text-gray-950 dark:text-white">{{ __('gate.users.fields.last_login_at') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse ($this->reportData['rows'] as $row)
                                <tr>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $row['number'] }}</td>
                                    <td class="px-3 py-2 font-mono text-xs text-gray-700 dark:text-gray-200">{{ $row['username'] }}</td>
                                    <td class="px-3 py-2 font-medium text-gray-950 dark:text-white">{{ $row['name'] }}</td>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $row['email'] }}</td>
                                    <td class="px-3 py-2">
                                        <x-filament::badge :color="$row['is_active'] ? 'success' : 'danger'">
                                            {{ $row['status_label'] }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $row['roles_label'] }}</td>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $row['work_units_label'] }}</td>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $row['last_login_at'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                                        {{ __('gate.user_report.labels.empty') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
