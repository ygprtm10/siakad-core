<x-filament-panels::page>
    <!-- Thesis proposal approval page requiring Periode Mulai*; logic-free Blade template -->
    <div style="min-width: 0; width: 100%; max-width: 100%; display: flex; flex-direction: column; gap: 1rem;">
        <div style="background-color: #e0f2fe; border: 1px solid #7dd3fc; color: #075985; border-radius: 0.5rem; padding: 0.875rem 1rem; font-size: 0.875rem; font-weight: 500;">
            {{ __('academic.thesis_proposals.banners.approve_period_required') }}
        </div>

        <form wire:submit="approve" style="min-width: 0; width: 100%; max-width: 100%;">
            <x-filament::section>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(18rem, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; color: #64748b; margin-bottom: 0.25rem;">
                            {{ __('academic.thesis_proposals.fields.student_name') }}
                        </div>
                        <div style="font-size: 0.9375rem; font-weight: 600;">
                            {{ $summary['student_identity'] ?? '-' }}
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; color: #64748b; margin-bottom: 0.25rem;">
                            {{ __('academic.thesis_proposals.fields.submission_date') }}
                        </div>
                        <div style="font-size: 0.9375rem;">
                            {{ $summary['submission_date'] ?? '-' }}
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; color: #64748b; margin-bottom: 0.25rem;">
                            {{ __('academic.thesis_proposals.fields.topic_proposal') }}
                        </div>
                        <div style="font-size: 0.875rem;">
                            {{ $summary['topic'] ?? '-' }}
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; color: #64748b; margin-bottom: 0.25rem;">
                            {{ __('academic.thesis_proposals.fields.topic_proposal_en') }}
                        </div>
                        <div style="font-size: 0.875rem;">
                            {{ $summary['topic_en'] ?? '-' }}
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; color: #64748b; margin-bottom: 0.25rem;">
                            {{ __('academic.thesis_proposals.fields.title_proposal') }}
                        </div>
                        <div style="font-size: 0.875rem;">
                            {{ $summary['title'] ?? '-' }}
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; color: #64748b; margin-bottom: 0.25rem;">
                            {{ __('academic.thesis_proposals.fields.title_proposal_en') }}
                        </div>
                        <div style="font-size: 0.875rem;">
                            {{ $summary['title_en'] ?? '-' }}
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 1.25rem;">
                    <div style="font-size: 0.75rem; font-weight: 600; color: #64748b; margin-bottom: 0.25rem;">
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

                    <div style="width: 100%; overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 0.5rem;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem; min-width: 28rem;">
                            <thead>
                                <tr style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                                    <th style="padding: 0.625rem 0.75rem; font-weight: 600; width: 4rem; text-align: center;">
                                        {{ __('academic.thesis_proposals.modals.advisees.columns.no') }}
                                    </th>
                                    <th style="padding: 0.625rem 0.75rem; font-weight: 600; width: 14rem;">
                                        {{ __('academic.thesis_proposals.fields.supervisor') }}
                                    </th>
                                    <th style="padding: 0.625rem 0.75rem; font-weight: 600;">
                                        {{ __('academic.thesis_proposals.fields.supervisor_name') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($supervisorRows as $row)
                                    <tr style="border-bottom: 1px solid #e2e8f0;">
                                        <td style="padding: 0.625rem 0.75rem; text-align: center;">
                                            {{ $row['no'] }}
                                        </td>
                                        <td style="padding: 0.625rem 0.75rem; font-weight: 600;">
                                            {{ $row['role'] }}
                                        </td>
                                        <td style="padding: 0.625rem 0.75rem;">
                                            {{ $row['name'] }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr style="background-color: #fef3c7; color: #92400e;">
                                        <td colspan="3" style="padding: 0.75rem; text-align: center; font-weight: 600;">
                                            {{ __('academic.thesis_proposals.banners.no_supervisors_warning') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <x-slot name="footer">
                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.75rem;">
                        <x-filament::button
                            tag="a"
                            :href="$backUrl"
                            color="info"
                            icon="heroicon-o-arrow-left"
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
