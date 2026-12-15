<x-filament-panels::page>
    <!-- Role-to-Panel Menu Permission Matrix workspace (Pengguna > Hak Akses) -->
    <div class="space-y-6">
        {{ $this->form }}

        <x-filament::section
            :heading="__('gate.access_matrix.sections.matrix')"
            :description="$this->selectedApplicationLabel . ' · ' . $this->selectedRoleLabel"
        >
            <x-slot name="afterHeader">
                <x-filament::button
                    type="button"
                    wire:click="savePermissions"
                    wire:loading.attr="disabled"
                    icon="heroicon-o-check"
                    color="primary"
                >
                    {{ __('gate.access_matrix.actions.save') }}
                </x-filament::button>
            </x-slot>

            @if ($this->hasMatrixRows)
                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-white/10">
                    <table class="fi-ta-table w-full table-auto divide-y divide-gray-200 text-start text-sm dark:divide-white/5">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-950 dark:text-white">
                                    {{ __('gate.access_matrix.columns.menu') }}
                                </th>
                                <th class="px-3 py-3 text-center font-semibold text-gray-950 dark:text-white">
                                    <label class="inline-flex cursor-pointer flex-col items-center gap-1">
                                        <span class="text-xs">{{ __('gate.access_matrix.columns.select_all') }}</span>
                                        <x-filament::input.checkbox
                                            wire:click="toggleAll"
                                            :checked="(bool) ($columnToggles['all'] ?? false)"
                                        />
                                    </label>
                                </th>
                                <th class="px-3 py-3 text-center font-semibold text-gray-950 dark:text-white">
                                    <label class="inline-flex cursor-pointer flex-col items-center gap-1">
                                        <span class="text-xs">{{ __('gate.access_matrix.columns.read') }}</span>
                                        <x-filament::input.checkbox
                                            wire:click="toggleColumn('can_read')"
                                            :checked="(bool) ($columnToggles['can_read'] ?? false)"
                                        />
                                    </label>
                                </th>
                                <th class="px-3 py-3 text-center font-semibold text-gray-950 dark:text-white">
                                    <label class="inline-flex cursor-pointer flex-col items-center gap-1">
                                        <span class="text-xs">{{ __('gate.access_matrix.columns.insert') }}</span>
                                        <x-filament::input.checkbox
                                            wire:click="toggleColumn('can_insert')"
                                            :checked="(bool) ($columnToggles['can_insert'] ?? false)"
                                        />
                                    </label>
                                </th>
                                <th class="px-3 py-3 text-center font-semibold text-gray-950 dark:text-white">
                                    <label class="inline-flex cursor-pointer flex-col items-center gap-1">
                                        <span class="text-xs">{{ __('gate.access_matrix.columns.update') }}</span>
                                        <x-filament::input.checkbox
                                            wire:click="toggleColumn('can_update')"
                                            :checked="(bool) ($columnToggles['can_update'] ?? false)"
                                        />
                                    </label>
                                </th>
                                <th class="px-3 py-3 text-center font-semibold text-gray-950 dark:text-white">
                                    <label class="inline-flex cursor-pointer flex-col items-center gap-1">
                                        <span class="text-xs">{{ __('gate.access_matrix.columns.delete') }}</span>
                                        <x-filament::input.checkbox
                                            wire:click="toggleColumn('can_delete')"
                                            :checked="(bool) ($columnToggles['can_delete'] ?? false)"
                                        />
                                    </label>
                                </th>
                                <th class="px-3 py-3 text-center font-semibold text-gray-950 dark:text-white">
                                    <label class="inline-flex cursor-pointer flex-col items-center gap-1">
                                        <span class="text-xs">{{ __('gate.access_matrix.columns.validate') }}</span>
                                        <x-filament::input.checkbox
                                            wire:click="toggleColumn('can_validate')"
                                            :checked="(bool) ($columnToggles['can_validate'] ?? false)"
                                        />
                                    </label>
                                </th>
                                <th class="px-3 py-3 text-center font-semibold text-gray-950 dark:text-white">
                                    <label class="inline-flex cursor-pointer flex-col items-center gap-1">
                                        <span class="text-xs">{{ __('gate.access_matrix.columns.other') }}</span>
                                        <x-filament::input.checkbox
                                            wire:click="toggleColumn('can_other')"
                                            :checked="(bool) ($columnToggles['can_other'] ?? false)"
                                        />
                                    </label>
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @foreach ($matrixRows as $index => $row)
                                @if ($row['is_group_header'])
                                    <tr
                                        wire:key="matrix-group-{{ $filters['panel_id'] ?? 'none' }}-{{ $filters['role_id'] ?? 'none' }}-{{ $row['menu_key'] }}"
                                        class="bg-gray-50/80 dark:bg-white/5"
                                    >
                                        <td class="px-4 py-2.5 font-semibold text-gray-950 dark:text-white">
                                            {{ $row['menu_label'] }}
                                        </td>
                                        <td colspan="7" class="px-3 py-2.5">
                                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-200">
                                                <x-filament::input.checkbox
                                                    wire:model.live="matrixRows.{{ $index }}.show_in_menu"
                                                />
                                                <span>{{ __('gate.access_matrix.columns.show_in_menu') }}</span>
                                            </label>
                                        </td>
                                    </tr>
                                @else
                                    <tr
                                        wire:key="matrix-item-{{ $filters['panel_id'] ?? 'none' }}-{{ $filters['role_id'] ?? 'none' }}-{{ $row['menu_key'] }}"
                                        class="hover:bg-gray-50/50 dark:hover:bg-white/5"
                                    >
                                        <td class="py-2.5 pl-8 pr-4 text-gray-800 dark:text-gray-200">
                                            {{ $row['menu_label'] }}
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            <x-filament::input.checkbox
                                                wire:click="toggleRow({{ $index }})"
                                                :checked="(bool) ($row['row_all'] ?? false)"
                                            />
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            <x-filament::input.checkbox
                                                wire:model.live="matrixRows.{{ $index }}.can_read"
                                            />
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            <x-filament::input.checkbox
                                                wire:model.live="matrixRows.{{ $index }}.can_insert"
                                            />
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            <x-filament::input.checkbox
                                                wire:model.live="matrixRows.{{ $index }}.can_update"
                                            />
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            <x-filament::input.checkbox
                                                wire:model.live="matrixRows.{{ $index }}.can_delete"
                                            />
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            <x-filament::input.checkbox
                                                wire:model.live="matrixRows.{{ $index }}.can_validate"
                                            />
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            <x-filament::input.checkbox
                                                wire:model.live="matrixRows.{{ $index }}.can_other"
                                            />
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                    {{ __('gate.access_matrix.empty') }}
                </p>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
