<!-- Native Filament 5 SEVIMA Login As (set_loginas) page on /spmb/set-loginas -->
<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <!-- Section 1: Applicant Search Card -->
        <x-filament::section
            :heading="__('spmb.login_as.search.section_title')"
            :description="__('spmb.login_as.search.section_description')"
            icon="heroicon-o-magnifying-glass"
            icon-color="primary"
        >
            <form wire:submit="searchApplicant" style="display: flex; flex-direction: column; gap: 1rem;">
                <div>
                    {{ $this->form }}
                </div>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
                    <x-filament::button
                        type="submit"
                        color="primary"
                        icon="heroicon-m-magnifying-glass"
                        wire:loading.attr="disabled"
                    >
                        {{ __('spmb.login_as.actions.search') }}
                    </x-filament::button>

                    <x-filament::button
                        type="button"
                        color="gray"
                        outlined
                        icon="heroicon-m-arrow-path"
                        wire:click="resetSelection"
                        wire:loading.attr="disabled"
                    >
                        {{ __('spmb.login_as.actions.reset') }}
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        <!-- Section 2: SEVIMA-Style Applicant Preview Card -->
        <x-filament::section
            :heading="__('spmb.login_as.preview.section_title')"
            :description="__('spmb.login_as.preview.section_description')"
            icon="heroicon-o-identification"
            icon-color="primary"
        >
            <x-slot name="afterHeader">
                @if ($this->previewData['status_label'])
                    <x-filament::badge :color="$this->previewData['status_color']">
                        {{ $this->previewData['status_label'] }}
                    </x-filament::badge>
                @else
                    <x-filament::badge color="gray">
                        {{ __('spmb.login_as.preview.empty_badge') }}
                    </x-filament::badge>
                @endif
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(15rem, 1fr)); gap: 1.5rem; align-items: start;">
                <!-- Left Column: Applicant Photo or Neutral Silhouette / Initials Avatar -->
                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.75rem; padding: 1.5rem; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.25); background: rgba(148, 163, 184, 0.06); max-width: 16rem; width: 100%; margin: 0 auto;">
                    @if ($this->previewData['photo_url'])
                        <img
                            src="{{ $this->previewData['photo_url'] }}"
                            alt="{{ $this->previewData['full_name'] }}"
                            style="width: 8.5rem; height: 10.5rem; object-fit: cover; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.3);"
                        />
                    @elseif ($this->previewData['has_applicant'])
                        <div style="width: 8.5rem; height: 10.5rem; border-radius: 0.75rem; background: rgba(79, 70, 229, 0.12); color: rgb(79, 70, 229); display: flex; align-items: center; justify-content: center; font-size: 2.25rem; font-weight: 800; letter-spacing: 0.05em;">
                            {{ $this->previewData['initials'] }}
                        </div>
                    @else
                        <div style="width: 8.5rem; height: 10.5rem; border-radius: 0.75rem; background: rgba(148, 163, 184, 0.16); color: rgba(100, 116, 139, 0.85); display: flex; align-items: center; justify-content: center;">
                            <x-filament::icon
                                icon="heroicon-o-user"
                                style="width: 3.75rem; height: 3.75rem;"
                            />
                        </div>
                    @endif

                    @if ($this->previewData['has_applicant'] && $this->previewData['email'])
                        <div style="font-size: 0.75rem; opacity: 0.75; text-align: center; word-break: break-word;">
                            {{ $this->previewData['email'] }}
                        </div>
                    @endif
                </div>

                <!-- Right Column: Key-Value Identity, Program Choices & Information Grid -->
                <div style="grid-column: span 2 / span 2; display: flex; flex-direction: column; gap: 1.25rem; min-width: 0;">
                    <div style="border: 1px solid rgba(148, 163, 184, 0.25); border-radius: 0.75rem; overflow: hidden;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                            <tbody>
                                <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                    <th scope="row" style="width: 12rem; padding: 0.875rem 1rem; text-align: left; font-weight: 600; background: rgba(148, 163, 184, 0.06); vertical-align: top;">
                                        {{ __('spmb.login_as.preview.fields.registration_number') }}
                                    </th>
                                    <td style="padding: 0.875rem 1rem; font-weight: 700;">
                                        {{ $this->previewData['registration_number'] }}
                                    </td>
                                </tr>
                                <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                    <th scope="row" style="width: 12rem; padding: 0.875rem 1rem; text-align: left; font-weight: 600; background: rgba(148, 163, 184, 0.06); vertical-align: top;">
                                        {{ __('spmb.login_as.preview.fields.full_name') }}
                                    </th>
                                    <td style="padding: 0.875rem 1rem; font-weight: 600;">
                                        {{ $this->previewData['full_name'] }}
                                    </td>
                                </tr>
                                <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                    <th scope="row" style="width: 12rem; padding: 0.875rem 1rem; text-align: left; font-weight: 600; background: rgba(148, 163, 184, 0.06); vertical-align: top;">
                                        {{ __('spmb.login_as.preview.fields.study_programs') }}
                                    </th>
                                    <td style="padding: 0.875rem 1rem;">
                                        @if (count($this->previewData['program_choices']) > 0)
                                            <ul style="list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 0.35rem;">
                                                @foreach ($this->previewData['program_choices'] as $choiceLabel)
                                                    <li style="font-weight: 500;">{{ $choiceLabel }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row" style="width: 12rem; padding: 0.875rem 1rem; text-align: left; font-weight: 600; background: rgba(148, 163, 184, 0.06); vertical-align: top;">
                                        {{ __('spmb.login_as.preview.fields.information') }}
                                    </th>
                                    <td style="padding: 0.875rem 1rem;">
                                        {{ $this->previewData['information'] }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    @if ($this->previewData['has_applicant'])
                        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.75rem;">
                            <x-filament::button
                                type="button"
                                color="primary"
                                icon="heroicon-m-arrow-right-on-rectangle"
                                wire:click="loginAsApplicant"
                                wire:loading.attr="disabled"
                            >
                                {{ __('spmb.login_as.actions.login_as_applicant') }}
                            </x-filament::button>
                        </div>
                    @endif
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
