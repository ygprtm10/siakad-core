<!-- Read-only Step 2 preview for Salin Predikat Kelulusan (Ketentuan Akademik), logic-free Blade template -->
<div style="display: grid; gap: 1rem;">
    <!-- Source -> Target Summary -->
    <x-filament::section compact>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            <div style="display: grid; gap: 0.35rem; border-left: 3px solid #2563EB; padding-left: 0.75rem;">
                <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; opacity: 0.72;">
                    {{ __('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.preview_source') }}
                </span>
                <span style="font-size: 0.875rem; font-weight: 600;">{{ $source_summary['level'] }}</span>
                <span style="font-size: 0.8125rem; opacity: 0.85;">
                    {{ __('academic.curriculum_management.curriculum_years.fields.year') }}: <strong>{{ $source_summary['year'] }}</strong>
                </span>
            </div>

            <div style="display: grid; gap: 0.35rem; border-left: 3px solid #16A34A; padding-left: 0.75rem;">
                <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; opacity: 0.72;">
                    {{ __('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.preview_target') }}
                </span>
                <span style="font-size: 0.875rem; font-weight: 600;">{{ $target_summary['level'] }}</span>
                <span style="font-size: 0.8125rem; opacity: 0.85;">
                    {{ __('academic.curriculum_management.curriculum_years.fields.year') }}: <strong>{{ $target_summary['year'] }}</strong>
                </span>
            </div>
        </div>
    </x-filament::section>

    <!-- Overwrite Warning Notice -->
    <x-filament::section compact>
        <div style="display: flex; align-items: center; gap: 0.65rem; border-left: 3px solid #D97706; padding-left: 0.75rem;">
            <x-filament::icon
                icon="heroicon-o-exclamation-triangle"
                style="width: 1.15rem; height: 1.15rem; color: #D97706; flex-shrink: 0;"
            />
            <span style="font-size: 0.8125rem;">
                {{ __('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.overwrite_warning') }}
            </span>
        </div>
    </x-filament::section>

    <!-- 6-Column Graduation Predicate Preview Table -->
    <x-filament::section compact>
        <div style="overflow-x: auto;">
            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th class="fi-ta-header-cell" style="width: 4rem; text-align: center; padding: 0.6rem 0.65rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.order_number') }}
                        </th>
                        <th class="fi-ta-header-cell" style="width: 6rem; text-align: left; padding: 0.6rem 0.65rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.code') }}
                        </th>
                        <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.65rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.predicate_name') }}
                        </th>
                        <th class="fi-ta-header-cell" style="width: 9rem; text-align: center; padding: 0.6rem 0.65rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.gpa_range') }}
                        </th>
                        <th class="fi-ta-header-cell" style="width: 8rem; text-align: center; padding: 0.6rem 0.65rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.study_duration') }}
                        </th>
                        <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.65rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.additional_requirements') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18); vertical-align: top;">
                            <td style="text-align: center; padding: 0.6rem 0.65rem; font-size: 0.875rem; font-weight: 600;">
                                {{ $row['order_number'] }}
                            </td>
                            <td style="padding: 0.6rem 0.65rem; font-size: 0.875rem; font-weight: 600;">
                                {{ $row['code'] }}
                            </td>
                            <td style="padding: 0.6rem 0.65rem; font-size: 0.875rem;">
                                <div style="font-weight: 600;">{{ $row['name_id'] }}</div>
                                @if ($row['name_en'] !== '')
                                    <div style="font-size: 0.8rem; opacity: 0.68; font-style: italic;">{{ $row['name_en'] }}</div>
                                @endif
                            </td>
                            <td style="text-align: center; padding: 0.6rem 0.65rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                {{ $row['gpa_range'] }}
                            </td>
                            <td style="text-align: center; padding: 0.6rem 0.65rem; font-size: 0.875rem;">
                                {{ $row['study_duration_label'] }}
                            </td>
                            <td style="padding: 0.6rem 0.65rem; font-size: 0.875rem;">
                                @if (count($row['additional_requirements']) === 0)
                                    <span style="opacity: 0.6;">-</span>
                                @else
                                    <ul style="margin: 0; padding-left: 1.1rem; display: grid; gap: 0.15rem;">
                                        @foreach ($row['additional_requirements'] as $req)
                                            <li>{{ $req }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</div>
