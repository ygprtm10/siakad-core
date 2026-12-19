<x-filament-panels::page>
    <!-- Dedicated Mata Kuliah Kurikulum Detail / Edit Page (SEVIMA data_mkkurikulum/detail), logic-free Blade template -->
    <div style="display: grid; gap: 1.25rem;">
        <!-- Top Summary Strip -->
        <x-filament::section compact>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem 1.5rem; border-left: 3px solid #2563EB; padding-left: 0.875rem;">
                <div style="display: grid; gap: 0.5rem;">
                    <div style="display: grid; grid-template-columns: 10.5rem 1fr; gap: 0.5rem; align-items: baseline;">
                        <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ $this->getSummaryStripData()['labels']['study_program'] }}</span>
                        <span style="font-size: 0.875rem; font-weight: 600;">{{ $this->getSummaryStripData()['summary']['study_program'] }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: 10.5rem 1fr; gap: 0.5rem; align-items: baseline;">
                        <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ $this->getSummaryStripData()['labels']['curriculum_year'] }}</span>
                        <span style="font-size: 0.875rem; font-weight: 600;">{{ $this->getSummaryStripData()['summary']['curriculum_year'] }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: 10.5rem 1fr; gap: 0.5rem; align-items: baseline;">
                        <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ $this->getSummaryStripData()['labels']['course_credits'] }}</span>
                        <span style="font-size: 0.875rem; font-weight: 600;">{{ $this->getSummaryStripData()['summary']['course_credits'] }}</span>
                    </div>
                </div>
                <div style="display: grid; gap: 0.5rem;">
                    <div style="display: grid; grid-template-columns: 10.5rem 1fr; gap: 0.5rem; align-items: baseline;">
                        <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ $this->getSummaryStripData()['labels']['course_code'] }}</span>
                        <span style="font-size: 0.875rem; font-weight: 600;">{{ $this->getSummaryStripData()['summary']['course_code'] }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: 10.5rem 1fr; gap: 0.5rem; align-items: baseline;">
                        <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ $this->getSummaryStripData()['labels']['course_name'] }}</span>
                        <span style="font-size: 0.875rem; font-weight: 600;">{{ $this->getSummaryStripData()['summary']['course_name'] }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: 10.5rem 1fr; gap: 0.5rem; align-items: center;">
                        <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ $this->getSummaryStripData()['labels']['status'] }}</span>
                        <div>
                            <x-filament::badge
                                :color="$this->getSummaryStripData()['summary']['is_active'] ? 'success' : 'danger'"
                                style="white-space: nowrap; min-width: max-content;"
                            >
                                {{ $this->getSummaryStripData()['summary']['status_label'] }}
                            </x-filament::badge>
                        </div>
                    </div>
                </div>
            </div>
        </x-filament::section>

        @if (! $this->isEditing)
            <!-- View Mode: 2-Column Attribute Section -->
            <x-filament::section>
                <x-slot name="heading">
                    {{ __('academic.curriculum_management.study_program_curricula.course_detail.sections.attributes') }}
                </x-slot>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.85rem 2rem;">
                    <div style="display: grid; gap: 0.75rem; align-content: start;">
                        <div style="display: grid; grid-template-columns: 11rem 1fr; gap: 0.5rem; align-items: baseline;">
                            <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.72;">{{ __('academic.curriculum_management.study_program_curricula.course_detail.fields.semester') }}</span>
                            <span style="font-size: 0.875rem; font-weight: 600;">{{ $this->getDetailViewData()['attributes']['semester'] }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: 11rem 1fr; gap: 0.5rem; align-items: baseline;">
                            <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.72;">{{ __('academic.curriculum_management.study_program_curricula.course_detail.fields.min_grade') }}</span>
                            <span style="font-size: 0.875rem; font-weight: 600;">{{ $this->getDetailViewData()['attributes']['min_grade'] }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: 11rem 1fr; gap: 0.5rem; align-items: center;">
                            <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.72;">{{ __('academic.curriculum_management.study_program_curricula.course_detail.fields.status') }}</span>
                            <div>
                                <x-filament::badge
                                    :color="$this->getDetailViewData()['attributes']['is_mandatory'] ? 'info' : 'warning'"
                                    style="white-space: nowrap; min-width: max-content;"
                                >
                                    {{ $this->getDetailViewData()['attributes']['status_label'] }}
                                </x-filament::badge>
                            </div>
                        </div>
                        <div style="display: grid; grid-template-columns: 11rem 1fr; gap: 0.5rem; align-items: baseline;">
                            <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.72;">{{ __('academic.curriculum_management.study_program_curricula.course_detail.fields.is_package') }}</span>
                            <span style="font-size: 0.875rem;">{{ $this->getDetailViewData()['attributes']['package_label'] }}</span>
                        </div>
                    </div>

                    <div style="display: grid; gap: 0.75rem; align-content: start;">
                        <div style="display: grid; grid-template-columns: 11rem 1fr; gap: 0.5rem; align-items: baseline;">
                            <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.72;">{{ __('academic.curriculum_management.study_program_curricula.course_detail.fields.topic') }}</span>
                            <span style="font-size: 0.875rem; white-space: pre-line;">{{ $this->getDetailViewData()['attributes']['topic'] }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: 11rem 1fr; gap: 0.5rem; align-items: baseline;">
                            <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.72;">{{ __('academic.curriculum_management.study_program_curricula.course_detail.fields.basic_competency') }}</span>
                            <span style="font-size: 0.875rem; white-space: pre-line;">{{ $this->getDetailViewData()['attributes']['basic_competency'] }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: 11rem 1fr; gap: 0.5rem; align-items: baseline;">
                            <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.72;">{{ __('academic.curriculum_management.study_program_curricula.course_detail.fields.min_credits') }}</span>
                            <span style="font-size: 0.875rem;">{{ $this->getDetailViewData()['attributes']['min_credits'] }}</span>
                        </div>
                    </div>
                </div>
            </x-filament::section>

            <!-- View Mode: Section Prasyarat Mata Kuliah (8 Columns) -->
            <x-filament::section>
                <x-slot name="heading">
                    {{ __('academic.curriculum_management.study_program_curricula.course_detail.sections.prerequisites') }}
                </x-slot>

                <div style="overflow-x: auto;">
                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="width: 3.5rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.course_detail.columns.no') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 8rem; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.columns.code') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.columns.course_name') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 5rem; text-align: right; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.columns.credits') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.columns.semester') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 9rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.course_detail.columns.requirement_type') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.columns.min_grade') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 13rem; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.columns.concentration') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->getDetailViewData()['prerequisites'] as $row)
                                <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                    <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                        {{ $row['no'] }}
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600; white-space: nowrap;">
                                        {{ $row['code'] }}
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                        {{ $row['name'] }}
                                    </td>
                                    <td style="text-align: right; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                        {{ $row['credits_display'] }}
                                    </td>
                                    <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                        {{ $row['semester'] }}
                                    </td>
                                    <td style="text-align: center; padding: 0.65rem 0.75rem; white-space: nowrap;">
                                        <x-filament::badge color="info" style="white-space: nowrap; min-width: max-content;">
                                            {{ $row['requirement_type_label'] }}
                                        </x-filament::badge>
                                    </td>
                                    <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                        {{ $row['min_grade'] }}
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                        {{ $row['concentration_display'] }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 1.5rem 0.75rem; font-size: 0.875rem; opacity: 0.72;">
                                        {{ __('academic.curriculum_management.study_program_curricula.course_detail.empty') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

            <!-- View Mode: Section Konsentrasi Mata Kuliah (2 Columns) -->
            <x-filament::section>
                <x-slot name="heading">
                    {{ __('academic.curriculum_management.study_program_curricula.course_detail.sections.concentrations') }}
                </x-slot>

                <div style="overflow-x: auto;">
                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="width: 4.5rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.course_detail.columns.no') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.study_program_curricula.course_detail.columns.concentration') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->getDetailViewData()['concentrations'] as $row)
                                <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                    <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                        {{ $row['no'] }}
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 500;">
                                        {{ $row['name'] }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" style="text-align: center; padding: 1.5rem 0.75rem; font-size: 0.875rem; opacity: 0.72;">
                                        {{ __('academic.curriculum_management.study_program_curricula.course_detail.empty') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @else
            <!-- Edit Mode Form -->
            <form wire:submit="saveDetail" style="display: grid; gap: 1.25rem;">
                {{ $this->detailForm }}
            </form>
        @endif
    </div>
</x-filament-panels::page>
