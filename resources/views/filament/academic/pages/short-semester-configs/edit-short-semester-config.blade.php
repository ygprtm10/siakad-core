<!-- Logic-free Edit Setting Program Studi (Konfigurasi Semester Pendek) page with reactive native Filament tariff inputs -->
<x-filament-panels::page>
    <form wire:submit="saveConfig" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        {{ $this->form }}

        <x-filament::section :heading="__('short_semester.tariff_table.heading')">
            <div class="fi-ta-ctn" style="overflow-x: auto; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.3);">
                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                    <thead>
                        <tr class="fi-ta-header-row" style="border-bottom: 1px solid rgba(148, 163, 184, 0.3);">
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: center; width: 4rem; font-weight: 600;">
                                {{ __('short_semester.tariff_table.col_no') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: left; font-weight: 600;">
                                {{ __('short_semester.tariff_table.col_lecture_system') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: left; width: 18rem; font-weight: 600;">
                                {{ __('short_semester.tariff_table.col_tariff') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->tariffRowsView as $row)
                            <tr wire:key="sp-tariff-row-{{ $row['lecture_system_id'] }}" class="fi-ta-row" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: center;">
                                    {{ $row['no'] }}
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: left; font-weight: 500;">
                                    {{ $row['lecture_system_name'] }}
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.5rem 0.75rem;">
                                    <x-filament::input.wrapper :prefix="__('short_semester.tariff_table.currency_prefix')">
                                        <x-filament::input
                                            type="number"
                                            min="0"
                                            step="1000"
                                            wire:model="tariffs.{{ $row['lecture_system_id'] }}"
                                            :placeholder="__('short_semester.tariff_table.placeholder')"
                                            :aria-label="$row['lecture_system_name']"
                                        />
                                    </x-filament::input.wrapper>
                                </td>
                            </tr>
                        @empty
                            <tr class="fi-ta-row">
                                <td colspan="3" class="fi-ta-cell" style="padding: 1rem; text-align: center; opacity: 0.75;">
                                    {{ __('short_semester.tariff_table.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </form>
</x-filament-panels::page>
