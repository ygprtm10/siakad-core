<!-- Logic-free Riwayat Pendaftaran (Data Pendaftar / Detail Pendaftar) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- 2-Column Read-Only Applicant Detail Header Grid -->
        <x-filament::section
            :heading="__('academic.student_admission_history.subheading')"
            compact
            style="min-width: 0; width: 100%; max-width: 100%;"
        >
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(270px, 1fr)); gap: 0.85rem 2rem; min-width: 0; width: 100%;">
                <!-- Left Column -->
                <div style="display: grid; gap: 0.6rem; min-width: 0;">
                    <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.applicant_code') }}</span>
                        <span style="font-weight: 600; font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['header_left']['applicant_code'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.program_type') }}</span>
                        <span>{{ $this->admissionViewData['header_left']['program_type'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.nim') }}</span>
                        <span style="font-weight: 600; font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['header_left']['nim'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.full_name') }}</span>
                        <span style="font-weight: 600;">{{ $this->admissionViewData['header_left']['full_name'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.birth_place') }}</span>
                        <span>{{ $this->admissionViewData['header_left']['birth_place'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.birth_date') }}</span>
                        <span style="font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['header_left']['birth_date'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.gender') }}</span>
                        <span>{{ $this->admissionViewData['header_left']['gender'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.religion') }}</span>
                        <span>{{ $this->admissionViewData['header_left']['religion'] ?? '-' }}</span>
                    </div>
                </div>

                <!-- Right Column -->
                <div style="display: grid; gap: 0.6rem; min-width: 0;">
                    <div style="display: grid; grid-template-columns: minmax(11rem, 13.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.period') }}</span>
                        <span style="font-weight: 600;">{{ $this->admissionViewData['header_right']['period'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(11rem, 13.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.registered_at') }}</span>
                        <span style="font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['header_right']['registered_at'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(11rem, 13.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.account_activated_at') }}</span>
                        <span style="font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['header_right']['account_activated_at'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(11rem, 13.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.is_account_active') }}</span>
                        <div>
                            @if ($this->admissionViewData['header_right']['is_account_active'] ?? false)
                                <x-filament::badge color="success" icon="heroicon-m-check">{{ __('academic.student_admission_history.badges.yes') }}</x-filament::badge>
                            @else
                                <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_admission_history.badges.no') }}</x-filament::badge>
                            @endif
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(11rem, 13.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.is_finalized') }}</span>
                        <div>
                            @if ($this->admissionViewData['header_right']['is_finalized'] ?? false)
                                <x-filament::badge color="success" icon="heroicon-m-check">{{ __('academic.student_admission_history.badges.yes') }}</x-filament::badge>
                            @else
                                <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_admission_history.badges.no') }}</x-filament::badge>
                            @endif
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(11rem, 13.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.is_online_registration') }}</span>
                        <div>
                            @if ($this->admissionViewData['header_right']['is_online_registration'] ?? false)
                                <x-filament::badge color="success" icon="heroicon-m-check">{{ __('academic.student_admission_history.badges.yes') }}</x-filament::badge>
                            @else
                                <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_admission_history.badges.no') }}</x-filament::badge>
                            @endif
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(11rem, 13.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.is_kip_recipient') }}</span>
                        <div>
                            @if ($this->admissionViewData['header_right']['is_kip_recipient'] ?? false)
                                <x-filament::badge color="success" icon="heroicon-m-check">{{ __('academic.student_admission_history.badges.yes') }}</x-filament::badge>
                            @else
                                <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_admission_history.badges.no') }}</x-filament::badge>
                            @endif
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(11rem, 13.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.recommender_name') }}</span>
                        <span style="min-width: 0; overflow-wrap: break-word;">{{ $this->admissionViewData['header_right']['recommender_name'] ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </x-filament::section>

        <!-- 4 Native Filament 5 Tabs: Pelengkap | Domisili | Pesantren | Pekerjaan -->
        <div style="min-width: 0; width: 100%;">
            <x-filament::tabs>
                <x-filament::tabs.item
                    :active="$this->activeTab === 'pelengkap'"
                    wire:click="setActiveTab('pelengkap')"
                    icon="heroicon-m-identification"
                >
                    {{ __('academic.student_admission_history.tabs.pelengkap') }}
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    :active="$this->activeTab === 'domisili'"
                    wire:click="setActiveTab('domisili')"
                    icon="heroicon-m-map-pin"
                >
                    {{ __('academic.student_admission_history.tabs.domisili') }}
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    :active="$this->activeTab === 'pesantren'"
                    wire:click="setActiveTab('pesantren')"
                    icon="heroicon-m-building-library"
                >
                    {{ __('academic.student_admission_history.tabs.pesantren') }}
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    :active="$this->activeTab === 'pekerjaan'"
                    wire:click="setActiveTab('pekerjaan')"
                    icon="heroicon-m-briefcase"
                >
                    {{ __('academic.student_admission_history.tabs.pekerjaan') }}
                </x-filament::tabs.item>
            </x-filament::tabs>
        </div>

        @if ($this->activeTab === 'pelengkap')
            <x-filament::section
                :heading="__('academic.student_admission_history.tabs.pelengkap')"
                compact
                style="min-width: 0; width: 100%; max-width: 100%;"
            >
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.85rem 2rem; min-width: 0;">
                    <div style="display: grid; gap: 0.6rem; min-width: 0;">
                        <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.nik') }}</span>
                            <span style="font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['tabs']['pelengkap']['left']['nik'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.kk_number') }}</span>
                            <span style="font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['tabs']['pelengkap']['left']['kk_number'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.email') }}</span>
                            <span style="min-width: 0; overflow-wrap: break-word;">{{ $this->admissionViewData['tabs']['pelengkap']['left']['email'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.telephone') }}</span>
                            <span style="font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['tabs']['pelengkap']['left']['telephone'] ?? '-' }}</span>
                        </div>
                    </div>

                    <div style="display: grid; gap: 0.6rem; min-width: 0;">
                        <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.mobile_phone') }}</span>
                            <span style="font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['tabs']['pelengkap']['right']['mobile_phone'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.nisn') }}</span>
                            <span style="font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['tabs']['pelengkap']['right']['nisn'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.npsn') }}</span>
                            <span style="font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['tabs']['pelengkap']['right']['npsn'] ?? '-' }}</span>
                        </div>
                    </div>
                </div>
            </x-filament::section>
        @elseif ($this->activeTab === 'domisili')
            <x-filament::section
                :heading="__('academic.student_admission_history.tabs.domisili')"
                compact
                style="min-width: 0; width: 100%; max-width: 100%;"
            >
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.85rem 2rem; min-width: 0;">
                    <div style="display: grid; gap: 0.6rem; min-width: 0;">
                        <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.address') }}</span>
                            <span style="min-width: 0; overflow-wrap: break-word;">{{ $this->admissionViewData['tabs']['domisili']['left']['address'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.rt') }}</span>
                            <span style="font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['tabs']['domisili']['left']['rt'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.rw') }}</span>
                            <span style="font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['tabs']['domisili']['left']['rw'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.hamlet') }}</span>
                            <span>{{ $this->admissionViewData['tabs']['domisili']['left']['hamlet'] ?? '-' }}</span>
                        </div>
                    </div>

                    <div style="display: grid; gap: 0.6rem; min-width: 0;">
                        <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.regency_city') }}</span>
                            <span>{{ $this->admissionViewData['tabs']['domisili']['right']['regency_city'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.country') }}</span>
                            <span>{{ $this->admissionViewData['tabs']['domisili']['right']['country'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(9rem, 11rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.postal_code') }}</span>
                            <span style="font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['tabs']['domisili']['right']['postal_code'] ?? '-' }}</span>
                        </div>
                    </div>
                </div>
            </x-filament::section>
        @elseif ($this->activeTab === 'pesantren')
            <x-filament::section
                :heading="__('academic.student_admission_history.tabs.pesantren')"
                compact
                style="min-width: 0; width: 100%; max-width: 100%;"
            >
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.85rem 2rem; min-width: 0;">
                    <div style="display: grid; gap: 0.6rem; min-width: 0;">
                        <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.has_pesantren_history') }}</span>
                            <div>
                                @if ($this->admissionViewData['tabs']['pesantren']['left']['has_pesantren_history'] ?? false)
                                    <x-filament::badge color="success" icon="heroicon-m-check">{{ __('academic.student_admission_history.badges.yes') }}</x-filament::badge>
                                @else
                                    <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_admission_history.badges.no') }}</x-filament::badge>
                                @endif
                            </div>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.pesantren_name') }}</span>
                            <span>{{ $this->admissionViewData['tabs']['pesantren']['left']['pesantren_name'] ?? '-' }}</span>
                        </div>
                    </div>

                    <div style="display: grid; gap: 0.6rem; min-width: 0;">
                        <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.pesantren_duration_years') }}</span>
                            <span style="font-variant-numeric: tabular-nums;">{{ $this->admissionViewData['tabs']['pesantren']['right']['pesantren_duration_years'] ?? '-' }}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.pesantren_address') }}</span>
                            <span style="min-width: 0; overflow-wrap: break-word;">{{ $this->admissionViewData['tabs']['pesantren']['right']['pesantren_address'] ?? '-' }}</span>
                        </div>
                    </div>
                </div>
            </x-filament::section>
        @else
            <x-filament::section
                :heading="__('academic.student_admission_history.tabs.pekerjaan')"
                compact
                style="min-width: 0; width: 100%; max-width: 100%;"
            >
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.85rem 2rem; min-width: 0;">
                    <div style="display: grid; gap: 0.6rem; min-width: 0;">
                        <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.occupation') }}</span>
                            <span>{{ $this->admissionViewData['tabs']['pekerjaan']['left']['occupation'] ?? '-' }}</span>
                        </div>
                    </div>

                    <div style="display: grid; gap: 0.6rem; min-width: 0;">
                        <div style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                            <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_admission_history.fields.workplace') }}</span>
                            <span>{{ $this->admissionViewData['tabs']['pekerjaan']['right']['workplace'] ?? '-' }}</span>
                        </div>
                    </div>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
