<!-- Logic-free Detail Berkas Pengajuan Yudisium page (100% native Filament 5 components & neutral fi-ta-* surfaces) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @if ($this->isParticipant)
            <x-filament::callout
                color="warning"
                icon="heroicon-o-exclamation-triangle"
                :description="__('yudisium.detail.participant_warning')"
            />
        @endif

        <x-filament::section :heading="__('yudisium.detail.sections.yudisium_data')" style="min-width: 0; width: 100%;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem 2rem;">
                <dl style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem 0.75rem; margin: 0; font-size: 0.875rem;">
                    @foreach ($this->summaryLeft as $item)
                        <dt style="font-weight: 600; opacity: 0.75;">{{ $item['label'] }}</dt>
                        <dd style="margin: 0; word-break: break-word;">
                            @if (! empty($item['badge']))
                                <x-filament::badge :color="$item['badge']">{{ $item['value'] }}</x-filament::badge>
                            @else
                                {{ $item['value'] }}
                            @endif
                        </dd>
                    @endforeach
                </dl>

                <dl style="display: grid; grid-template-columns: minmax(9.5rem, 11rem) minmax(0, 1fr); gap: 0.5rem 0.75rem; margin: 0; font-size: 0.875rem;">
                    @foreach ($this->summaryRight as $item)
                        <dt style="font-weight: 600; opacity: 0.75;">{{ $item['label'] }}</dt>
                        <dd style="margin: 0; word-break: break-word;">
                            @if (! empty($item['badge']))
                                <x-filament::badge :color="$item['badge']">{{ $item['value'] }}</x-filament::badge>
                            @else
                                {{ $item['value'] }}
                            @endif
                        </dd>
                    @endforeach
                </dl>
            </div>
        </x-filament::section>

        <x-filament::section
            :heading="__('yudisium.detail.sections.requirements')"
            :description="__('yudisium.detail.sections.requirements_subtitle')"
            style="min-width: 0; width: 100%;"
        >
            @if (! empty($this->documentRows))
                <div class="fi-ta-ctn">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                            <table class="fi-ta-table siakad-ta-table" style="min-width: 58rem; width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 3.5rem;">
                                            {{ __('yudisium.detail.requirements_table.no') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 15rem;">
                                            {{ __('yudisium.detail.requirements_table.name') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 17rem;">
                                            {{ __('yudisium.detail.requirements_table.upload') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 12rem;">
                                            {{ __('yudisium.detail.requirements_table.verification_status') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 14rem;">
                                            {{ __('yudisium.detail.requirements_table.revision_notes') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->documentRows as $doc)
                                        <tr class="fi-ta-row" wire:key="yudisium-doc-row-{{ $doc['id'] }}">
                                            <td style="text-align: center; font-variant-numeric: tabular-nums; vertical-align: top;">
                                                {{ $doc['no'] }}
                                            </td>
                                            <td style="white-space: normal; font-weight: 500; vertical-align: top;">
                                                {{ $doc['requirement_name'] }}
                                            </td>
                                            <td style="vertical-align: top;">
                                                <div style="display: flex; flex-direction: column; gap: 0.45rem;">
                                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                                                        <div style="min-width: 0; flex: 1;">
                                                            @if (! empty($doc['file_url']))
                                                                <a
                                                                    href="{{ $doc['file_url'] }}"
                                                                    target="_blank"
                                                                    rel="noopener noreferrer"
                                                                    class="fi-link"
                                                                    style="text-decoration: underline; font-size: 0.8125rem; word-break: break-all;"
                                                                >
                                                                    {{ $doc['file_name'] ?? __('yudisium.actions.open_file') }}
                                                                </a>
                                                            @elseif (! empty($doc['file_name']))
                                                                <span style="font-size: 0.8125rem; font-weight: 500; word-break: break-all;">
                                                                    {{ $doc['file_name'] }}
                                                                </span>
                                                            @else
                                                                <span style="font-size: 0.8125rem; opacity: 0.65;">
                                                                    {{ __('yudisium.detail.not_uploaded') }}
                                                                </span>
                                                            @endif
                                                        </div>

                                                        @if ($this->canManage())
                                                            <div style="display: inline-flex; align-items: center; gap: 0.35rem; flex-shrink: 0;">
                                                                <x-filament::button
                                                                    type="button"
                                                                    size="sm"
                                                                    color="info"
                                                                    icon="heroicon-m-pencil-square"
                                                                    :tooltip="__('yudisium.actions.upload_file')"
                                                                    label-sr-only
                                                                    wire:click="mountAction('uploadDocumentFile', { documentId: {{ $doc['id'] }} })"
                                                                >
                                                                    {{ __('yudisium.actions.upload_file') }}
                                                                </x-filament::button>

                                                                @if (! empty($doc['has_file']))
                                                                    <x-filament::button
                                                                        type="button"
                                                                        size="sm"
                                                                        color="danger"
                                                                        icon="heroicon-m-trash"
                                                                        :tooltip="__('yudisium.actions.delete_file')"
                                                                        label-sr-only
                                                                        wire:click="mountAction('deleteDocumentFile', { documentId: {{ $doc['id'] }} })"
                                                                    >
                                                                        {{ __('yudisium.actions.delete_file') }}
                                                                    </x-filament::button>
                                                                @endif
                                                            </div>
                                                        @endif
                                                    </div>

                                                    <div style="font-size: 0.75rem; opacity: 0.7;">
                                                        {{ $doc['updated_at_label'] }}
                                                    </div>
                                                </div>
                                            </td>
                                            <td style="vertical-align: top;">
                                                <x-filament::input.wrapper>
                                                    <x-filament::input.select
                                                        wire:model="documentForms.{{ $doc['id'] }}.verification_status"
                                                        :disabled="! $this->canManage()"
                                                        :aria-label="$doc['requirement_name']"
                                                    >
                                                        @foreach ($this->statusOptions as $statusValue => $statusLabel)
                                                            <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                                                        @endforeach
                                                    </x-filament::input.select>
                                                </x-filament::input.wrapper>
                                            </td>
                                            <td style="vertical-align: top;">
                                                <x-filament::input.wrapper>
                                                    <x-filament::input
                                                        type="text"
                                                        wire:model="documentForms.{{ $doc['id'] }}.revision_notes"
                                                        :disabled="! $this->canManage()"
                                                        :placeholder="__('yudisium.detail.requirements_table.revision_placeholder')"
                                                        :aria-label="__('yudisium.detail.requirements_table.revision_notes')"
                                                    />
                                                </x-filament::input.wrapper>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @else
                <x-filament::callout
                    color="info"
                    icon="heroicon-o-information-circle"
                    :description="__('yudisium.detail.requirements_table.empty')"
                />
            @endif
        </x-filament::section>

        <x-filament::section :heading="__('yudisium.detail.sections.identity_documents')" style="min-width: 0; width: 100%;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                <!-- Upload KTP Card -->
                <x-filament::section
                    :heading="__('yudisium.detail.identity.ktp_title')"
                    :description="__('yudisium.detail.identity.ktp_subtitle')"
                    compact
                >
                    <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                        <div>
                            <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.35rem;">
                                {{ __('yudisium.detail.identity.verification_status') }}
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input.select
                                    wire:model="identityForms.ktp_verification_status"
                                    :disabled="! $this->canManage()"
                                    :aria-label="__('yudisium.detail.identity.ktp_title')"
                                >
                                    @foreach ($this->statusOptions as $statusValue => $statusLabel)
                                        <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                        </div>

                        <div style="display: flex; align-items: center; justify-content: center; min-height: 11rem; border-radius: 0.5rem; border: 1px dashed rgba(128, 128, 128, 0.35); padding: 0.75rem; overflow: hidden;">
                            @if (! empty($this->identityCards['ktp']['file_url']))
                                <a href="{{ $this->identityCards['ktp']['file_url'] }}" target="_blank" rel="noopener noreferrer">
                                    <img
                                        src="{{ $this->identityCards['ktp']['file_url'] }}"
                                        alt="{{ __('yudisium.detail.identity.ktp_title') }}"
                                        style="max-height: 10.5rem; max-width: 100%; border-radius: 0.375rem; object-fit: contain;"
                                    >
                                </a>
                            @else
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 0.45rem; opacity: 0.65; text-align: center;">
                                    <x-filament::icon icon="heroicon-o-identification" style="width: 2.5rem; height: 2.5rem;" />
                                    <span style="font-size: 0.8125rem;">{{ __('yudisium.detail.identity.empty_ktp') }}</span>
                                </div>
                            @endif
                        </div>

                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;">
                            <span style="font-size: 0.75rem; opacity: 0.7;">
                                {{ $this->identityCards['ktp']['updated_at_label'] ?? __('yudisium.detail.never_updated') }}
                            </span>

                            @if ($this->canManage())
                                <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <x-filament::button
                                        type="button"
                                        size="sm"
                                        color="info"
                                        icon="heroicon-m-pencil-square"
                                        :tooltip="__('yudisium.actions.upload_file')"
                                        label-sr-only
                                        wire:click="mountAction('uploadIdentityFile', { type: 'ktp' })"
                                    >
                                        {{ __('yudisium.actions.upload_file') }}
                                    </x-filament::button>

                                    @if (! empty($this->identityCards['ktp']['has_file']))
                                        <x-filament::button
                                            type="button"
                                            size="sm"
                                            color="danger"
                                            icon="heroicon-m-trash"
                                            :tooltip="__('yudisium.actions.delete_file')"
                                            label-sr-only
                                            wire:click="mountAction('deleteIdentityFile', { type: 'ktp' })"
                                        >
                                            {{ __('yudisium.actions.delete_file') }}
                                        </x-filament::button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </x-filament::section>

                <!-- Upload Pas Foto Card -->
                <x-filament::section
                    :heading="__('yudisium.detail.identity.photo_title')"
                    :description="__('yudisium.detail.identity.photo_subtitle')"
                    compact
                >
                    <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                        <div>
                            <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.35rem;">
                                {{ __('yudisium.detail.identity.verification_status') }}
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input.select
                                    wire:model="identityForms.photo_verification_status"
                                    :disabled="! $this->canManage()"
                                    :aria-label="__('yudisium.detail.identity.photo_title')"
                                >
                                    @foreach ($this->statusOptions as $statusValue => $statusLabel)
                                        <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                        </div>

                        <div style="display: flex; align-items: center; justify-content: center; min-height: 11rem; border-radius: 0.5rem; border: 1px dashed rgba(128, 128, 128, 0.35); padding: 0.75rem; overflow: hidden;">
                            @if (! empty($this->identityCards['photo']['file_url']))
                                <a href="{{ $this->identityCards['photo']['file_url'] }}" target="_blank" rel="noopener noreferrer">
                                    <img
                                        src="{{ $this->identityCards['photo']['file_url'] }}"
                                        alt="{{ __('yudisium.detail.identity.photo_title') }}"
                                        style="max-height: 10.5rem; max-width: 100%; border-radius: 0.375rem; object-fit: contain;"
                                    >
                                </a>
                            @else
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 0.45rem; opacity: 0.65; text-align: center;">
                                    <x-filament::icon icon="heroicon-o-user-circle" style="width: 2.5rem; height: 2.5rem;" />
                                    <span style="font-size: 0.8125rem;">{{ __('yudisium.detail.identity.empty_photo') }}</span>
                                </div>
                            @endif
                        </div>

                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;">
                            <span style="font-size: 0.75rem; opacity: 0.7;">
                                {{ $this->identityCards['photo']['updated_at_label'] ?? __('yudisium.detail.never_updated') }}
                            </span>

                            @if ($this->canManage())
                                <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <x-filament::button
                                        type="button"
                                        size="sm"
                                        color="info"
                                        icon="heroicon-m-pencil-square"
                                        :tooltip="__('yudisium.actions.upload_file')"
                                        label-sr-only
                                        wire:click="mountAction('uploadIdentityFile', { type: 'photo' })"
                                    >
                                        {{ __('yudisium.actions.upload_file') }}
                                    </x-filament::button>

                                    @if (! empty($this->identityCards['photo']['has_file']))
                                        <x-filament::button
                                            type="button"
                                            size="sm"
                                            color="danger"
                                            icon="heroicon-m-trash"
                                            :tooltip="__('yudisium.actions.delete_file')"
                                            label-sr-only
                                            wire:click="mountAction('deleteIdentityFile', { type: 'photo' })"
                                        >
                                            {{ __('yudisium.actions.delete_file') }}
                                        </x-filament::button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </x-filament::section>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
