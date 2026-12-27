<!-- Logic-free ViewYudisiumPeriod page (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @if (! empty($this->detail['has_participants']))
            <x-filament::callout
                color="info"
                icon="heroicon-o-information-circle"
                :description="__('yudisium.periods.participant_lock_notice')"
            />
        @endif

        <x-filament::section style="min-width: 0; width: 100%;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem 2rem; font-size: 0.875rem;">
                <dl style="display: grid; grid-template-columns: minmax(10.5rem, 12.5rem) minmax(0, 1fr); gap: 0.625rem 0.75rem; margin: 0;">
                    <dt style="font-weight: 600; opacity: 0.75;">
                        {{ __('yudisium.periods.fields.academic_period') }}
                    </dt>
                    <dd style="margin: 0; font-weight: 500;">
                        {{ $this->detail['academic_period_name'] ?? '-' }}
                    </dd>

                    <dt style="font-weight: 600; opacity: 0.75;">
                        {{ __('yudisium.periods.fields.name') }}
                    </dt>
                    <dd style="margin: 0; font-weight: 600;">
                        {{ $this->detail['name'] ?? '-' }}
                    </dd>

                    <dt style="font-weight: 600; opacity: 0.75;">
                        {{ __('yudisium.periods.fields.status') }}
                    </dt>
                    <dd style="margin: 0;">
                        <x-filament::badge :color="$this->detail['status_color'] ?? 'success'">
                            {{ $this->detail['status_label'] ?? '-' }}
                        </x-filament::badge>
                    </dd>
                </dl>

                <dl style="display: grid; grid-template-columns: minmax(11.5rem, 13.5rem) minmax(0, 1fr); gap: 0.625rem 0.75rem; margin: 0;">
                    <dt style="font-weight: 600; opacity: 0.75;">
                        {{ __('yudisium.periods.fields.registration_start_date') }}
                    </dt>
                    <dd style="margin: 0; font-weight: 500;">
                        {{ $this->detail['registration_start_formatted'] ?? '-' }}
                    </dd>

                    <dt style="font-weight: 600; opacity: 0.75;">
                        {{ __('yudisium.periods.fields.registration_end_date') }}
                    </dt>
                    <dd style="margin: 0; font-weight: 500;">
                        {{ $this->detail['registration_end_formatted'] ?? '-' }}
                    </dd>

                    <dt style="font-weight: 600; opacity: 0.75;">
                        {{ __('yudisium.periods.fields.auto_graduation_predicate') }}
                    </dt>
                    <dd style="margin: 0;">
                        @if (! empty($this->detail['auto_graduation_predicate']))
                            <span style="display: inline-flex; align-items: center; gap: 0.375rem; color: #16a34a; font-weight: 600;">
                                <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.25rem; height: 1.25rem;" />
                                <span>{{ __('yudisium.detail.yes') }}</span>
                            </span>
                        @else
                            <span style="display: inline-flex; align-items: center; gap: 0.375rem; color: #dc2626; font-weight: 600;">
                                <x-filament::icon icon="heroicon-m-x-circle" style="width: 1.25rem; height: 1.25rem;" />
                                <span>{{ __('yudisium.detail.no') }}</span>
                            </span>
                        @endif
                    </dd>
                </dl>
            </div>
        </x-filament::section>

        <x-filament::section
            :heading="__('yudisium.periods.sections.study_programs_distribution')"
            style="min-width: 0; width: 100%;"
        >
            @include('filament.academic.components.yudisium-period-study-programs-modal', [
                'groups' => $this->detail['grouped_study_programs'] ?? [],
            ])
        </x-filament::section>
    </div>
</x-filament-panels::page>
