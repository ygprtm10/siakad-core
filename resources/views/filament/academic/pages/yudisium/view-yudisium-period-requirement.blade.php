<!-- Logic-free ViewYudisiumPeriodRequirement page (100% native Filament 5 components & neutral fi-ta-* surface) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
        >
            <ul style="margin: 0; padding-left: 1.25rem; list-style-type: disc; display: grid; gap: 0.25rem; font-size: 0.875rem;">
                <li>{{ __('yudisium.period_requirements.callout.bullet_1') }}</li>
                <li>
                    {{ __('yudisium.period_requirements.callout.bullet_2_prefix') }}
                    <a
                        href="{{ $this->requirementsIndexUrl }}"
                        class="fi-link"
                        style="text-decoration: underline; font-weight: 600;"
                    >
                        {{ __('yudisium.period_requirements.callout.bullet_2_link') }}
                    </a>
                </li>
            </ul>
        </x-filament::callout>

        <x-filament::section style="min-width: 0; width: 100%;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem 2rem; font-size: 0.875rem;">
                <dl style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem 0.75rem; margin: 0;">
                    <dt style="font-weight: 600; opacity: 0.75;">
                        {{ __('yudisium.period_requirements.fields.academic_period') }}
                    </dt>
                    <dd style="margin: 0; font-weight: 500;">
                        {{ $this->detail['academic_period_name'] ?? '-' }}
                    </dd>
                </dl>

                <dl style="display: grid; grid-template-columns: minmax(7rem, 9rem) minmax(0, 1fr); gap: 0.5rem 0.75rem; margin: 0;">
                    <dt style="font-weight: 600; opacity: 0.75;">
                        {{ __('yudisium.period_requirements.fields.unit') }}
                    </dt>
                    <dd style="margin: 0; font-weight: 500;">
                        {{ $this->detail['unit_label'] ?? '-' }}
                    </dd>
                </dl>
            </div>
        </x-filament::section>

        <x-filament::section :heading="__('yudisium.period_requirements.sections.items_heading')" style="min-width: 0; width: 100%;">
            @if (! empty($this->detail['items']))
                <div class="fi-ta-ctn">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                            <table class="fi-ta-table siakad-ta-table" style="min-width: 44rem; width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="min-width: 15rem;">
                                            {{ __('yudisium.period_requirements.columns.requirement_name') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 15rem;">
                                            {{ __('yudisium.period_requirements.columns.description') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 7.5rem;">
                                            {{ __('yudisium.period_requirements.columns.upload') }}
                                        </th>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 9rem;">
                                            {{ __('yudisium.period_requirements.columns.is_required') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->detail['items'] as $item)
                                        <tr class="fi-ta-row">
                                            <td style="white-space: normal; font-weight: 500;">{{ $item['name'] }}</td>
                                            <td style="white-space: normal;">{{ $item['description'] }}</td>
                                            <td style="text-align: center;">
                                                @if ($item['requires_upload'])
                                                    <span style="display: inline-flex; justify-content: center; color: #16a34a;">
                                                        <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.25rem; height: 1.25rem;" />
                                                    </span>
                                                @else
                                                    <span style="display: inline-flex; justify-content: center; color: #dc2626;">
                                                        <x-filament::icon icon="heroicon-m-x-circle" style="width: 1.25rem; height: 1.25rem;" />
                                                    </span>
                                                @endif
                                            </td>
                                            <td style="text-align: center;">
                                                @if ($item['is_required'])
                                                    <span style="display: inline-flex; justify-content: center; color: #16a34a;">
                                                        <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.25rem; height: 1.25rem;" />
                                                    </span>
                                                @else
                                                    <span style="display: inline-flex; justify-content: center; color: #dc2626;">
                                                        <x-filament::icon icon="heroicon-m-x-circle" style="width: 1.25rem; height: 1.25rem;" />
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @else
                <x-filament::callout
                    color="info"
                    icon="heroicon-o-information-circle"
                    :description="__('yudisium.period_requirements.empty_items')"
                />
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
