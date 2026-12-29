<!-- Logic-free Data Kegiatan (ViewSupportingActivity) page (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <x-filament::section :heading="__('supporting_activity.sections.activity_data')" style="min-width: 0; width: 100%;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem 2rem; font-size: 0.875rem;">
                <dl style="display: grid; grid-template-columns: minmax(10.5rem, 12.5rem) minmax(0, 1fr); gap: 0.625rem 0.75rem; margin: 0;">
                    <dt style="font-weight: 600; opacity: 0.75;">{{ __('supporting_activity.fields.unit') }}</dt>
                    <dd style="margin: 0; font-weight: 500; overflow-wrap: break-word;">{{ $this->detail['unit_label'] ?? '-' }}</dd>

                    <dt style="font-weight: 600; opacity: 0.75;">{{ __('supporting_activity.fields.academic_period') }}</dt>
                    <dd style="margin: 0; font-weight: 500;">{{ $this->detail['academic_period_name'] ?? '-' }}</dd>

                    <dt style="font-weight: 600; opacity: 0.75;">{{ __('supporting_activity.fields.activity_type') }}</dt>
                    <dd style="margin: 0;">
                        <x-filament::badge color="info">
                            {{ $this->detail['activity_type_label'] ?? '-' }}
                        </x-filament::badge>
                    </dd>

                    <dt style="font-weight: 600; opacity: 0.75;">{{ __('supporting_activity.fields.name') }}</dt>
                    <dd style="margin: 0; font-weight: 600; overflow-wrap: break-word;">{{ $this->detail['name'] ?? '-' }}</dd>

                    <dt style="font-weight: 600; opacity: 0.75;">{{ __('supporting_activity.fields.name_en') }}</dt>
                    <dd style="margin: 0; overflow-wrap: break-word;">{{ $this->detail['name_en'] ?? '-' }}</dd>

                    <dt style="font-weight: 600; opacity: 0.75;">{{ __('supporting_activity.fields.group_name') }}</dt>
                    <dd style="margin: 0; overflow-wrap: break-word;">{{ $this->detail['group_name'] ?? '-' }}</dd>
                </dl>

                <dl style="display: grid; grid-template-columns: minmax(10.5rem, 12.5rem) minmax(0, 1fr); gap: 0.625rem 0.75rem; margin: 0;">
                    <dt style="font-weight: 600; opacity: 0.75;">{{ __('supporting_activity.fields.institution_name') }}</dt>
                    <dd style="margin: 0; font-weight: 500; overflow-wrap: break-word;">{{ $this->detail['institution_name'] ?? '-' }}</dd>

                    <dt style="font-weight: 600; opacity: 0.75;">{{ __('supporting_activity.fields.institution_address') }}</dt>
                    <dd style="margin: 0; white-space: pre-line; overflow-wrap: break-word;">{{ $this->detail['institution_address'] ?? '-' }}</dd>

                    <dt style="font-weight: 600; opacity: 0.75;">{{ __('supporting_activity.fields.start_date') }}</dt>
                    <dd style="margin: 0;">{{ $this->detail['start_date_formatted'] ?? '-' }}</dd>

                    <dt style="font-weight: 600; opacity: 0.75;">{{ __('supporting_activity.fields.end_date') }}</dt>
                    <dd style="margin: 0;">{{ $this->detail['end_date_formatted'] ?? '-' }}</dd>

                    <dt style="font-weight: 600; opacity: 0.75;">{{ __('supporting_activity.fields.sk_number') }}</dt>
                    <dd style="margin: 0; overflow-wrap: break-word;">{{ $this->detail['sk_number'] ?? '-' }}</dd>

                    <dt style="font-weight: 600; opacity: 0.75;">{{ __('supporting_activity.fields.sk_date') }}</dt>
                    <dd style="margin: 0;">{{ $this->detail['sk_date_formatted'] ?? '-' }}</dd>
                </dl>
            </div>
        </x-filament::section>

        <x-filament::section
            :heading="__('supporting_activity.sections.study_programs_distribution')"
            style="min-width: 0; width: 100%;"
        >
            @include('filament.academic.components.yudisium-period-study-programs-modal', [
                'groups' => $this->detail['grouped_study_programs'] ?? [],
            ])
        </x-filament::section>
    </div>
</x-filament-panels::page>
