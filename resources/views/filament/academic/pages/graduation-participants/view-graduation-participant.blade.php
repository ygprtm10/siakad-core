<!-- Logic-free Detail Peserta Wisuda page -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @if (! empty($this->detailViewData['is_validated']))
            <x-filament::callout
                color="info"
                icon="heroicon-o-lock-closed"
                :description="__('graduation_participant.validated_lock_notice')"
            />
        @endif

        <x-filament::section>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.85rem 2rem; font-size: 0.875rem;">
                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_participant.fields.yudisium_student') }}</span>
                        <span style="font-weight: 600;">{{ $this->detailViewData['student_display'] ?? '-' }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_participant.fields.cohort') }}</span>
                        <span>{{ $this->detailViewData['cohort'] ?? '-' }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_participant.fields.study_program') }}</span>
                        <span>{{ $this->detailViewData['study_program'] ?? '-' }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_participant.fields.yudisium_period') }}</span>
                        <span>{{ $this->detailViewData['yudisium_period'] ?? '-' }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_participant.fields.ipk') }}</span>
                        <span>{{ $this->detailViewData['ipk'] ?? '-' }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_participant.fields.graduation_period') }}</span>
                        <span style="font-weight: 600;">{{ $this->detailViewData['graduation_period'] ?? '-' }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(10rem, 12.5rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_participant.fields.graduation_group') }}</span>
                        <span>{{ $this->detailViewData['graduation_group'] ?? '-' }}</span>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <div style="display: grid; grid-template-columns: minmax(11rem, 14rem) minmax(0, 1fr); gap: 0.5rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_participant.fields.agrees_to_attend') }}</span>
                        <div>
                            <x-filament::badge :color="! empty($this->detailViewData['agrees_to_attend']) ? 'success' : 'gray'">
                                {{ ! empty($this->detailViewData['agrees_to_attend']) ? __('graduation_participant.boolean.yes') : __('graduation_participant.boolean.no') }}
                            </x-filament::badge>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(11rem, 14rem) minmax(0, 1fr); gap: 0.5rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_participant.fields.is_validated') }}</span>
                        <div>
                            <x-filament::badge :color="! empty($this->detailViewData['is_validated']) ? 'success' : 'warning'">
                                {{ ! empty($this->detailViewData['is_validated']) ? __('graduation_participant.boolean.yes') : __('graduation_participant.boolean.no') }}
                            </x-filament::badge>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(11rem, 14rem) minmax(0, 1fr); gap: 0.5rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_participant.fields.is_present') }}</span>
                        <div>
                            <x-filament::badge :color="! empty($this->detailViewData['is_present']) ? 'success' : 'gray'">
                                {{ ! empty($this->detailViewData['is_present']) ? __('graduation_participant.boolean.yes') : __('graduation_participant.boolean.no') }}
                            </x-filament::badge>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(11rem, 14rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_participant.fields.invitations_count') }}</span>
                        <span>{{ (int) ($this->detailViewData['invitations_count'] ?? 0) }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: minmax(11rem, 14rem) minmax(0, 1fr); gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.75;">{{ __('graduation_participant.fields.extra_invitations_count') }}</span>
                        <span>{{ (int) ($this->detailViewData['extra_invitations_count'] ?? 0) }}</span>
                    </div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
