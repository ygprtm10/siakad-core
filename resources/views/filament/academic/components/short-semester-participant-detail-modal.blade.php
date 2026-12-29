<!-- Logic-free read-only Detail modal for a Short Semester Participant -->
<div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; font-size: 0.875rem;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 0.625rem 1.5rem; padding: 0.875rem 1rem; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.28);">
        <div>
            <div style="font-size: 0.75rem; opacity: 0.7;">{{ __('short_semester.participants.columns.student') }}</div>
            <div style="font-weight: 600;">{{ $detail['full_name'] ?? '-' }}</div>
            <div style="font-size: 0.75rem; opacity: 0.75;">{{ $detail['nim'] ?? '-' }}</div>
        </div>

        <div>
            <div style="font-size: 0.75rem; opacity: 0.7;">{{ __('short_semester.participants.columns.study_program') }}</div>
            <div style="font-weight: 600;">{{ $detail['study_program'] ?? '-' }}</div>
            <div style="font-size: 0.75rem; opacity: 0.75;">
                {{ __('short_semester.participants.filters.entry_period') }}: {{ $detail['entry_period'] ?? '-' }}
            </div>
        </div>

        <div>
            <div style="font-size: 0.75rem; opacity: 0.7;">{{ __('short_semester.participants.filters.period') }}</div>
            <div style="font-weight: 600;">{{ $detail['period_label'] ?? '-' }}</div>
            <div style="font-size: 0.75rem; opacity: 0.75;">
                {{ $detail['email'] ?? '-' }} · {{ $detail['phone'] ?? '-' }}
            </div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.75rem;">
        <div style="padding: 0.75rem; border-radius: 0.625rem; border: 1px solid rgba(148, 163, 184, 0.25);">
            <div style="font-size: 0.75rem; opacity: 0.7; margin-bottom: 0.25rem;">{{ __('short_semester.participants.columns.offered_credits') }}</div>
            <div style="font-size: 1.125rem; font-weight: 700;">{{ $detail['offered_credits'] ?? 0 }} SKS</div>
        </div>

        <div style="padding: 0.75rem; border-radius: 0.625rem; border: 1px solid rgba(148, 163, 184, 0.25);">
            <div style="font-size: 0.75rem; opacity: 0.7; margin-bottom: 0.25rem;">{{ __('short_semester.participants.columns.submitted_krs_credits') }}</div>
            <div style="font-size: 1.125rem; font-weight: 700;">{{ $detail['submitted_krs_credits'] ?? 0 }} SKS</div>
        </div>

        <div style="padding: 0.75rem; border-radius: 0.625rem; border: 1px solid rgba(148, 163, 184, 0.25);">
            <div style="font-size: 0.75rem; opacity: 0.7; margin-bottom: 0.35rem;">{{ __('short_semester.participants.columns.semester_status') }}</div>
            <x-filament::badge :color="$detail['semester_status_color'] ?? 'gray'">
                {{ $detail['semester_status_label'] ?? '-' }}
            </x-filament::badge>
        </div>

        <div style="padding: 0.75rem; border-radius: 0.625rem; border: 1px solid rgba(148, 163, 184, 0.25);">
            <div style="font-size: 0.75rem; opacity: 0.7; margin-bottom: 0.35rem;">{{ __('short_semester.participants.columns.payment_status') }}</div>
            <x-filament::badge :color="$detail['payment_status_color'] ?? 'gray'">
                {{ $detail['payment_status_label'] ?? '-' }}
            </x-filament::badge>
        </div>

        <div style="padding: 0.75rem; border-radius: 0.625rem; border: 1px solid rgba(148, 163, 184, 0.25);">
            <div style="font-size: 0.75rem; opacity: 0.7; margin-bottom: 0.35rem;">{{ __('short_semester.participants.columns.krs_status') }}</div>
            <x-filament::badge :color="$detail['krs_status_color'] ?? 'gray'">
                {{ $detail['krs_status_label'] ?? '-' }}
            </x-filament::badge>
        </div>
    </div>

    @if (! empty($detail['akm_exists']))
        <x-filament::callout
            color="success"
            icon="heroicon-o-check-circle"
            :heading="__('short_semester.participants.modals.detail.akm_heading')"
            :description="__('short_semester.participants.modals.detail.akm_summary', [
                'semester' => $detail['akm_semester'] ?? 1,
                'credits' => $detail['akm_credits'] ?? 0,
                'generated_at' => $detail['generated_at'] ?? '-',
            ])"
        />
    @else
        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
            :description="__('short_semester.participants.modals.detail.akm_not_created')"
        />
    @endif

    <div>
        <div style="font-weight: 600; margin-bottom: 0.5rem;">
            {{ __('short_semester.participants.modals.detail.courses_heading') }}
        </div>

        @if (! empty($detail['courses']))
            <div class="fi-ta-ctn" style="overflow-x: auto; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.28);">
                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.8125rem;">
                    <thead>
                        <tr class="fi-ta-header-row" style="border-bottom: 1px solid rgba(148, 163, 184, 0.28);">
                            <th class="fi-ta-header-cell" style="padding: 0.55rem 0.65rem; text-align: center; width: 3rem;">
                                {{ __('short_semester.courses.registrants_table.no') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.55rem 0.65rem; text-align: left;">
                                {{ __('short_semester.courses.columns.course') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.55rem 0.65rem; text-align: center;">
                                {{ __('short_semester.participants.modals.detail.credits_col') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.55rem 0.65rem; text-align: center;">
                                {{ __('short_semester.courses.columns.status') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.55rem 0.65rem; text-align: left;">
                                {{ __('short_semester.courses.classes_table.class_name') }}
                            </th>
                            <th class="fi-ta-header-cell" style="padding: 0.55rem 0.65rem; text-align: left;">
                                {{ __('short_semester.courses.classes_table.lecturers') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($detail['courses'] as $row)
                            <tr class="fi-ta-row" style="border-bottom: 1px solid rgba(148, 163, 184, 0.18);">
                                <td class="fi-ta-cell" style="padding: 0.5rem 0.65rem; text-align: center;">{{ $row['no'] }}</td>
                                <td class="fi-ta-cell" style="padding: 0.5rem 0.65rem; font-weight: 600;">
                                    {{ $row['code'] }} - {{ $row['name'] }}
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.5rem 0.65rem; text-align: center;">{{ $row['credits'] }}</td>
                                <td class="fi-ta-cell" style="padding: 0.5rem 0.65rem; text-align: center;">
                                    <x-filament::badge :color="$row['registration_status_color'] ?? 'info'">
                                        {{ $row['registration_status_label'] ?? '-' }}
                                    </x-filament::badge>
                                </td>
                                <td class="fi-ta-cell" style="padding: 0.5rem 0.65rem; font-weight: 600;">{{ $row['class_name'] }}</td>
                                <td class="fi-ta-cell" style="padding: 0.5rem 0.65rem;">{{ $row['lecturers'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-filament::callout
                color="gray"
                icon="heroicon-o-book-open"
                :description="__('short_semester.participants.modals.detail.courses_empty')"
            />
        @endif
    </div>
</div>
