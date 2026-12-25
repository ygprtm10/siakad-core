<x-filament-panels::page>
    <!-- Manajemen CPL & Indikator Kinerja (IK) workspace inside OutcomeManagementResource, logic-free Blade template -->
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; width: 100%; max-width: 100%; min-width: 0;">
        <!-- Top Curriculum Summary Strip -->
        @include('filament.academic.components.curriculum-summary-strip', $this->getSummaryStripData())

        <!-- Hierarchical CPL + IK Table inside width-constrained native Filament Section -->
        <div style="width: 100%; max-width: 100%; min-width: 0;">
            <x-filament::section compact>
                @if (count($this->cplRows) === 0)
                    <div style="padding: 2.5rem 1rem; text-align: center; display: grid; gap: 0.35rem; justify-items: center;">
                        <x-filament::icon
                            icon="heroicon-o-check-badge"
                            style="width: 2rem; height: 2rem; opacity: 0.45;"
                        />
                        <div style="font-size: 0.9375rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.outcome_management.cpl.empty.heading') }}
                        </div>
                        <div style="font-size: 0.8125rem; opacity: 0.72;">
                            {{ __('academic.curriculum_management.outcome_management.cpl.empty.description') }}
                        </div>
                    </div>
                @else
                    <div style="width: 100%; max-width: 100%; min-width: 0; overflow-x: auto;">
                        <table class="fi-ta-table" style="width: 100%; table-layout: fixed; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell" style="width: 110px; text-align: left; padding: 0.75rem 0.75rem; font-size: 0.8125rem; font-weight: 600; white-space: nowrap;">
                                        {{ __('academic.curriculum_management.outcome_management.cpl.columns.code') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.75rem 0.75rem; font-size: 0.8125rem; font-weight: 600; white-space: normal;">
                                        {{ __('academic.curriculum_management.outcome_management.cpl.columns.description') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 165px; text-align: left; padding: 0.75rem 0.75rem; font-size: 0.8125rem; font-weight: 600; white-space: normal;">
                                        {{ __('academic.curriculum_management.outcome_management.cpl.columns.category') }}
                                    </th>
                                    @if ($this->canManage())
                                        <th class="fi-ta-header-cell" style="width: 140px; text-align: right; padding: 0.75rem 0.75rem; font-size: 0.8125rem; font-weight: 600; white-space: nowrap;">
                                            {{ __('academic.curriculum_management.outcome_management.cpl.columns.actions') }}
                                        </th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->cplRows as $cpl)
                                    <!-- Parent CPL Row -->
                                    <tr class="fi-ta-row" wire:key="cpl-row-{{ $cpl['id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.22); vertical-align: top;">
                                        <td style="width: 110px; padding: 0.75rem 0.75rem; font-size: 0.875rem; font-weight: 600; white-space: nowrap;">
                                            <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 0.35rem;">
                                                <span>{{ $cpl['code'] }}</span>
                                                @if ($cpl['is_mapped_to_university'])
                                                    <x-filament::badge color="info" size="sm">
                                                        {{ __('academic.curriculum_management.outcome_management.cpl.badges.university_cpl') }}
                                                    </x-filament::badge>
                                                @endif
                                            </div>
                                        </td>
                                        <td style="padding: 0.75rem 0.75rem; font-size: 0.875rem; line-height: 1.5; white-space: normal; word-break: break-word; overflow-wrap: anywhere;">
                                            <div>{{ $cpl['description_id'] }}</div>
                                            @if ($cpl['description_en'])
                                                <div style="margin-top: 0.25rem; font-size: 0.8125rem; opacity: 0.68; font-style: italic; white-space: normal; word-break: break-word; overflow-wrap: anywhere;">
                                                    {{ $cpl['description_en'] }}
                                                </div>
                                            @endif
                                        </td>
                                        <td style="width: 165px; padding: 0.75rem 0.75rem; font-size: 0.875rem; white-space: normal; word-break: break-word;">
                                            @if ($cpl['category'])
                                                <x-filament::badge color="gray" style="max-width: 100%; white-space: normal;">
                                                    {{ $cpl['category_label'] }}
                                                </x-filament::badge>
                                            @else
                                                <span style="opacity: 0.6;">-</span>
                                            @endif
                                        </td>
                                        @if ($this->canManage())
                                            <td style="width: 140px; padding: 0.75rem 0.75rem; text-align: right; white-space: nowrap;">
                                                <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 0.35rem;">
                                                    <x-filament::button
                                                        type="button"
                                                        icon="heroicon-o-pencil-square"
                                                        color="warning"
                                                        size="sm"
                                                        :tooltip="__('academic.curriculum_management.outcome_management.cpl.actions.edit_cpl')"
                                                        label-sr-only
                                                        wire:click="mountAction('editCpl', { cpl_id: {{ $cpl['id'] }} })"
                                                    >
                                                        {{ __('academic.curriculum_management.outcome_management.cpl.actions.edit_cpl') }}
                                                    </x-filament::button>

                                                    <x-filament::button
                                                        type="button"
                                                        icon="heroicon-o-plus"
                                                        color="success"
                                                        size="sm"
                                                        :tooltip="__('academic.curriculum_management.outcome_management.cpl.actions.add_ik')"
                                                        label-sr-only
                                                        wire:click="startAddIndicator({{ $cpl['id'] }})"
                                                    >
                                                        {{ __('academic.curriculum_management.outcome_management.cpl.actions.add_ik') }}
                                                    </x-filament::button>

                                                    <x-filament::dropdown placement="bottom-end">
                                                        <x-slot name="trigger">
                                                            <x-filament::button
                                                                type="button"
                                                                icon="heroicon-o-link"
                                                                color="info"
                                                                size="sm"
                                                                :tooltip="__('academic.curriculum_management.outcome_management.cpl.actions.more_options')"
                                                                label-sr-only
                                                            >
                                                                {{ __('academic.curriculum_management.outcome_management.cpl.actions.more_options') }}
                                                            </x-filament::button>
                                                        </x-slot>

                                                        <x-filament::dropdown.list>
                                                            <x-filament::dropdown.list.item
                                                                icon="heroicon-o-arrows-right-left"
                                                                color="info"
                                                                x-on:click="close"
                                                                wire:click="openMapUniversityCplModal({{ $cpl['id'] }})"
                                                            >
                                                                {{ __('academic.curriculum_management.outcome_management.cpl.actions.map_university_cpl') }}
                                                            </x-filament::dropdown.list.item>

                                                            <x-filament::dropdown.list.item
                                                                icon="heroicon-o-trash"
                                                                color="danger"
                                                                x-on:click="close"
                                                                wire:click="mountAction('deleteCpl', { cpl_id: {{ $cpl['id'] }} })"
                                                            >
                                                                {{ __('academic.curriculum_management.outcome_management.cpl.actions.delete_cpl') }}
                                                            </x-filament::dropdown.list.item>
                                                        </x-filament::dropdown.list>
                                                    </x-filament::dropdown>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>

                                    <!-- Saved Child Performance Indicator (IK) Rows -->
                                    @foreach ($cpl['indicators'] as $ik)
                                        <tr class="fi-ta-row" wire:key="ik-row-{{ $ik['id'] }}" style="border-top: 1px dashed rgba(128, 128, 128, 0.22); background-color: rgba(148, 163, 184, 0.06); vertical-align: top;">
                                            <td style="width: 110px; padding: 0.65rem 0.75rem 0.65rem 1.25rem; font-size: 0.84rem; font-weight: 600; white-space: nowrap;">
                                                <span style="opacity: 0.6; margin-right: 0.25rem;">&#8627;</span>{{ $ik['code'] }}
                                            </td>
                                            <td style="padding: 0.65rem 0.75rem; font-size: 0.84rem; line-height: 1.5; white-space: normal; word-break: break-word; overflow-wrap: anywhere;">
                                                <div>{{ $ik['description_id'] }}</div>
                                                @if ($ik['description_en'])
                                                    <div style="margin-top: 0.2rem; font-size: 0.78rem; opacity: 0.68; font-style: italic; white-space: normal; word-break: break-word; overflow-wrap: anywhere;">
                                                        {{ $ik['description_en'] }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td style="width: 165px; padding: 0.65rem 0.75rem; font-size: 0.84rem; white-space: normal; word-break: break-word;">
                                                @if ($ik['category'])
                                                    <x-filament::badge color="gray" size="sm" style="max-width: 100%; white-space: normal;">
                                                        {{ $ik['category_label'] }}
                                                    </x-filament::badge>
                                                @else
                                                    <span style="opacity: 0.6;">-</span>
                                                @endif
                                            </td>
                                            @if ($this->canManage())
                                                <td style="width: 140px; padding: 0.65rem 0.75rem; text-align: right; white-space: nowrap;">
                                                    <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 0.35rem;">
                                                        <x-filament::button
                                                            type="button"
                                                            icon="heroicon-o-pencil-square"
                                                            color="warning"
                                                            size="sm"
                                                            :tooltip="__('academic.curriculum_management.outcome_management.cpl.actions.edit_ik')"
                                                            label-sr-only
                                                            wire:click="mountAction('editIndicator', { indicator_id: {{ $ik['id'] }} })"
                                                        >
                                                            {{ __('academic.curriculum_management.outcome_management.cpl.actions.edit_ik') }}
                                                        </x-filament::button>

                                                        <x-filament::button
                                                            type="button"
                                                            icon="heroicon-o-trash"
                                                            color="danger"
                                                            size="sm"
                                                            :tooltip="__('academic.curriculum_management.outcome_management.cpl.actions.delete_ik')"
                                                            label-sr-only
                                                            wire:click="mountAction('deleteIndicator', { indicator_id: {{ $ik['id'] }} })"
                                                        >
                                                            {{ __('academic.curriculum_management.outcome_management.cpl.actions.delete_ik') }}
                                                        </x-filament::button>
                                                    </div>
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach

                                    <!-- Inline Indented "+ Tambah IK" Creation Row -->
                                    @if ($this->canManage() && $this->addingIndicatorForCplId === $cpl['id'])
                                        <tr wire:key="ik-inline-form-{{ $cpl['id'] }}" style="border-top: 1px dashed rgba(37, 99, 235, 0.35); background-color: rgba(37, 99, 235, 0.04); vertical-align: top;">
                                            <td style="width: 110px; padding: 0.75rem 0.5rem 0.75rem 0.75rem;">
                                                <div style="display: flex; align-items: flex-start; gap: 0.3rem;">
                                                    <span style="padding-top: 0.45rem; font-weight: 700; opacity: 0.65;">&#8627;</span>
                                                    <div style="flex: 1; min-width: 0; display: grid; gap: 0.25rem;">
                                                        <x-filament::input.wrapper :valid="! $errors->has('indicatorForm.code')">
                                                            <x-filament::input
                                                                type="text"
                                                                wire:model="indicatorForm.code"
                                                                maxlength="30"
                                                                :placeholder="__('academic.curriculum_management.outcome_management.cpl.placeholders.ik_code')"
                                                            />
                                                        </x-filament::input.wrapper>
                                                        @error('indicatorForm.code')
                                                            <span style="font-size: 0.75rem; color: #DC2626; white-space: normal;">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </td>

                                            <td style="padding: 0.75rem 0.75rem;">
                                                <div style="display: grid; gap: 0.5rem;">
                                                    <div style="display: grid; gap: 0.25rem;">
                                                        <x-filament::input.wrapper :valid="! $errors->has('indicatorForm.description_id')">
                                                            <textarea
                                                                wire:model="indicatorForm.description_id"
                                                                rows="2"
                                                                placeholder="{{ __('academic.curriculum_management.outcome_management.cpl.placeholders.ik_description_id') }}"
                                                                style="width: 100%; border: 0; background: transparent; padding: 0.5rem 0.75rem; font-size: 0.875rem; line-height: 1.45; resize: vertical; outline: none;"
                                                            ></textarea>
                                                        </x-filament::input.wrapper>
                                                        @error('indicatorForm.description_id')
                                                            <span style="font-size: 0.75rem; color: #DC2626; white-space: normal;">{{ $message }}</span>
                                                        @enderror
                                                    </div>

                                                    <x-filament::input.wrapper>
                                                        <textarea
                                                            wire:model="indicatorForm.description_en"
                                                            rows="2"
                                                            placeholder="{{ __('academic.curriculum_management.outcome_management.cpl.placeholders.ik_description_en') }}"
                                                            style="width: 100%; border: 0; background: transparent; padding: 0.5rem 0.75rem; font-size: 0.875rem; line-height: 1.45; resize: vertical; outline: none;"
                                                        ></textarea>
                                                    </x-filament::input.wrapper>
                                                </div>
                                            </td>

                                            <td style="width: 165px; padding: 0.75rem 0.75rem;">
                                                <x-filament::input.wrapper>
                                                    <x-filament::input.select wire:model="indicatorForm.category">
                                                        <option value="">{{ __('academic.curriculum_management.outcome_management.cpl.placeholders.category') }}</option>
                                                        @foreach ($this->categoryOptions as $categoryKey => $categoryLabel)
                                                            <option value="{{ $categoryKey }}">{{ $categoryLabel }}</option>
                                                        @endforeach
                                                    </x-filament::input.select>
                                                </x-filament::input.wrapper>
                                            </td>

                                            <td style="width: 140px; padding: 0.75rem 0.75rem; text-align: right; white-space: nowrap;">
                                                <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 0.35rem;">
                                                    <x-filament::button
                                                        type="button"
                                                        icon="heroicon-o-check"
                                                        color="success"
                                                        size="sm"
                                                        :tooltip="__('academic.curriculum_management.outcome_management.actions.save')"
                                                        label-sr-only
                                                        wire:click="saveIndicator"
                                                    >
                                                        {{ __('academic.curriculum_management.outcome_management.actions.save') }}
                                                    </x-filament::button>

                                                    <x-filament::button
                                                        type="button"
                                                        icon="heroicon-o-x-mark"
                                                        color="danger"
                                                        size="sm"
                                                        :tooltip="__('academic.curriculum_management.outcome_management.actions.cancel')"
                                                        label-sr-only
                                                        wire:click="cancelAddIndicator"
                                                    >
                                                        {{ __('academic.curriculum_management.outcome_management.actions.cancel') }}
                                                    </x-filament::button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>
        </div>
    </div>

    <!-- Native Filament 5 Modal: Pemetaan CPL Prodi -> CPL Umum -->
    <x-filament::modal
        id="map-university-cpl-modal"
        width="4xl"
        :heading="__('academic.curriculum_management.outcome_management.cpl.map_modal.heading')"
        icon="heroicon-o-link"
        icon-color="info"
    >
        <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem;">
            <!-- Chosen Study Program CPL Summary Card -->
            @if ($this->mappingTargetCpl)
                <x-filament::section compact>
                    <div style="display: grid; grid-template-columns: 8rem minmax(0, 1fr); gap: 0.4rem 0.75rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.72;">
                            {{ __('academic.curriculum_management.outcome_management.cpl.columns.code') }}
                        </span>
                        <span style="font-weight: 700;">
                            {{ $this->mappingTargetCpl['code'] }}
                        </span>

                        <span style="font-weight: 600; opacity: 0.72;">
                            {{ __('academic.curriculum_management.outcome_management.cpl.columns.description') }}
                        </span>
                        <span style="line-height: 1.5; word-break: break-word;">
                            {{ $this->mappingTargetCpl['description_id'] }}
                        </span>
                    </div>
                </x-filament::section>
            @endif

            <!-- Native Filament 5 Warning Callout -->
            <x-filament::callout
                color="warning"
                icon="heroicon-o-exclamation-triangle"
                :description="__('academic.curriculum_management.outcome_management.cpl.map_modal.warning_notice')"
            />

            <!-- University-Grouped CPL Umum Radio Table -->
            <x-filament::section compact>
                <div style="width: 100%; overflow-x: auto;">
                    <table class="fi-ta-table" style="width: 100%; table-layout: fixed; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="width: 56px; text-align: center; padding: 0.65rem 0.5rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.outcome_management.cpl.map_modal.columns.select') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 110px; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.outcome_management.cpl.map_modal.columns.code') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.outcome_management.cpl.map_modal.columns.description') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 100px; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.outcome_management.cpl.map_modal.columns.target_score') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 145px; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.outcome_management.cpl.map_modal.columns.category') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (count($this->universityCplModalData['groups']) === 0)
                                <!-- Fallback University Header + Empty State -->
                                <tr style="border-top: 1px solid rgba(128, 128, 128, 0.22); background-color: rgba(148, 163, 184, 0.12);">
                                    <td colspan="5" style="padding: 0.6rem 0.75rem; font-size: 0.84rem; font-weight: 700;">
                                        {{ $this->universityCplModalData['university_name'] }}
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="5" style="padding: 1.5rem 0.75rem; text-align: center; font-size: 0.875rem; opacity: 0.72;">
                                        {{ __('academic.curriculum_management.outcome_management.cpl.map_modal.empty') }}
                                    </td>
                                </tr>
                            @else
                                @foreach ($this->universityCplModalData['groups'] as $group)
                                    <!-- Level Group Header Row (University / Faculty) -->
                                    <tr wire:key="map-group-{{ $loop->index }}" style="border-top: 1px solid rgba(128, 128, 128, 0.22); background-color: rgba(148, 163, 184, 0.12);">
                                        <td colspan="5" style="padding: 0.6rem 0.75rem; font-size: 0.84rem; font-weight: 700;">
                                            {{ $group['label'] }}
                                        </td>
                                    </tr>

                                    @foreach ($group['items'] as $uCpl)
                                        <tr class="fi-ta-row" wire:key="university-cpl-{{ $uCpl['id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.18); vertical-align: top;">
                                            <td style="padding: 0.65rem 0.5rem; text-align: center;">
                                                <x-filament::input
                                                    type="radio"
                                                    name="selected_university_cpl"
                                                    value="{{ $uCpl['id'] }}"
                                                    wire:model="selectedUniversityCplId"
                                                    class="fi-radio-input"
                                                    style="width: 1rem; height: 1rem; cursor: pointer;"
                                                />
                                            </td>
                                            <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600; white-space: nowrap;">
                                                {{ $uCpl['code'] }}
                                            </td>
                                            <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; line-height: 1.5; white-space: normal; word-break: break-word; overflow-wrap: anywhere;">
                                                <div>{{ $uCpl['description_id'] }}</div>
                                                @if ($uCpl['description_en'])
                                                    <div style="margin-top: 0.2rem; font-size: 0.8rem; opacity: 0.68; font-style: italic; white-space: normal; word-break: break-word;">
                                                        {{ $uCpl['description_en'] }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td style="padding: 0.65rem 0.75rem; text-align: center; font-size: 0.875rem; font-weight: 600; font-variant-numeric: tabular-nums;">
                                                {{ $uCpl['target_score_display'] }}
                                            </td>
                                            <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; white-space: normal; word-break: break-word;">
                                                {{ $uCpl['category_label'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        </div>

        <x-slot name="footerActions">
            <x-filament::button
                type="button"
                color="warning"
                wire:click="closeMapUniversityCplModal"
            >
                {{ __('academic.curriculum_management.outcome_management.actions.cancel') }}
            </x-filament::button>

            <x-filament::button
                type="button"
                color="success"
                wire:click="confirmMapUniversityCpl"
            >
                {{ __('academic.curriculum_management.outcome_management.actions.save') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    <!-- Native Filament 5 Modal: Tambahkan CPL Umum (Multi-Select Checkbox Table) -->
    <x-filament::modal
        id="add-university-cpls-modal"
        width="4xl"
        :heading="__('academic.curriculum_management.outcome_management.cpl.add_university_modal.heading')"
        icon="heroicon-o-plus-circle"
        icon-color="success"
    >
        <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem;">
            <x-filament::section compact>
                <div style="width: 100%; overflow-x: auto;">
                    <table class="fi-ta-table" style="width: 100%; table-layout: fixed; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="width: 48px; text-align: center; padding: 0.65rem 0.5rem;">
                                    <x-filament::input.checkbox
                                        wire:model.live="selectAllUniversityCpls"
                                        :aria-label="__('academic.curriculum_management.outcome_management.cpl.add_university_modal.select_all')"
                                    />
                                </th>
                                <th class="fi-ta-header-cell" style="width: 110px; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.outcome_management.cpl.map_modal.columns.code') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.outcome_management.cpl.map_modal.columns.description') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 100px; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.outcome_management.cpl.map_modal.columns.target_score') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 145px; text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.curriculum_management.outcome_management.cpl.map_modal.columns.category') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (count($this->universityCplModalData['groups']) === 0)
                                <!-- Fallback University Header + Empty State -->
                                <tr style="border-top: 1px solid rgba(128, 128, 128, 0.22); background-color: rgba(148, 163, 184, 0.12);">
                                    <td colspan="5" style="padding: 0.6rem 0.75rem; font-size: 0.84rem; font-weight: 700;">
                                        {{ $this->universityCplModalData['university_name'] }}
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="5" style="padding: 1.5rem 0.75rem; text-align: center; font-size: 0.875rem; opacity: 0.72;">
                                        {{ __('academic.curriculum_management.outcome_management.cpl.map_modal.empty') }}
                                    </td>
                                </tr>
                            @else
                                @foreach ($this->universityCplModalData['groups'] as $group)
                                    <!-- Level Group Header Row (University / Faculty) -->
                                    <tr wire:key="add-group-{{ $loop->index }}" style="border-top: 1px solid rgba(128, 128, 128, 0.22); background-color: rgba(148, 163, 184, 0.12);">
                                        <td colspan="5" style="padding: 0.6rem 0.75rem; font-size: 0.84rem; font-weight: 700;">
                                            {{ $group['label'] }}
                                        </td>
                                    </tr>

                                    @foreach ($group['items'] as $uCpl)
                                        <tr class="fi-ta-row" wire:key="add-university-cpl-{{ $uCpl['id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.18); vertical-align: top;">
                                            <td style="padding: 0.65rem 0.5rem; text-align: center;">
                                                <x-filament::input.checkbox
                                                    value="{{ $uCpl['id'] }}"
                                                    wire:model.live="selectedAddUniversityCplIds"
                                                />
                                            </td>
                                            <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600; white-space: nowrap;">
                                                {{ $uCpl['code'] }}
                                            </td>
                                            <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; line-height: 1.5; white-space: normal; word-break: break-word; overflow-wrap: anywhere;">
                                                <div>{{ $uCpl['description_id'] }}</div>
                                                @if ($uCpl['description_en'])
                                                    <div style="margin-top: 0.2rem; font-size: 0.8rem; opacity: 0.68; font-style: italic; white-space: normal; word-break: break-word;">
                                                        {{ $uCpl['description_en'] }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td style="padding: 0.65rem 0.75rem; text-align: center; font-size: 0.875rem; font-weight: 600; font-variant-numeric: tabular-nums;">
                                                {{ $uCpl['target_score_display'] }}
                                            </td>
                                            <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; white-space: normal; word-break: break-word;">
                                                {{ $uCpl['category_label'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        </div>

        <x-slot name="footerActions">
            <x-filament::button
                type="button"
                color="warning"
                wire:click="closeAddUniversityCplsModal"
            >
                {{ __('academic.curriculum_management.outcome_management.actions.cancel') }}
            </x-filament::button>

            <x-filament::button
                type="button"
                color="success"
                wire:click="confirmAddUniversityCpls"
            >
                {{ __('academic.curriculum_management.outcome_management.actions.save') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</x-filament-panels::page>
