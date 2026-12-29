<!-- Logic-free Tambah Pendaftar Semester Pendek page -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <form wire:submit.prevent="saveRegistrants" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem;">
            {{ $this->form }}

            <div style="display: flex; justify-content: flex-start;">
                <x-filament::button
                    type="button"
                    color="primary"
                    icon="heroicon-m-plus"
                    wire:click="stageSelectedStudent"
                >
                    {{ __('short_semester.courses.actions.stage_registrant') }}
                </x-filament::button>
            </div>
        </form>

        <x-filament::section :heading="__('short_semester.courses.sections.staged_registrants', ['count' => count($this->stagedStudentsView)])">
            <div class="fi-ta-ctn" style="overflow-x: auto; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.3);">
                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                    <thead>
                        <tr class="fi-ta-header-row" style="border-bottom: 1px solid rgba(148, 163, 184, 0.3);">
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: center; width: 3.5rem; font-weight: 600;">
                                {{ __('short_semester.courses.registrants_table.no') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: left; white-space: nowrap; font-weight: 600;">
                                {{ __('short_semester.courses.registrants_table.nim') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: left; font-weight: 600;">
                                {{ __('short_semester.courses.registrants_table.full_name') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: center; white-space: nowrap; font-weight: 600;">
                                {{ __('short_semester.courses.registrants_table.cohort') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: center; white-space: nowrap; font-weight: 600;">
                                {{ __('short_semester.courses.registrants_table.semester') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: left; font-weight: 600;">
                                {{ __('short_semester.courses.registrants_table.study_program') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: left; font-weight: 600;">
                                {{ __('short_semester.courses.registrants_table.lecture_system') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: center; width: 5rem; font-weight: 600;">
                                {{ __('short_semester.columns.actions') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->stagedStudentsView as $row)
                            <tr class="fi-ta-row" wire:key="staged-student-{{ $row['student_id'] }}" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: center;">
                                    {{ $row['no'] }}
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; white-space: nowrap; font-weight: 600;">
                                    {{ $row['nim'] }}
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem;">
                                    {{ $row['full_name'] }}
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: center;">
                                    {{ $row['cohort_year'] }}
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: center;">
                                    {{ $row['semester'] }}
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem;">
                                    {{ $row['study_program'] }}
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem;">
                                    {{ $row['lecture_system'] }}
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.6rem 0.75rem; text-align: center;">
                                    <x-filament::button
                                        type="button"
                                        size="sm"
                                        color="danger"
                                        icon="heroicon-m-trash"
                                        :tooltip="__('short_semester.actions.delete')"
                                        label-sr-only
                                        wire:click="removeStagedStudent({{ $row['student_id'] }})"
                                    >
                                        {{ __('short_semester.actions.delete') }}
                                    </x-filament::button>
                                </td>
                            </tr>
                        @empty
                            <tr class="fi-ta-row">
                                <td colspan="8" class="fi-ta-cell" style="padding: 1.25rem; text-align: center; opacity: 0.75;">
                                    {{ __('short_semester.courses.staged_empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
