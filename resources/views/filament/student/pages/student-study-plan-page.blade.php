<!-- Interactive Student Study Plan (KRS) Custom Page (/student) -->
<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <!-- Live Financial Blocking Banner powered by AcademicBlockingService -->
        @if ($this->blockingStatus['blocked'])
            <div style="border-radius: 0.875rem; padding: 1rem 1.25rem; border: 1px solid rgba(244, 63, 94, 0.45); background: rgba(244, 63, 94, 0.1); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                <div>
                    <div style="font-weight: 800; font-size: 0.95rem; color: rgb(225, 29, 72);">
                        {{ __('finance.blocking.blocked') }}
                    </div>
                    <div style="margin-top: 0.2rem; font-size: 0.85rem;">
                        {{ $this->blockingStatus['reason'] }}
                    </div>
                </div>
                <x-filament::button
                    tag="a"
                    :href="$this->blockingStatus['billing_url']"
                    color="danger"
                    size="sm"
                    icon="heroicon-o-credit-card"
                >
                    {{ __('finance.student_portal.billing.navigation_label') }}
                </x-filament::button>
            </div>
        @endif

        <!-- SKS Quota Meter & KRS Status Card -->
        <x-filament::section
            :heading="__('academic.student_portal.study_plan.summary_section')"
            :description="$this->quotaSummary['period_name']"
            icon="heroicon-o-document-text"
            icon-color="primary"
        >
            <x-slot name="afterHeader">
                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center;">
                    <x-filament::badge :color="$this->quotaSummary['status_color']">
                        {{ $this->quotaSummary['status_label'] }}
                    </x-filament::badge>

                    @if ($this->quotaSummary['can_submit'])
                        <x-filament::button
                            wire:click="submitStudyPlan"
                            color="success"
                            size="sm"
                            icon="heroicon-o-paper-airplane"
                        >
                            {{ __('academic.actions.submit_krs') }}
                        </x-filament::button>
                    @endif

                    @if ($this->quotaSummary['can_download_pdf'])
                        <x-filament::button
                            tag="a"
                            :href="$this->quotaSummary['pdf_url']"
                            target="_blank"
                            color="gray"
                            outlined
                            size="sm"
                            icon="heroicon-o-printer"
                        >
                            {{ __('academic.actions.print_krs_pdf') }}
                        </x-filament::button>
                    @endif
                </div>
            </x-slot>

            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; font-size: 0.875rem; font-weight: 700;">
                    <span>{{ __('academic.study_plans.fields.total_credits') }}</span>
                    <span>{{ $this->quotaSummary['total_credits'] }} / {{ $this->quotaSummary['max_credits'] }} SKS ({{ $this->quotaSummary['percentage'] }}%)</span>
                </div>
                <div style="width: 100%; height: 0.65rem; border-radius: 9999px; background: rgba(148, 163, 184, 0.25); overflow: hidden;">
                    <div style="height: 100%; width: {{ $this->quotaSummary['percentage'] }}%; background: rgb(16, 185, 129); border-radius: 9999px;"></div>
                </div>

                @if ($this->quotaSummary['rejection_note'])
                    <div style="border-radius: 0.65rem; padding: 0.75rem 1rem; background: rgba(244, 63, 94, 0.08); font-size: 0.85rem; color: rgb(225, 29, 72);">
                        <strong>{{ __('academic.study_plans.fields.rejection_note') }}:</strong> {{ $this->quotaSummary['rejection_note'] }}
                    </div>
                @endif
            </div>
        </x-filament::section>

        <!-- Selected KRS Classes -->
        <x-filament::section
            :heading="__('academic.student_portal.study_plan.selected_classes_heading')"
            icon="heroicon-o-check-circle"
        >
            @if ($this->selectedItems === [])
                <p style="font-size: 0.875rem; opacity: 0.75;">
                    {{ __('academic.student_portal.study_plan.empty_selected') }}
                </p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); text-align: left;">
                                <th style="padding: 0.55rem 0.5rem;">{{ __('academic.courses.fields.code') }}</th>
                                <th style="padding: 0.55rem 0.5rem;">{{ __('academic.courses.fields.name') }}</th>
                                <th style="padding: 0.55rem 0.5rem;">{{ __('academic.course_classes.fields.name') }}</th>
                                <th style="padding: 0.55rem 0.5rem;">{{ __('academic.courses.fields.total_credits') }}</th>
                                <th style="padding: 0.55rem 0.5rem;">{{ __('academic.course_classes.sections.schedule') }}</th>
                                <th style="padding: 0.55rem 0.5rem;">{{ __('academic.rooms.label') }}</th>
                                @if ($this->quotaSummary['is_editable'])
                                    <th style="padding: 0.55rem 0.5rem;"></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->selectedItems as $item)
                                <tr wire:key="selected-krs-{{ $item['course_class_id'] }}" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                    <td style="padding: 0.55rem 0.5rem; font-family: monospace; font-weight: 600;">{{ $item['course_code'] }}</td>
                                    <td style="padding: 0.55rem 0.5rem; font-weight: 600;">{{ $item['course_name'] }}</td>
                                    <td style="padding: 0.55rem 0.5rem;"><x-filament::badge size="sm">{{ $item['class_name'] }}</x-filament::badge></td>
                                    <td style="padding: 0.55rem 0.5rem;">{{ $item['credits'] }}</td>
                                    <td style="padding: 0.55rem 0.5rem;">{{ $item['schedule'] }}</td>
                                    <td style="padding: 0.55rem 0.5rem;">{{ $item['room'] }}</td>
                                    @if ($this->quotaSummary['is_editable'])
                                        <td style="padding: 0.55rem 0.5rem; text-align: right;">
                                            <x-filament::button
                                                wire:click="removeClass({{ $item['course_class_id'] }})"
                                                color="danger"
                                                size="sm"
                                                icon="heroicon-o-trash"
                                                :tooltip="__('academic.actions.remove_class')"
                                                label-sr-only
                                            >
                                                {{ __('academic.actions.remove_class') }}
                                            </x-filament::button>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>

        <!-- Interactive Offered Class Catalog -->
        @if ($this->quotaSummary['is_editable'])
            <x-filament::section
                :heading="__('academic.student_portal.study_plan.catalog_heading')"
                icon="heroicon-o-plus-circle"
            >
                @if ($this->offeredClasses === [])
                    <p style="font-size: 0.875rem; opacity: 0.75;">
                        {{ __('academic.student_portal.study_plan.empty_catalog') }}
                    </p>
                @else
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                            <thead>
                                <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); text-align: left;">
                                    <th style="padding: 0.55rem 0.5rem;">{{ __('academic.courses.fields.code') }}</th>
                                    <th style="padding: 0.55rem 0.5rem;">{{ __('academic.courses.fields.name') }}</th>
                                    <th style="padding: 0.55rem 0.5rem;">{{ __('academic.course_classes.fields.name') }}</th>
                                    <th style="padding: 0.55rem 0.5rem;">SKS</th>
                                    <th style="padding: 0.55rem 0.5rem;">{{ __('academic.course_classes.sections.schedule') }}</th>
                                    <th style="padding: 0.55rem 0.5rem;">{{ __('academic.course_classes.fields.seats_left') }}</th>
                                    <th style="padding: 0.55rem 0.5rem;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->offeredClasses as $class)
                                    <tr wire:key="offered-class-{{ $class['id'] }}" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                        <td style="padding: 0.55rem 0.5rem; font-family: monospace; font-weight: 600;">{{ $class['course_code'] }}</td>
                                        <td style="padding: 0.55rem 0.5rem; font-weight: 600;">{{ $class['course_name'] }}</td>
                                        <td style="padding: 0.55rem 0.5rem;"><x-filament::badge size="sm" color="info">{{ $class['class_name'] }}</x-filament::badge></td>
                                        <td style="padding: 0.55rem 0.5rem;">{{ $class['credits'] }}</td>
                                        <td style="padding: 0.55rem 0.5rem;">{{ $class['schedule'] }}</td>
                                        <td style="padding: 0.55rem 0.5rem;">{{ $class['seats_label'] }}</td>
                                        <td style="padding: 0.55rem 0.5rem; text-align: right;">
                                            @if ($class['is_selected'])
                                                <x-filament::button
                                                    wire:click="removeClass({{ $class['id'] }})"
                                                    color="danger"
                                                    size="sm"
                                                    icon="heroicon-o-trash"
                                                    :tooltip="__('academic.actions.remove_class')"
                                                    label-sr-only
                                                >
                                                    {{ __('academic.actions.remove_class') }}
                                                </x-filament::button>
                                            @else
                                                <x-filament::button
                                                    wire:click="addClass({{ $class['id'] }})"
                                                    color="success"
                                                    size="sm"
                                                    icon="heroicon-o-plus"
                                                    :tooltip="__('academic.actions.add_class')"
                                                    label-sr-only
                                                    :disabled="$class['is_full'] || $this->blockingStatus['blocked']"
                                                >
                                                    {{ __('academic.actions.add_class') }}
                                                </x-filament::button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>

