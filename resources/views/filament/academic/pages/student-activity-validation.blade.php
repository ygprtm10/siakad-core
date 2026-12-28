<!-- Logic-free Validasi Aktivitas Mahasiswa (set-validasiaktivitas) page using 100% native Filament 5 components & neutral fi-ta-* surfaces -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Search Bar -->
        <x-filament::section compact style="min-width: 0; width: 100%;">
            <form wire:submit="searchStudent" style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 0.875rem;">
                <div style="flex: 1 1 20rem; min-width: 0;">
                    {{ $this->form }}
                </div>

                <div style="flex-shrink: 0; padding-bottom: 0.125rem;">
                    <x-filament::button
                        type="submit"
                        color="primary"
                        icon="heroicon-o-magnifying-glass"
                    >
                        {{ __('student_activity.validation_page.search.submit') }}
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        <!-- 2-Column Student Summary Card -->
        @if (! empty($this->validationSummary['has_student']))
            <x-filament::section
                :heading="__('student_activity.validation_page.summary.heading')"
                icon="heroicon-o-user-circle"
                style="min-width: 0; width: 100%;"
            >
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem 2rem;">
                    <dl style="display: grid; grid-template-columns: minmax(8.5rem, 10.5rem) minmax(0, 1fr); gap: 0.5rem 0.75rem; margin: 0; font-size: 0.875rem;">
                        @foreach ($this->validationSummary['summary_left'] as $item)
                            <dt style="font-weight: 600; opacity: 0.75;">{{ $item['label'] }}</dt>
                            <dd style="margin: 0; word-break: break-word;">
                                @if (! empty($item['highlight']))
                                    <x-filament::badge color="primary">{{ $item['value'] }}</x-filament::badge>
                                @else
                                    {{ $item['value'] }}
                                @endif
                            </dd>
                        @endforeach
                    </dl>

                    <dl style="display: grid; grid-template-columns: minmax(8.5rem, 10.5rem) minmax(0, 1fr); gap: 0.5rem 0.75rem; margin: 0; font-size: 0.875rem;">
                        @foreach ($this->validationSummary['summary_right'] as $item)
                            <dt style="font-weight: 600; opacity: 0.75;">{{ $item['label'] }}</dt>
                            <dd style="margin: 0; word-break: break-word;">
                                @if (! empty($item['highlight']))
                                    <x-filament::badge color="success">{{ $item['value'] }}</x-filament::badge>
                                @else
                                    {{ $item['value'] }}
                                @endif
                            </dd>
                        @endforeach
                    </dl>
                </div>
            </x-filament::section>

            <!-- Data Aktivitas Section -->
            <x-filament::section
                :heading="__('student_activity.validation_page.activities.heading')"
                icon="heroicon-o-clipboard-document-check"
                style="min-width: 0; width: 100%;"
            >
                @if ($this->canManage() && ! empty($this->validationSummary['activities']))
                    <x-slot name="afterHeader">
                        <x-filament::button
                            type="button"
                            color="success"
                            size="sm"
                            icon="heroicon-o-check"
                            wire:click="saveValidation"
                        >
                            {{ __('student_activity.actions.save') }}
                        </x-filament::button>
                    </x-slot>
                @endif

                @if (! empty($this->validationSummary['activities']))
                    <div class="fi-ta-ctn">
                        <div class="fi-ta-main">
                            <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                                <table class="fi-ta-table siakad-ta-table" style="min-width: 72rem; width: 100%;">
                                    <thead>
                                        <tr>
                                            <th class="fi-ta-header-cell fi-align-center" style="width: 3.25rem;">
                                                {{ __('student_activity.validation_page.table.no') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="min-width: 8.5rem;">
                                                {{ __('student_activity.validation_page.table.period') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="min-width: 14rem;">
                                                {{ __('student_activity.validation_page.table.type_group') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="min-width: 14rem;">
                                                {{ __('student_activity.validation_page.table.activity_name') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="min-width: 10.5rem;">
                                                {{ __('student_activity.validation_page.table.date') }}
                                            </th>
                                            <th class="fi-ta-header-cell fi-align-center" style="width: 4.5rem;">
                                                {{ __('student_activity.validation_page.table.points') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="min-width: 9rem;">
                                                {{ __('student_activity.validation_page.table.document') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="min-width: 11rem;">
                                                {{ __('student_activity.validation_page.table.valid') }}
                                            </th>
                                            <th class="fi-ta-header-cell fi-align-center" style="width: 7.5rem;">
                                                {{ __('student_activity.validation_page.table.show_in_skpi') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="min-width: 13rem;">
                                                {{ __('student_activity.validation_page.table.notes') }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($this->validationSummary['activities'] as $row)
                                            <tr class="fi-ta-row" wire:key="student-activity-validation-row-{{ $row['id'] }}">
                                                <td style="text-align: center; font-variant-numeric: tabular-nums; vertical-align: top;">
                                                    {{ $row['no'] }}
                                                </td>
                                                <td style="white-space: nowrap; vertical-align: top;">
                                                    {{ $row['period_name'] }}
                                                </td>
                                                <td style="white-space: normal; vertical-align: top;">
                                                    {{ $row['type_and_group_label'] }}
                                                </td>
                                                <td style="white-space: normal; font-weight: 500; vertical-align: top;">
                                                    {{ $row['name'] }}
                                                </td>
                                                <td style="white-space: nowrap; vertical-align: top;">
                                                    {{ $row['date_range'] }}
                                                </td>
                                                <td style="text-align: center; font-weight: 600; font-variant-numeric: tabular-nums; vertical-align: top;">
                                                    {{ $row['points'] }}
                                                </td>
                                                <td style="vertical-align: top;">
                                                    <div style="display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.8125rem;">
                                                        @if (! empty($row['file_url']))
                                                            <a
                                                                href="{{ $row['file_url'] }}"
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                class="fi-link"
                                                                style="text-decoration: underline; word-break: break-all;"
                                                            >
                                                                {{ $row['file_name'] ?? __('student_activity.actions.download_document') }}
                                                            </a>
                                                        @endif

                                                        @if (! empty($row['external_link']))
                                                            <a
                                                                href="{{ $row['external_link'] }}"
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                class="fi-link"
                                                                style="text-decoration: underline; word-break: break-all;"
                                                            >
                                                                {{ __('student_activity.actions.open_link') }}
                                                            </a>
                                                        @endif

                                                        @if (empty($row['file_url']) && empty($row['external_link']))
                                                            <span style="opacity: 0.65;">-</span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td style="vertical-align: top;">
                                                    <x-filament::input.wrapper>
                                                        <x-filament::input.select
                                                            wire:model="rowForms.{{ $row['id'] }}.validation_status"
                                                            :disabled="! $this->canManage()"
                                                            :aria-label="$row['name']"
                                                        >
                                                            @foreach ($this->validationStatusOptions as $statusValue => $statusLabel)
                                                                <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                                                            @endforeach
                                                        </x-filament::input.select>
                                                    </x-filament::input.wrapper>
                                                </td>
                                                <td style="text-align: center; vertical-align: top; padding-top: 0.85rem;">
                                                    <x-filament::input.checkbox
                                                        wire:model="rowForms.{{ $row['id'] }}.show_in_skpi"
                                                        :disabled="! $this->canManage()"
                                                        :aria-label="__('student_activity.validation_page.table.show_in_skpi')"
                                                    />
                                                </td>
                                                <td style="vertical-align: top;">
                                                    <x-filament::input.wrapper>
                                                        <x-filament::input
                                                            type="text"
                                                            wire:model="rowForms.{{ $row['id'] }}.notes"
                                                            :disabled="! $this->canManage()"
                                                            :placeholder="__('student_activity.validation_page.table.notes_placeholder')"
                                                            :aria-label="__('student_activity.validation_page.table.notes')"
                                                        />
                                                    </x-filament::input.wrapper>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    @if ($this->canManage())
                        <div style="display: flex; justify-content: flex-end; margin-top: 1rem;">
                            <x-filament::button
                                type="button"
                                color="success"
                                icon="heroicon-o-check"
                                wire:click="saveValidation"
                            >
                                {{ __('student_activity.actions.save') }}
                            </x-filament::button>
                        </div>
                    @endif
                @else
                    <div style="text-align: center; padding: 1.5rem 1rem; font-size: 0.875rem; opacity: 0.75;">
                        <div>-</div>
                        <div style="margin-top: 0.35rem;">{{ __('student_activity.validation_page.activities.empty') }}</div>
                    </div>
                @endif
            </x-filament::section>
        @else
            <x-filament::callout
                color="info"
                icon="heroicon-o-information-circle"
                :description="__('student_activity.validation_page.search.empty_prompt')"
            />
        @endif
    </div>
</x-filament-panels::page>
