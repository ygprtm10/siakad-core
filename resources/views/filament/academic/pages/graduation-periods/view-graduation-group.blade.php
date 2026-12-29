<!-- Logic-free Detail Kelompok Wisuda page inside GraduationPeriodResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.graduation-period-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <x-filament::section :heading="__('graduation_period.groups.sections.group_info')">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.85rem 2rem; font-size: 0.875rem;">
                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_period.groups.fields.name') }}</span>
                        <span style="font-weight: 600;">{{ $this->detailViewData['name'] ?? '-' }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_period.groups.fields.ceremony_date') }}</span>
                        <span>{{ $this->detailViewData['ceremony_date_formatted'] ?? '-' }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_period.groups.fields.venue') }}</span>
                        <span>{{ $this->detailViewData['venue'] ?? '-' }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_period.groups.fields.start_time') }}</span>
                        <span>{{ $this->detailViewData['start_time'] ?? '-' }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_period.groups.fields.end_time') }}</span>
                        <span>{{ $this->detailViewData['end_time'] ?? '-' }}</span>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <div style="display: grid; grid-template-columns: minmax(11rem, 15rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_period.groups.fields.invitations_per_participant') }}</span>
                        <span>{{ $this->detailViewData['invitations_per_participant'] ?? 0 }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(11rem, 15rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_period.groups.fields.seat_capacity') }}</span>
                        <span>{{ $this->detailViewData['seat_capacity_display'] ?? '-' }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(11rem, 15rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_period.groups.fields.persons_per_invitation') }}</span>
                        <span>{{ $this->detailViewData['persons_per_invitation'] ?? 1 }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(11rem, 15rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_period.groups.columns.participants_count') }}</span>
                        <span>{{ $this->detailViewData['participants_count'] ?? 0 }}</span>
                    </div>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section :heading="__('graduation_period.groups.sections.study_programs')">
            <div style="display: flex; flex-direction: column; gap: 1rem;">
                @if (! empty($this->detailViewData['grouped_study_programs']))
                    <div style="display: flex; flex-direction: column; gap: 0.875rem;">
                        @foreach ($this->detailViewData['grouped_study_programs'] as $facultyGroup)
                            <div style="display: flex; flex-direction: column; gap: 0.4rem; padding-bottom: 0.75rem; border-bottom: 1px dashed rgba(148, 163, 184, 0.25);">
                                <div style="font-weight: 600; font-size: 0.875rem;">
                                    {{ $facultyGroup['faculty_name'] }}
                                </div>
                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.4rem 1.5rem; padding-left: 1rem; font-size: 0.875rem;">
                                    @foreach ($facultyGroup['programs'] as $program)
                                        <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                            <x-filament::icon icon="heroicon-m-check-circle" style="width: 1rem; height: 1rem; color: #16a34a; flex-shrink: 0;" />
                                            <span>{{ $program['label'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <x-filament::callout
                        color="info"
                        icon="heroicon-o-information-circle"
                        :description="__('graduation_period.groups.empty_study_programs')"
                    />
                @endif

                <x-filament::callout
                    color="info"
                    icon="heroicon-o-calculator"
                    :heading="__('graduation_period.groups.counters.selected_graduates', [
                        'count' => (int) ($this->detailViewData['selected_graduates'] ?? 0),
                    ])"
                    :description="__('graduation_period.groups.counters.total_guests', [
                        'count' => (int) ($this->detailViewData['total_guests'] ?? 0),
                    ])"
                />
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
