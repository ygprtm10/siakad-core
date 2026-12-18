<!-- Native Filament 5 monthly visual calendar monitor for SIM Akademik Portal > Kegiatan -->
<x-filament-panels::page>
    <!-- Top Filter Card: Periode and Bulan -->
    <x-filament::section compact>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(15rem, 1fr)); gap: 1rem; align-items: end;">
            <div>
                <label for="calendar-monitor-period" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.375rem;">
                    {{ __('academic.activities.monitor.filters.period') }}
                </label>
                <x-filament::input.wrapper>
                    <x-filament::input.select
                        id="calendar-monitor-period"
                        wire:model.live="selectedPeriodId"
                    >
                        @foreach ($this->periodOptions as $periodId => $periodLabel)
                            <option value="{{ $periodId }}">{{ $periodLabel }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

            <div>
                <label for="calendar-monitor-month" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.375rem;">
                    {{ __('academic.activities.monitor.filters.month') }}
                </label>
                <x-filament::input.wrapper>
                    <x-filament::input.select
                        id="calendar-monitor-month"
                        wire:model.live="selectedMonth"
                    >
                        @foreach ($this->monthOptions as $monthNumber => $monthLabel)
                            <option value="{{ $monthNumber }}">{{ $monthLabel }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
        </div>
    </x-filament::section>

    <!-- Monthly Visual Calendar Card -->
    <x-filament::section>
        <!-- Calendar Header Toolbar: Previous / Month Year / Next -->
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 1rem;">
            <x-filament::button
                wire:click="previousMonth"
                color="gray"
                outlined
                size="sm"
                icon="heroicon-o-chevron-left"
                :aria-label="__('academic.activities.monitor.previous_month')"
            />

            <h2 style="margin: 0; font-size: 1.125rem; font-weight: 700; text-align: center;">
                {{ $this->calendarGrid['monthTitle'] }}
            </h2>

            <x-filament::button
                wire:click="nextMonth"
                color="gray"
                outlined
                size="sm"
                icon="heroicon-o-chevron-right"
                :aria-label="__('academic.activities.monitor.next_month')"
            />
        </div>

        <!-- Responsive 7-Column Sun-Sat Calendar Grid -->
        <div style="overflow-x: auto;">
            <div style="min-width: 46rem; border: 1px solid rgba(148, 163, 184, 0.28); border-radius: 0.5rem; overflow: hidden;">
                <!-- Weekday Header Row -->
                <div style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); border-bottom: 1px solid rgba(148, 163, 184, 0.28); background-color: rgba(148, 163, 184, 0.08);">
                    @foreach ($this->calendarGrid['weekdays'] as $weekdayIndex => $weekdayLabel)
                        <div style="padding: 0.625rem 0.5rem; text-align: center; font-size: 0.8rem; font-weight: 700; {{ $weekdayIndex > 0 ? 'border-left: 1px solid rgba(148, 163, 184, 0.22);' : '' }}">
                            {{ $weekdayLabel }}
                        </div>
                    @endforeach
                </div>

                <!-- Weekly Rows with Background Day Columns and Stacked Multi-Day Event Bars -->
                @foreach ($this->calendarGrid['weeks'] as $weekIndex => $week)
                    <div style="position: relative; min-height: 6.75rem; {{ $weekIndex > 0 ? 'border-top: 1px solid rgba(148, 163, 184, 0.28);' : '' }}">
                        <!-- Background 7-Column Cell Dividers -->
                        <div style="position: absolute; inset: 0; display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); pointer-events: none;">
                            @foreach ($week['days'] as $dayIndex => $day)
                                <div style="{{ $dayIndex > 0 ? 'border-left: 1px solid rgba(148, 163, 184, 0.22);' : '' }} {{ ! $day['isCurrentMonth'] ? 'background-color: rgba(148, 163, 184, 0.06);' : '' }}"></div>
                            @endforeach
                        </div>

                        <!-- Foreground Day Numbers and Event Lanes -->
                        <div style="position: relative; z-index: 1; padding-bottom: 0.45rem;">
                            <!-- Day Numbers Row -->
                            <div style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr));">
                                @foreach ($week['days'] as $day)
                                    <div style="display: flex; justify-content: flex-end; padding: 0.35rem 0.5rem 0.25rem;">
                                        @if ($day['isToday'])
                                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 1.65rem; height: 1.65rem; border-radius: 9999px; background-color: #2563EB; color: #FFFFFF; font-size: 0.78rem; font-weight: 700;">
                                                {{ $day['dayNumber'] }}
                                            </span>
                                        @else
                                            <span style="font-size: 0.8rem; font-weight: {{ $day['isCurrentMonth'] ? '600' : '400' }}; opacity: {{ $day['isCurrentMonth'] ? '1' : '0.45' }};">
                                                {{ $day['dayNumber'] }}
                                            </span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            <!-- Stacked Solid-Color Multi-Day Event Bar Lanes -->
                            @foreach ($week['lanes'] as $lane)
                                <div style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr));">
                                    @foreach ($lane as $bar)
                                        <button
                                            type="button"
                                            wire:click="openEventDetail({{ $bar['id'] }})"
                                            title="{{ $bar['title'] }}"
                                            style="{{ $bar['barStyle'] }}"
                                        >
                                            <span style="display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                {{ $bar['label'] }}
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </x-filament::section>

    <!-- Native Filament 5 Event Detail Modal -->
    <x-filament::modal
        id="calendar-event-detail-modal"
        width="lg"
        :heading="__('academic.activities.monitor.modal.heading')"
        icon="heroicon-o-calendar-days"
        icon-color="primary"
    >
        @if ($selectedEvent)
            <div style="display: grid; grid-template-columns: minmax(8.5rem, 11rem) minmax(0, 1fr); row-gap: 0.75rem; column-gap: 1rem; font-size: 0.875rem; align-items: start;">
                <div style="font-weight: 600; opacity: 0.75;">
                    {{ __('academic.activities.monitor.modal.fields.period') }}
                </div>
                <div style="font-weight: 600;">
                    {{ $selectedEvent['period_name'] }}
                </div>

                <div style="font-weight: 600; opacity: 0.75;">
                    {{ __('academic.activities.monitor.modal.fields.activity_type') }}
                </div>
                <div>
                    <span style="display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.2rem 0.6rem; border-radius: 0.375rem; font-size: 0.78rem; font-weight: 600; background-color: {{ $selectedEvent['background_color'] }}; color: {{ $selectedEvent['text_color'] }};">
                        {{ $selectedEvent['activity_name'] }}
                    </span>
                </div>

                <div style="font-weight: 600; opacity: 0.75;">
                    {{ __('academic.activities.monitor.modal.fields.start_date') }}
                </div>
                <div>
                    {{ $selectedEvent['start_date'] }}
                </div>

                <div style="font-weight: 600; opacity: 0.75;">
                    {{ __('academic.activities.monitor.modal.fields.end_date') }}
                </div>
                <div>
                    {{ $selectedEvent['end_date'] }}
                </div>

                <div style="font-weight: 600; opacity: 0.75;">
                    {{ __('academic.activities.monitor.modal.fields.description') }}
                </div>
                <div style="line-height: 1.5;">
                    {{ $selectedEvent['description'] }}
                </div>

                <div style="font-weight: 600; opacity: 0.75;">
                    {{ __('academic.activities.monitor.modal.fields.is_holiday') }}
                </div>
                <div>
                    <x-filament::badge :color="$selectedEvent['is_holiday'] ? 'danger' : 'gray'">
                        {{ $selectedEvent['holiday_label'] }}
                    </x-filament::badge>
                </div>
            </div>
        @endif

        <x-slot name="footerActions">
            @if ($selectedEvent)
                <x-filament::button
                    tag="a"
                    :href="$selectedEvent['edit_url']"
                    color="warning"
                    icon="heroicon-o-pencil-square"
                >
                    {{ __('academic.activities.monitor.modal.edit_button') }}
                </x-filament::button>
            @endif

            <x-filament::button
                color="gray"
                outlined
                wire:click="closeEventDetail"
            >
                {{ __('academic.activities.monitor.modal.close_button') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</x-filament-panels::page>
