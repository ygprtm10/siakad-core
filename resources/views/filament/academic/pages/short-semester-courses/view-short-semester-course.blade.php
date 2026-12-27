<!-- Logic-free Detail Mata Kuliah Semester Pendek page with 2 native Filament tabs -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <x-filament::section :heading="__('short_semester.courses.sections.summary')">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem 2rem; font-size: 0.875rem;">
                <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.courses.filters.period') }}</span>
                    <span style="font-weight: 600;">{{ $this->detailViewData['period_label'] ?? '-' }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.courses.fields.curriculum') }}</span>
                    <span>{{ $this->detailViewData['curriculum_year'] ?? '-' }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.courses.columns.course') }}</span>
                    <span style="font-weight: 600;">
                        {{ $this->detailViewData['course_code'] ?? '-' }} - {{ $this->detailViewData['course_name'] ?? '-' }}
                        ({{ $this->detailViewData['course_credits'] ?? '0' }} SKS)
                    </span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.courses.columns.study_program') }}</span>
                    <span>{{ $this->detailViewData['study_program'] ?? '-' }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; align-items: center;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.courses.columns.course_kind') }}</span>
                    <div>
                        <x-filament::badge :color="$this->detailViewData['course_kind_color'] ?? 'primary'">
                            {{ $this->detailViewData['course_kind_label'] ?? '-' }}
                        </x-filament::badge>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; align-items: center;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.courses.columns.status') }}</span>
                    <div>
                        <x-filament::badge :color="$this->detailViewData['status_color'] ?? 'warning'">
                            {{ $this->detailViewData['status_label'] ?? '-' }}
                        </x-filament::badge>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.courses.columns.min_applicants') }}</span>
                    <span style="font-weight: 600;">{{ $this->detailViewData['min_applicants'] ?? 0 }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.courses.columns.interested') }}</span>
                    <span style="font-weight: 600;">{{ $this->detailViewData['interested_count'] ?? 0 }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.courses.columns.registered') }}</span>
                    <span style="font-weight: 600;">{{ $this->detailViewData['registered_count'] ?? 0 }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.courses.columns.participants') }}</span>
                    <span style="font-weight: 600;">{{ $this->detailViewData['participant_count'] ?? 0 }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.courses.columns.classes_count') }}</span>
                    <span style="font-weight: 600;">{{ $this->detailViewData['classes_count'] ?? 0 }}</span>
                </div>
            </div>
        </x-filament::section>

        <x-filament::tabs :label="__('short_semester.courses.detail_title')">
            <x-filament::tabs.item
                :active="$this->activeTab === 'registrations'"
                wire:click="setActiveTab('registrations')"
                icon="heroicon-o-user-group"
            >
                {{ __('short_semester.courses.tabs.registrations') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$this->activeTab === 'classes'"
                wire:click="setActiveTab('classes')"
                icon="heroicon-o-building-library"
            >
                {{ __('short_semester.courses.tabs.classes') }}
            </x-filament::tabs.item>
        </x-filament::tabs>

        @if ($this->activeTab === 'registrations')
            <div>
                {{ $this->table }}
            </div>
        @else
            <x-filament::section :heading="__('short_semester.courses.tabs.classes')">
                @if (! empty($this->detailViewData['linked_classes']))
                    <div class="fi-ta-ctn" style="overflow-x: auto; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.3);">
                        <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                            <thead>
                                <tr class="fi-ta-header-row" style="border-bottom: 1px solid rgba(148, 163, 184, 0.3);">
                                    <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: center; width: 3.5rem; font-weight: 600;">
                                        {{ __('short_semester.courses.registrants_table.no') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: left; font-weight: 600;">
                                        {{ __('short_semester.courses.classes_table.class_name') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: left; font-weight: 600;">
                                        {{ __('short_semester.courses.classes_table.study_program') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: left; font-weight: 600;">
                                        {{ __('short_semester.courses.classes_table.lecture_system') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: center; font-weight: 600;">
                                        {{ __('short_semester.courses.classes_table.capacity') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: left; font-weight: 600;">
                                        {{ __('short_semester.courses.classes_table.lecturers') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->detailViewData['linked_classes'] as $cls)
                                    <tr class="fi-ta-row" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                        <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: center;">{{ $cls['no'] }}</td>
                                        <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; font-weight: 600;">{{ $cls['name'] }}</td>
                                        <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem;">{{ $cls['study_program'] }}</td>
                                        <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem;">{{ $cls['lecture_system'] }}</td>
                                        <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: center;">
                                            {{ $cls['enrolled_count'] }} / {{ $cls['capacity'] }}
                                        </td>
                                        <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem;">{{ $cls['lecturers'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-filament::callout
                        color="info"
                        icon="heroicon-o-information-circle"
                        :description="__('short_semester.courses.classes_table.empty')"
                    />
                @endif
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
