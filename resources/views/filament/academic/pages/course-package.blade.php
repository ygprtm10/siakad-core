<!-- Logic-free Paket Kuliah (set-paket) page under Perkuliahan > Administrasi -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- 2x2 Native Filament 5 Filter Form -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </div>

        @if (! ($this->matrix['has_courses'] ?? false))
            <!-- Native Filament 5 Empty Info Callout -->
            <x-filament::callout
                color="info"
                icon="heroicon-o-information-circle"
                :description="__('academic.administrasi.course_package.empty_banner')"
            />
        @else
            @foreach ($this->matrix['semesters'] ?? [] as $semBlock)
                <x-filament::section
                    compact
                    wire:key="pkg-sem-{{ $semBlock['semester'] }}"
                    style="min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;"
                >
                    <x-slot name="heading">
                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                            <span>{{ $semBlock['label'] }}</span>
                            <x-filament::badge color="info">
                                {{ __('academic.administrasi.course_package.semester_meta', [
                                    'courses' => $semBlock['courses_count'],
                                    'credits' => $semBlock['total_credits'],
                                ]) }}
                            </x-filament::badge>
                            <x-filament::badge color="gray">
                                {{ __('academic.administrasi.course_package.student_meta', [
                                    'packaged' => $semBlock['packaged_students_count'],
                                    'eligible' => $semBlock['eligible_students_count'],
                                ]) }}
                            </x-filament::badge>
                        </div>
                    </x-slot>

                    <x-slot name="afterHeader">
                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                            <x-filament::button
                                type="button"
                                color="success"
                                size="sm"
                                icon="heroicon-o-check-circle"
                                wire:click="mountAction('setSemesterPackage', { semester: {{ $semBlock['semester'] }} })"
                            >
                                {{ __('academic.administrasi.course_package.actions.set_package') }}
                            </x-filament::button>

                            <x-filament::button
                                type="button"
                                color="danger"
                                size="sm"
                                icon="heroicon-o-trash"
                                wire:click="mountAction('clearSemesterPackage', { semester: {{ $semBlock['semester'] }} })"
                            >
                                {{ __('academic.administrasi.course_package.actions.clear_package') }}
                            </x-filament::button>
                        </div>
                    </x-slot>

                    <div class="fi-ta-ctn">
                        <div class="fi-ta-main">
                            <div class="fi-ta-content-ctn">
                                <table class="fi-ta-table siakad-ta-table" style="min-width: 820px;">
                                    <thead>
                                        <tr>
                                            <th class="fi-ta-header-cell fi-align-center" style="width: 3rem;">{{ __('academic.administrasi.course_package.columns.no') }}</th>
                                            <th class="fi-ta-header-cell">{{ __('academic.administrasi.course_package.columns.course_code') }}</th>
                                            <th class="fi-ta-header-cell">{{ __('academic.administrasi.course_package.columns.course_name') }}</th>
                                            <th class="fi-ta-header-cell fi-align-center">{{ __('academic.administrasi.course_package.columns.credits') }}</th>
                                            <th class="fi-ta-header-cell fi-align-center">{{ __('academic.administrasi.course_package.columns.mandatory') }}</th>
                                            <th class="fi-ta-header-cell fi-align-center">{{ __('academic.administrasi.course_package.columns.open_classes') }}</th>
                                            <th class="fi-ta-header-cell fi-align-center">{{ __('academic.administrasi.course_package.columns.capacity') }}</th>
                                            <th class="fi-ta-header-cell fi-align-center">{{ __('academic.administrasi.course_package.columns.eligible_students') }}</th>
                                            <th class="fi-ta-header-cell fi-align-center">{{ __('academic.administrasi.course_package.columns.packaged_students') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($semBlock['courses'] as $courseRow)
                                            <tr class="fi-ta-row" wire:key="pkg-course-{{ $semBlock['semester'] }}-{{ $courseRow['course_id'] }}">
                                                <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $courseRow['no'] }}</td>
                                                <td style="font-weight: 600; white-space: nowrap;">{{ $courseRow['code'] }}</td>
                                                <td>{{ $courseRow['name'] }}</td>
                                                <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $courseRow['credits'] }}</td>
                                                <td style="text-align: center;">
                                                    <x-filament::badge :color="$courseRow['is_mandatory'] ? 'primary' : 'gray'">
                                                        {{ $courseRow['mandatory_label'] }}
                                                    </x-filament::badge>
                                                </td>
                                                <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                    <x-filament::badge :color="$courseRow['open_classes_count'] > 0 ? 'success' : 'warning'">
                                                        {{ $courseRow['open_classes_count'] }}
                                                    </x-filament::badge>
                                                </td>
                                                <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $courseRow['total_capacity'] }}</td>
                                                <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $courseRow['eligible_students_count'] }}</td>
                                                <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                    <x-filament::badge :color="$courseRow['packaged_students_count'] > 0 ? 'info' : 'gray'">
                                                        {{ $courseRow['packaged_students_count'] }}
                                                    </x-filament::badge>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </x-filament::section>
            @endforeach
        @endif
    </div>
</x-filament-panels::page>
