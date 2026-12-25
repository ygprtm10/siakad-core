<x-filament-panels::page>
    <!-- Thesis proposal approval page requiring Periode Mulai*; logic-free Blade template -->
    <div style="min-width: 0; width: 100%; max-width: 100%; display: flex; flex-direction: column; gap: 1rem;">
        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
            :description="__('academic.thesis_proposals.banners.approve_period_required')"
        />

        <form wire:submit="approve" style="min-width: 0; width: 100%; max-width: 100%;">
            <x-filament::section>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(18rem, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72; margin-bottom: 0.25rem;">
                            {{ __('academic.thesis_proposals.fields.student_name') }}
                        </div>
                        <div style="font-size: 0.9375rem; font-weight: 600;">
                            {{ $summary['student_identity'] ?? '-' }}
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72; margin-bottom: 0.25rem;">
                            {{ __('academic.thesis_proposals.fields.submission_date') }}
                        </div>
                        <div style="font-size: 0.9375rem;">
                            {{ $summary['submission_date'] ?? '-' }}
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72; margin-bottom: 0.25rem;">
                            {{ __('academic.thesis_proposals.fields.topic_proposal') }}
                        </div>
                        <div style="font-size: 0.875rem;">
                            {{ $summary['topic'] ?? '-' }}
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72; margin-bottom: 0.25rem;">
                            {{ __('academic.thesis_proposals.fields.topic_proposal_en') }}
                        </div>
                        <div style="font-size: 0.875rem;">
                            {{ $summary['topic_en'] ?? '-' }}
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72; margin-bottom: 0.25rem;">
                            {{ __('academic.thesis_proposals.fields.title_proposal') }}
                        </div>
                        <div style="font-size: 0.875rem;">
                            {{ $summary['title'] ?? '-' }}
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72; margin-bottom: 0.25rem;">
                            {{ __('academic.thesis_proposals.fields.title_proposal_en') }}
                        </div>
                        <div style="font-size: 0.875rem;">
                            {{ $summary['title_en'] ?? '-' }}
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 1.25rem;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72; margin-bottom: 0.25rem;">
                        {{ __('academic.thesis_proposals.fields.abstract') }}
                    </div>
                    <div style="font-size: 0.875rem; white-space: pre-line;">
                        {{ $summary['abstract'] ?? '-' }}
                    </div>
                </div>

                <div style="margin-bottom: 1.5rem; max-width: 32rem;">
                    {{ $this->form }}
                </div>

                <div style="min-width: 0; width: 100%; max-width: 100%;">
                    <div style="font-size: 0.875rem; font-weight: 700; margin-bottom: 0.5rem;">
                        {{ __('academic.thesis_proposals.fields.supervisors_section') }}
                    </div>

                    @if (empty($supervisorRows))
                        <x-filament::callout
                            color="warning"
                            icon="heroicon-o-exclamation-triangle"
                            :description="__('academic.thesis_proposals.banners.no_supervisors_warning')"
                        />
                    @else
                        <div class="fi-ta-ctn">
                            <div class="fi-ta-main">
                                <div class="fi-ta-content-ctn">
                                    <table class="fi-ta-table siakad-ta-table" style="min-width: 28rem;">
                                        <thead>
                                            <tr>
                                                <th class="fi-ta-header-cell fi-align-center" style="width: 4rem;">
                                                    {{ __('academic.thesis_proposals.modals.advisees.columns.no') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 14rem;">
                                                    {{ __('academic.thesis_proposals.fields.supervisor') }}
                                                </th>
                                                <th class="fi-ta-header-cell">
                                                    {{ __('academic.thesis_proposals.fields.supervisor_name') }}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($supervisorRows as $row)
                                                <tr class="fi-ta-row">
                                                    <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                        {{ $row['no'] }}
                                                    </td>
                                                    <td style="font-weight: 600;">
                                                        {{ $row['role'] }}
                                                    </td>
                                                    <td>
                                                        {{ $row['name'] }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <x-slot name="footer">
                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.75rem;">
                        <x-filament::button
                            tag="a"
                            :href="$backUrl"
                            color="gray"
                            icon="heroicon-o-arrow-uturn-left"
                        >
                            {{ __('academic.thesis_proposals.actions.back') }}
                        </x-filament::button>

                        <x-filament::button
                            type="submit"
                            color="primary"
                            icon="heroicon-o-check"
                        >
                            {{ __('academic.thesis_proposals.actions.approve_proposal') }}
                        </x-filament::button>
                    </div>
                </x-slot>
            </x-filament::section>
        </form>
    </div>
</x-filament-panels::page>
