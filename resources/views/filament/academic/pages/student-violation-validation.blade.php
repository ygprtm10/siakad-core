<!-- Logic-free Validasi Pelanggaran Mahasiswa (set-validasipelanggaran) page using 100% native Filament 5 components & neutral fi-ta-* surfaces -->
<x-filament-panels::page>
    <style>
        .siakad-violation-validation-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.25rem;
            min-width: 0;
            width: 100%;
        }

        @media (min-width: 1024px) {
            .siakad-violation-validation-grid {
                grid-template-columns: minmax(19rem, 23rem) minmax(0, 1fr);
                align-items: start;
            }
        }
    </style>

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
                        {{ __('student_violation.validation_page.search.submit') }}
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        @if (! empty($this->validationSummary['has_student']))
            <!-- Side-by-Side 2-Column Layout: Left Informasi Mahasiswa, Right Data Pelanggaran -->
            <div class="siakad-violation-validation-grid">
                <!-- Left Card: Informasi Mahasiswa -->
                <x-filament::section
                    :heading="__('student_violation.validation_page.summary.heading')"
                    icon="heroicon-o-user-circle"
                    style="min-width: 0; width: 100%;"
                >
                    <dl style="display: grid; grid-template-columns: minmax(7.5rem, 9rem) minmax(0, 1fr); gap: 0.625rem 0.75rem; margin: 0; font-size: 0.875rem;">
                        @foreach ($this->validationSummary['summary_items'] as $item)
                            <dt style="font-weight: 600; opacity: 0.75;">{{ $item['label'] }}</dt>
                            <dd style="margin: 0; word-break: break-word;">
                                @if (! empty($item['badge_color']))
                                    <x-filament::badge :color="$item['badge_color']">{{ $item['value'] }}</x-filament::badge>
                                @else
                                    {{ $item['value'] }}
                                @endif
                            </dd>
                        @endforeach
                    </dl>
                </x-filament::section>

                <!-- Right Card: Data Pelanggaran -->
                <x-filament::section
                    :heading="__('student_violation.validation_page.violations.heading')"
                    icon="heroicon-o-exclamation-triangle"
                    style="min-width: 0; width: 100%;"
                >
                    @if ($this->canManage() && ! empty($this->validationSummary['violations']))
                        <x-slot name="afterHeader">
                            <x-filament::button
                                type="button"
                                color="success"
                                size="sm"
                                icon="heroicon-o-check"
                                wire:click="saveValidation"
                            >
                                {{ __('student_violation.actions.save') }}
                            </x-filament::button>
                        </x-slot>
                    @endif

                    @if (! empty($this->validationSummary['violations']))
                        <div class="fi-ta-ctn">
                            <div class="fi-ta-main">
                                <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                                    <table class="fi-ta-table siakad-ta-table" style="min-width: 58rem; width: 100%;">
                                        <thead>
                                            <tr>
                                                <th class="fi-ta-header-cell fi-align-center" style="width: 3rem;">
                                                    {{ __('student_violation.validation_page.table.no') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="min-width: 8rem;">
                                                    {{ __('student_violation.validation_page.table.period') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="min-width: 12rem;">
                                                    {{ __('student_violation.validation_page.table.type_group') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="min-width: 12rem;">
                                                    {{ __('student_violation.validation_page.table.violation') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="min-width: 10rem;">
                                                    {{ __('student_violation.validation_page.table.sanction') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="min-width: 7.5rem;">
                                                    {{ __('student_violation.validation_page.table.date') }}
                                                </th>
                                                <th class="fi-ta-header-cell fi-align-center" style="width: 4.25rem;">
                                                    {{ __('student_violation.validation_page.table.points') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="min-width: 7rem;">
                                                    {{ __('student_violation.validation_page.table.file') }}
                                                </th>
                                                <th class="fi-ta-header-cell fi-align-center" style="width: 5.5rem;">
                                                    {{ __('student_violation.validation_page.table.valid') }}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($this->validationSummary['violations'] as $row)
                                                <tr class="fi-ta-row" wire:key="student-violation-validation-row-{{ $row['id'] }}">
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
                                                    <td style="white-space: normal; vertical-align: top;">
                                                        {{ $row['sanction_name'] }}
                                                    </td>
                                                    <td style="white-space: nowrap; vertical-align: top;">
                                                        {{ $row['date_formatted'] }}
                                                    </td>
                                                    <td style="text-align: center; font-weight: 600; font-variant-numeric: tabular-nums; vertical-align: top;">
                                                        {{ $row['points'] }}
                                                    </td>
                                                    <td style="vertical-align: top;">
                                                        @if (! empty($row['file_url']))
                                                            <a
                                                                href="{{ $row['file_url'] }}"
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                class="fi-link"
                                                                style="text-decoration: underline; word-break: break-all; font-size: 0.8125rem;"
                                                            >
                                                                {{ $row['file_name'] ?? __('student_violation.validation_page.table.download_file') }}
                                                            </a>
                                                        @else
                                                            <span style="opacity: 0.65;">-</span>
                                                        @endif
                                                    </td>
                                                    <td style="text-align: center; vertical-align: top; padding-top: 0.65rem;">
                                                        <x-filament::input.checkbox
                                                            wire:model="rowForms.{{ $row['id'] }}.is_valid"
                                                            :disabled="! $this->canManage()"
                                                            :aria-label="$row['name']"
                                                        />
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
                                    {{ __('student_violation.actions.save') }}
                                </x-filament::button>
                            </div>
                        @endif
                    @else
                        <div style="text-align: center; padding: 1.5rem 1rem; font-size: 0.875rem; opacity: 0.75;">
                            <div>-</div>
                            <div style="margin-top: 0.35rem;">{{ __('student_violation.validation_page.violations.empty') }}</div>
                        </div>
                    @endif
                </x-filament::section>
            </div>
        @else
            <x-filament::callout
                color="info"
                icon="heroicon-o-information-circle"
                :description="__('student_violation.validation_page.search.empty_prompt')"
            />
        @endif
    </div>
</x-filament-panels::page>
