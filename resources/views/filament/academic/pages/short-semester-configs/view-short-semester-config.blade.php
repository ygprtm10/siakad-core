<!-- Logic-free Detail Setting Program Studi (Konfigurasi Semester Pendek) page -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <x-filament::section>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.85rem 2rem; font-size: 0.875rem;">
                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <div style="display: grid; grid-template-columns: minmax(10rem, 12rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.fields.unit') }}</span>
                        <span style="font-weight: 600;">{{ $this->detailViewData['unit_name'] ?? '-' }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(10rem, 12rem) minmax(0, 1fr); gap: 0.5rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.fields.is_open') }}</span>
                        <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                            @if (! empty($this->detailViewData['is_open']))
                                <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.25rem; height: 1.25rem; color: #16a34a;" />
                                <span style="font-weight: 600;">{{ __('short_semester.boolean.yes') }}</span>
                            @else
                                <x-filament::icon icon="heroicon-m-x-circle" style="width: 1.25rem; height: 1.25rem; color: #dc2626;" />
                                <span>{{ __('short_semester.boolean.no') }}</span>
                            @endif
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(10rem, 12rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.fields.course_scope') }}</span>
                        <span>{{ $this->detailViewData['course_scope_label'] ?? '-' }}</span>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.fields.lecture_systems') }}</span>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.5rem 1rem;">
                        @foreach ($this->detailViewData['system_statuses'] ?? [] as $system)
                            <div style="display: inline-flex; align-items: center; gap: 0.45rem;">
                                @if (! empty($system['enabled']))
                                    <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.125rem; height: 1.125rem; color: #16a34a; flex-shrink: 0;" />
                                @else
                                    <x-filament::icon icon="heroicon-m-x-circle" style="width: 1.125rem; height: 1.125rem; color: #dc2626; flex-shrink: 0;" />
                                @endif
                                <span>{{ $system['name'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </x-filament::section>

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
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: right; width: 14rem; font-weight: 600;">
                                {{ __('short_semester.tariff_table.col_tariff') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->detailViewData['tariff_rows'] ?? [] as $row)
                            <tr class="fi-ta-row" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: center;">
                                    {{ $row['no'] }}
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: left; font-weight: 500;">
                                    {{ $row['lecture_system_name'] }}
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: right; font-weight: 600;">
                                    {{ $row['tariff_formatted'] }}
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
    </div>
</x-filament-panels::page>
