<!-- Student Portal Task-Oriented Dashboard Custom Page (/student) -->
<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        @livewire(\App\Filament\Academic\Widgets\AnnouncementFeed::class)
        <!-- Key Academic & Financial KPI Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: 1rem;">
            <x-filament::section>
                <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.65;">
                    {{ __('finance.student_portal.widget.active_period') }}
                </div>
                <div style="margin-top: 0.35rem; font-size: 1rem; font-weight: 700;">
                    {{ $this->metrics['period_name'] }}
                </div>
                <div style="margin-top: 0.5rem;">
                    <x-filament::badge :color="$this->metrics['krs_status_color']" size="sm">
                        KRS: {{ $this->metrics['krs_status_label'] }}
                    </x-filament::badge>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.65;">
                    {{ __('academic.student_activities.fields.semester_gpa') }}
                </div>
                <div style="margin-top: 0.35rem; font-size: 1.6rem; font-weight: 800;">
                    {{ $this->metrics['semester_gpa'] }}
                </div>
                <div style="margin-top: 0.25rem; font-size: 0.75rem; opacity: 0.7;">
                    {{ __('academic.student_portal.dashboard.current_semester_ips') }}
                </div>
            </x-filament::section>

            <x-filament::section>
                <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.65;">
                    {{ __('academic.student_activities.fields.cumulative_gpa') }}
                </div>
                <div style="margin-top: 0.35rem; font-size: 1.6rem; font-weight: 800;">
                    {{ $this->metrics['cumulative_gpa'] }}
                </div>
                <div style="margin-top: 0.25rem; font-size: 0.75rem; opacity: 0.7;">
                    {{ $this->metrics['earned_credits'] }} SKS {{ __('academic.student_portal.transcript.earned_credits') }}
                </div>
            </x-filament::section>

            <x-filament::section>
                <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.65;">
                    {{ __('academic.student_portal.study_plan.financial_status') }}
                </div>
                <div style="margin-top: 0.45rem; display: flex; flex-wrap: wrap; gap: 0.4rem;">
                    <x-filament::badge :color="$this->metrics['krs_eligible'] ? 'success' : 'danger'">
                        KRS: {{ $this->metrics['krs_eligible'] ? __('finance.blocking.eligible') : __('finance.blocking.blocked') }}
                    </x-filament::badge>
                    <x-filament::badge :color="$this->metrics['exam_eligible'] ? 'success' : 'danger'">
                        {{ __('academic.student_portal.dashboard.exam_short') }}: {{ $this->metrics['exam_eligible'] ? __('finance.blocking.eligible') : __('finance.blocking.blocked') }}
                    </x-filament::badge>
                </div>
                <div style="margin-top: 0.4rem; font-size: 0.78rem; font-weight: 600; opacity: 0.8;">
                    {{ $this->metrics['outstanding_label'] }} ({{ $this->metrics['unpaid_count'] }})
                </div>
            </x-filament::section>
        </div>

        <!-- Quick Shortcuts Grid -->
        <x-filament::section
            :heading="__('academic.student_portal.dashboard.shortcuts_heading')"
            :description="__('academic.student_portal.dashboard.shortcuts_subheading')"
            icon="heroicon-o-squares-2x2"
        >
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(15rem, 1fr)); gap: 1rem;">
                @foreach ($this->shortcuts as $shortcut)
                    <a
                        href="{{ $shortcut['url'] }}"
                        style="display: flex; flex-direction: column; justify-content: space-between; gap: 0.75rem; border-radius: 0.875rem; border: 1px solid rgba(148, 163, 184, 0.35); padding: 1.1rem; text-decoration: none; color: inherit;"
                    >
                        <div>
                            <div style="font-size: 0.95rem; font-weight: 700;">{{ $shortcut['title'] }}</div>
                            <div style="margin-top: 0.35rem; font-size: 0.8rem; opacity: 0.75; line-height: 1.45;">
                                {{ $shortcut['description'] }}
                            </div>
                        </div>
                        <div style="font-size: 0.8rem; font-weight: 700; color: rgb(16, 185, 129);">
                            {{ __('gate.launcher.open_module') }} &rarr;
                        </div>
                    </a>
                @endforeach
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>

