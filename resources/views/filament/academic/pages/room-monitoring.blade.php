<!-- Logic-free horizontal timeline grid for SIM Akademik Perkuliahan > Data Kelas > Monitoring Ruang -->
<x-filament-panels::page>
    <style>
        .siakad-rm-event-pill {
            transition: opacity 0.15s ease, transform 0.15s ease;
        }
        .siakad-rm-event-pill:hover {
            opacity: 0.92;
            transform: translateY(-1px);
            z-index: 15 !important;
        }
    </style>

    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- 100% Native Filament 5 Filters & Control Bar -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </div>

        <!-- Horizontal Ruang / Jam Timeline Card -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <!-- Date & Counter Summary Header -->
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 0.85rem;">
                <div style="font-size: 0.9375rem; font-weight: 700;">
                    {{ $this->timeline['formatted_date'] ?? '' }}
                </div>
                <div style="font-size: 0.8125rem; font-weight: 600; opacity: 0.78;">
                    {{ __('academic.class_data.room_monitoring.timeline.summary', [
                        'rooms' => $this->timeline['total_rooms'] ?? 0,
                        'events' => $this->timeline['total_events'] ?? 0,
                    ]) }}
                </div>
            </div>

            <!-- Overflow-Safe Native Filament 5 Horizontal Timeline Wrapper -->
            <div class="fi-ta-ctn">
                <div class="fi-ta-main">
                    <div class="fi-ta-content-ctn">
                        <div style="min-width: 1180px; width: 100%;">
                            <!-- Neutral Filament 5 Sticky Header Row (Ruang / Jam + 07:00..21:00) -->
                            <div class="siakad-ta-sticky-head" style="display: flex; font-size: 0.8125rem; font-weight: 600; border-bottom: 1px solid rgba(148, 163, 184, 0.24);">
                                <div class="siakad-ta-sticky-head" style="position: sticky; left: 0; z-index: 25; width: 210px; min-width: 210px; flex-shrink: 0; padding: 0.75rem 0.85rem; border-right: 1px solid rgba(148, 163, 184, 0.24); white-space: nowrap;">
                                    {{ __('academic.class_data.room_monitoring.timeline.room_time_header') }}
                                </div>

                                <div style="flex: 1 1 auto; display: grid; grid-template-columns: repeat(15, minmax(64px, 1fr));">
                                    @foreach ($this->timeline['hours'] ?? [] as $hour)
                                        <div style="padding: 0.75rem 0.25rem; text-align: center; border-left: 1px solid rgba(148, 163, 184, 0.18); white-space: nowrap; {{ ! empty($hour['is_current']) ? 'background-color: rgba(245, 158, 11, 0.22); font-weight: 700;' : '' }}">
                                            {{ $hour['label'] }}
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Room Rows -->
                            @forelse ($this->timeline['rooms'] ?? [] as $room)
                                <div style="display: flex; border-top: 1px solid rgba(148, 163, 184, 0.2);">
                                    <!-- Sticky Left Room Label Cell -->
                                    <div class="siakad-ta-sticky-cell" style="position: sticky; left: 0; z-index: 20; width: 210px; min-width: 210px; flex-shrink: 0; padding: 0.65rem 0.85rem; border-right: 1px solid rgba(148, 163, 184, 0.24); display: flex; flex-direction: column; justify-content: center; gap: 0.15rem;">
                                        <div style="font-size: 0.8125rem; font-weight: 700; line-height: 1.3; overflow-wrap: break-word;">
                                            {{ $room['display_name'] }}
                                        </div>
                                        <div style="font-size: 0.75rem; opacity: 0.68;">
                                            {{ __('academic.class_data.room_monitoring.timeline.capacity_label', ['capacity' => $room['capacity']]) }}
                                        </div>
                                    </div>

                                    <!-- 15-Hour Background Track + Current-Time Indicator + Event Blocks -->
                                    <div style="position: relative; flex: 1 1 auto; min-height: {{ $room['row_height_px'] }}px;">
                                        <!-- Hourly Grid Dividers -->
                                        <div style="position: absolute; inset: 0; display: grid; grid-template-columns: repeat(15, minmax(64px, 1fr)); pointer-events: none;">
                                            @foreach ($this->timeline['hours'] ?? [] as $hour)
                                                <div style="border-left: 1px solid rgba(148, 163, 184, 0.16); {{ ! empty($hour['is_current']) ? 'background-color: rgba(245, 158, 11, 0.08);' : '' }}"></div>
                                            @endforeach
                                        </div>

                                        <!-- Live Vertical Dashed Red Current-Time Line (Today 07:00-22:00) -->
                                        @if (($this->timeline['current_time_pct'] ?? null) !== null)
                                            <div style="position: absolute; top: 0; bottom: 0; left: {{ $this->timeline['current_time_pct'] }}%; border-left: 1.5px dashed #EF4444; z-index: 12; pointer-events: none;"></div>
                                        @endif

                                        <!-- Positioned Activity Event Pills (Preserve Activity Colors) -->
                                        @foreach ($room['events'] as $event)
                                            @if (! empty($event['url']))
                                                <a
                                                    href="{{ $event['url'] }}"
                                                    title="{{ $event['tooltip'] }}"
                                                    class="siakad-rm-event-pill"
                                                    style="position: absolute; left: {{ $event['left_pct'] }}%; width: {{ $event['width_pct'] }}%; top: {{ $event['top_px'] }}px; height: 28px; z-index: 10; display: flex; align-items: center; gap: 0.35rem; padding: 0 0.5rem; border-radius: 0.3rem; background-color: {{ $event['color'] }}; color: #FFFFFF; font-size: 0.74rem; font-weight: 600; text-decoration: none; overflow: hidden; box-sizing: border-box; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.16);"
                                                >
                                                    <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1 1 auto;">
                                                        {{ $event['title'] }}
                                                    </span>
                                                    <span style="font-size: 0.68rem; opacity: 0.88; white-space: nowrap; flex-shrink: 0;">
                                                        {{ $event['time_label'] }}
                                                    </span>
                                                </a>
                                            @else
                                                <div
                                                    title="{{ $event['tooltip'] }}"
                                                    class="siakad-rm-event-pill"
                                                    style="position: absolute; left: {{ $event['left_pct'] }}%; width: {{ $event['width_pct'] }}%; top: {{ $event['top_px'] }}px; height: 28px; z-index: 10; display: flex; align-items: center; gap: 0.35rem; padding: 0 0.5rem; border-radius: 0.3rem; background-color: {{ $event['color'] }}; color: #FFFFFF; font-size: 0.74rem; font-weight: 600; overflow: hidden; box-sizing: border-box; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.16);"
                                                >
                                                    <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1 1 auto;">
                                                        {{ $event['title'] }}
                                                    </span>
                                                    <span style="font-size: 0.68rem; opacity: 0.88; white-space: nowrap; flex-shrink: 0;">
                                                        {{ $event['time_label'] }}
                                                    </span>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <div style="padding: 1.5rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75; border-top: 1px solid rgba(148, 163, 184, 0.2);">
                                    {{ __('academic.class_data.room_monitoring.timeline.empty') }}
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
