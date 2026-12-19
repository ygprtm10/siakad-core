<x-filament-panels::page>
    <!-- Tahun Kurikulum > Ketentuan Akademik workspace (4 tabs: Skala Nilai, Batas SKS, Predikat Kelulusan, Aturan Evaluasi), logic-free Blade template -->
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; width: 100%; max-width: 100%; min-width: 0;">
        <!-- Top Curriculum Year Summary Strip -->
        @include('filament.academic.components.curriculum-year-summary-strip', $this->getSummaryStripData())

        <!-- 4 Native Filament 5 Tabs -->
        <x-filament::tabs>
            <x-filament::tabs.item
                :active="$this->activeTab === \App\Filament\Academic\Resources\CurriculumYears\Pages\ManageCurriculumAcademicProvisions::TAB_GRADE_SCALES"
                icon="heroicon-o-scale"
                wire:click="switchTab('grade_scales')"
            >
                {{ __('academic.curriculum_management.curriculum_years.academic_provisions.tabs.grade_scales') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$this->activeTab === \App\Filament\Academic\Resources\CurriculumYears\Pages\ManageCurriculumAcademicProvisions::TAB_CREDIT_LIMITS"
                icon="heroicon-o-calculator"
                wire:click="switchTab('credit_limits')"
            >
                {{ __('academic.curriculum_management.curriculum_years.academic_provisions.tabs.credit_limits') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$this->activeTab === \App\Filament\Academic\Resources\CurriculumYears\Pages\ManageCurriculumAcademicProvisions::TAB_GRADUATION_PREDICATES"
                icon="heroicon-o-academic-cap"
                wire:click="switchTab('graduation_predicates')"
            >
                {{ __('academic.curriculum_management.curriculum_years.academic_provisions.tabs.graduation_predicates') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$this->activeTab === \App\Filament\Academic\Resources\CurriculumYears\Pages\ManageCurriculumAcademicProvisions::TAB_EVALUATION_RULES"
                icon="heroicon-o-clipboard-document-check"
                wire:click="switchTab('evaluation_rules')"
            >
                {{ __('academic.curriculum_management.curriculum_years.academic_provisions.tabs.evaluation_rules') }}
            </x-filament::tabs.item>
        </x-filament::tabs>

        <!-- TAB 1: SKALA NILAI -->
        @if ($this->activeTab === 'grade_scales')
            @if (! $this->isEditing)
                <!-- Toolbar: Left Effective Period Select, Right Ubah Data & Salin Data -->
                <x-filament::section compact>
                    <div style="display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem;">
                        <div style="flex: 1 1 18rem; max-width: 24rem; min-width: 0;">
                            {{ $this->periodFilterForm }}
                        </div>

                        @if ($this->canManage())
                            <div style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                                <x-filament::button
                                    type="button"
                                    color="warning"
                                    icon="heroicon-o-pencil-square"
                                    wire:click="startEditing"
                                >
                                    {{ __('academic.curriculum_management.curriculum_years.academic_provisions.actions.edit_data') }}
                                </x-filament::button>

                                <x-filament::button
                                    type="button"
                                    color="warning"
                                    icon="heroicon-o-document-duplicate"
                                    wire:click="mountAction('copyGradeScales')"
                                >
                                    {{ __('academic.curriculum_management.study_program_curricula.actions.copy_data') }}
                                </x-filament::button>
                            </div>
                        @endif
                    </div>
                </x-filament::section>

                <!-- Conditional Fallback / Inheritance Info Banner -->
                @if ($this->gradeScaleViewData['banner_message'] ?? null)
                    <x-filament::section compact>
                        <div style="display: flex; align-items: center; gap: 0.75rem; border-left: 3px solid #0891B2; padding-left: 0.875rem;">
                            <x-filament::icon
                                icon="heroicon-o-information-circle"
                                style="width: 1.25rem; height: 1.25rem; color: #0891B2; flex-shrink: 0;"
                            />
                            <span style="font-size: 0.875rem;">
                                {{ $this->gradeScaleViewData['banner_message'] }}
                            </span>
                        </div>
                    </x-filament::section>
                @endif

                <!-- 6-Column Read-Only Grade Scale Table -->
                <x-filament::section compact>
                    <div style="overflow-x: auto;">
                        <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell" style="width: 7rem; text-align: left; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.grade') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 8rem; text-align: right; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.grade_point') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 9rem; text-align: right; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.min_score') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 9rem; text-align: right; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.max_score') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.description') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 8.5rem; text-align: center; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                        {{ __('academic.curriculum_management.study_program_curricula.grade_scales.columns.is_default') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->gradeScaleViewData['rows'] ?? [] as $row)
                                    <tr class="fi-ta-row" wire:key="level-grade-scale-{{ $loop->index }}" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                        <td style="padding: 0.7rem 0.85rem; font-size: 0.875rem; font-weight: 600;">
                                            {{ $row['grade'] }}
                                        </td>
                                        <td style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['grade_point_display'] }}
                                        </td>
                                        <td style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['min_score_display'] }}
                                        </td>
                                        <td style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['max_score_display'] }}
                                        </td>
                                        <td style="padding: 0.7rem 0.85rem; font-size: 0.875rem;">
                                            {{ $row['description'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.7rem 0.85rem;">
                                            @if ($row['is_default'])
                                                <span style="display: inline-flex; justify-content: center; align-items: center;">
                                                    <x-filament::icon
                                                        icon="heroicon-m-check-circle"
                                                        style="width: 1.25rem; height: 1.25rem; color: #16A34A;"
                                                    />
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @else
                <!-- Edit Mode Toolbar: Left Read-Only Period Label, Right Simpan Data & Batalkan -->
                <x-filament::section compact>
                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;">
                        <div style="display: grid; grid-template-columns: auto 1fr; gap: 0.35rem 0.75rem; align-items: baseline;">
                            <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.72;">
                                {{ __('academic.curriculum_management.study_program_curricula.grade_scales.fields.effective_period') }}
                            </span>
                            <span style="font-size: 0.875rem; font-weight: 600;">
                                {{ $this->gradeScaleViewData['period_label'] ?? '' }}
                            </span>
                        </div>

                        <div style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                            <x-filament::button
                                type="button"
                                color="success"
                                icon="heroicon-o-check"
                                wire:click="saveGradeScales"
                            >
                                {{ __('academic.curriculum_management.curriculum_years.academic_provisions.actions.save_data') }}
                            </x-filament::button>

                            <x-filament::button
                                type="button"
                                color="warning"
                                icon="heroicon-o-x-mark"
                                wire:click="cancelEditing"
                            >
                                {{ __('academic.curriculum_management.study_program_curricula.actions.cancel') }}
                            </x-filament::button>
                        </div>
                    </div>
                </x-filament::section>

                <!-- Edit Mode Repeater Form -->
                <form wire:submit="saveGradeScales" style="display: grid; gap: 1.25rem;">
                    {{ $this->gradeScalesForm }}
                </form>
            @endif

            <!-- Blue Keterangan Box (Visible in both View and Edit Modes) -->
            <x-filament::section compact>
                <div style="display: grid; gap: 0.35rem; border-left: 3px solid #0891B2; padding-left: 0.875rem;">
                    <span style="font-size: 0.8125rem; font-weight: 700;">
                        {{ __('academic.curriculum_management.study_program_curricula.grade_scales.footer_note.heading') }}
                    </span>
                    <p style="margin: 0; font-size: 0.875rem; line-height: 1.5; opacity: 0.88;">
                        {{ __('academic.curriculum_management.study_program_curricula.grade_scales.footer_note.body') }}
                    </p>
                </div>
            </x-filament::section>

        <!-- TAB 2: BATAS SKS -->
        @elseif ($this->activeTab === 'credit_limits')
            @if (! $this->isEditing)
                @if ($this->canManage())
                    <x-filament::section compact>
                        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.5rem;">
                            @if ($this->hasExistingCreditLimits)
                                <x-filament::button
                                    type="button"
                                    color="warning"
                                    icon="heroicon-o-pencil-square"
                                    wire:click="startEditing"
                                >
                                    {{ __('academic.curriculum_management.curriculum_years.academic_provisions.actions.edit_data') }}
                                </x-filament::button>
                            @else
                                <x-filament::button
                                    type="button"
                                    color="success"
                                    icon="heroicon-o-plus"
                                    wire:click="startEditing"
                                >
                                    {{ __('academic.curriculum_management.curriculum_years.academic_provisions.actions.add_data') }}
                                </x-filament::button>
                            @endif

                            <x-filament::button
                                type="button"
                                color="warning"
                                icon="heroicon-o-document-duplicate"
                                wire:click="mountAction('copyCreditLimits')"
                            >
                                {{ __('academic.curriculum_management.study_program_curricula.actions.copy_data') }}
                            </x-filament::button>
                        </div>
                    </x-filament::section>
                @endif

                <!-- 3-Column Read-Only Credit Limits Table -->
                <x-filament::section compact>
                    @if (count($this->creditLimitRows) === 0)
                        <div style="padding: 2rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.72;">
                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.empty.no_data') }}
                        </div>
                    @else
                        <div style="overflow-x: auto;">
                            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.columns.min_ips') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.columns.max_ips') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.columns.max_credits') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->creditLimitRows as $row)
                                        <tr class="fi-ta-row" wire:key="credit-limit-{{ $row['id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                            <td style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                                {{ $row['min_ips_display'] }}
                                            </td>
                                            <td style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                                {{ $row['max_ips_display'] }}
                                            </td>
                                            <td style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-weight: 600; font-variant-numeric: tabular-nums;">
                                                {{ $row['max_credits'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-filament::section>
            @else
                <!-- Edit Mode Toolbar -->
                <x-filament::section compact>
                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.5rem;">
                        <x-filament::button
                            type="button"
                            color="success"
                            icon="heroicon-o-check"
                            wire:click="saveCreditLimits"
                        >
                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.actions.save_data') }}
                        </x-filament::button>

                        <x-filament::button
                            type="button"
                            color="warning"
                            icon="heroicon-o-x-mark"
                            wire:click="cancelEditing"
                        >
                            {{ __('academic.curriculum_management.study_program_curricula.actions.cancel') }}
                        </x-filament::button>
                    </div>
                </x-filament::section>

                <!-- Edit Mode Repeater Form -->
                <form wire:submit="saveCreditLimits" style="display: grid; gap: 1.25rem;">
                    {{ $this->creditLimitsForm }}
                </form>
            @endif

            <!-- Amber Regulatory Notice (Permendikbudristek No. 53 Tahun 2023) -->
            <x-filament::section compact>
                <div style="display: flex; align-items: flex-start; gap: 0.75rem; border-left: 3px solid #D97706; padding-left: 0.875rem;">
                    <x-filament::icon
                        icon="heroicon-o-exclamation-triangle"
                        style="width: 1.25rem; height: 1.25rem; color: #D97706; flex-shrink: 0; margin-top: 0.1rem;"
                    />
                    <p style="margin: 0; font-size: 0.875rem; line-height: 1.5; opacity: 0.9;">
                        {{ __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.regulatory_notice') }}
                    </p>
                </div>
            </x-filament::section>

            <!-- Blue Keterangan Box -->
            <x-filament::section compact>
                <div style="display: grid; gap: 0.35rem; border-left: 3px solid #0891B2; padding-left: 0.875rem;">
                    <span style="font-size: 0.8125rem; font-weight: 700;">
                        {{ __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.footer_note.heading') }}
                    </span>
                    <p style="margin: 0; font-size: 0.875rem; line-height: 1.5; opacity: 0.88;">
                        {{ __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.footer_note.body') }}
                    </p>
                </div>
            </x-filament::section>

        <!-- TAB 3: PREDIKAT KELULUSAN -->
        @elseif ($this->activeTab === 'graduation_predicates')
            @if (! $this->isEditing)
                @if ($this->canManage())
                    <x-filament::section compact>
                        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.5rem;">
                            @if ($this->hasExistingPredicates)
                                <x-filament::button
                                    type="button"
                                    color="warning"
                                    icon="heroicon-o-pencil-square"
                                    wire:click="startEditing"
                                >
                                    {{ __('academic.curriculum_management.curriculum_years.academic_provisions.actions.edit_data') }}
                                </x-filament::button>
                            @else
                                <x-filament::button
                                    type="button"
                                    color="success"
                                    icon="heroicon-o-plus"
                                    wire:click="startEditing"
                                >
                                    {{ __('academic.curriculum_management.curriculum_years.academic_provisions.actions.add_data') }}
                                </x-filament::button>
                            @endif

                            <x-filament::button
                                type="button"
                                color="warning"
                                icon="heroicon-o-document-duplicate"
                                wire:click="mountAction('copyGraduationPredicates')"
                            >
                                {{ __('academic.curriculum_management.study_program_curricula.actions.copy_data') }}
                            </x-filament::button>
                        </div>
                    </x-filament::section>
                @endif

                <!-- 6-Column Read-Only Graduation Predicates Table -->
                <x-filament::section compact>
                    @if (count($this->predicateRows) === 0)
                        <div style="padding: 2rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.72;">
                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.empty.no_data') }}
                        </div>
                    @else
                        <div style="overflow-x: auto;">
                            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="width: 4.5rem; text-align: center; padding: 0.7rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.order_number') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: left; padding: 0.7rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.code') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="text-align: left; padding: 0.7rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.predicate_name') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 9.5rem; text-align: center; padding: 0.7rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.gpa_range') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 8.5rem; text-align: center; padding: 0.7rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.study_duration') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="text-align: left; padding: 0.7rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.columns.additional_requirements') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->predicateRows as $row)
                                        <tr class="fi-ta-row" wire:key="level-predicate-{{ $row['id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.18); vertical-align: top;">
                                            <td style="text-align: center; padding: 0.7rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                                {{ $row['order_number'] }}
                                            </td>
                                            <td style="padding: 0.7rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                                {{ $row['code'] }}
                                            </td>
                                            <td style="padding: 0.7rem 0.75rem; font-size: 0.875rem;">
                                                <div style="font-weight: 600;">{{ $row['name_id'] }}</div>
                                                @if ($row['name_en'] !== '')
                                                    <div style="font-size: 0.8125rem; opacity: 0.68; font-style: italic; margin-top: 0.15rem;">
                                                        {{ $row['name_en'] }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td style="text-align: center; padding: 0.7rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                                {{ $row['gpa_range'] }}
                                            </td>
                                            <td style="text-align: center; padding: 0.7rem 0.75rem; font-size: 0.875rem;">
                                                {{ $row['study_duration_label'] }}
                                            </td>
                                            <td style="padding: 0.7rem 0.75rem; font-size: 0.875rem;">
                                                @if (count($row['additional_requirements']) === 0)
                                                    <span style="opacity: 0.6;">-</span>
                                                @else
                                                    <ul style="margin: 0; padding-left: 1.15rem; display: grid; gap: 0.2rem;">
                                                        @foreach ($row['additional_requirements'] as $req)
                                                            <li>{{ $req }}</li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-filament::section>
            @else
                <!-- Edit Mode Toolbar -->
                <x-filament::section compact>
                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.5rem;">
                        <x-filament::button
                            type="button"
                            color="success"
                            icon="heroicon-o-check"
                            wire:click="saveGraduationPredicates"
                        >
                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.actions.save_data') }}
                        </x-filament::button>

                        <x-filament::button
                            type="button"
                            color="warning"
                            icon="heroicon-o-x-mark"
                            wire:click="cancelEditing"
                        >
                            {{ __('academic.curriculum_management.study_program_curricula.actions.cancel') }}
                        </x-filament::button>
                    </div>
                </x-filament::section>

                <!-- Blue Info Banner for Ordering Rule -->
                <x-filament::section compact>
                    <div style="display: flex; align-items: center; gap: 0.75rem; border-left: 3px solid #0891B2; padding-left: 0.875rem;">
                        <x-filament::icon
                            icon="heroicon-o-information-circle"
                            style="width: 1.25rem; height: 1.25rem; color: #0891B2; flex-shrink: 0;"
                        />
                        <span style="font-size: 0.875rem;">
                            {{ __('academic.curriculum_management.study_program_curricula.graduation_predicates.edit_notice.body') }}
                        </span>
                    </div>
                </x-filament::section>

                <!-- Edit Mode Repeater Form -->
                <form wire:submit="saveGraduationPredicates" style="display: grid; gap: 1.25rem;">
                    {{ $this->graduationPredicatesForm }}
                </form>
            @endif

        <!-- TAB 4: ATURAN EVALUASI -->
        @else
            @if (! $this->isEditing)
                @if ($this->canManage())
                    <x-filament::section compact>
                        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.5rem;">
                            @if ($this->hasExistingEvaluationRules)
                                <x-filament::button
                                    type="button"
                                    color="warning"
                                    icon="heroicon-o-pencil-square"
                                    wire:click="startEditing"
                                >
                                    {{ __('academic.curriculum_management.curriculum_years.academic_provisions.actions.edit_data') }}
                                </x-filament::button>
                            @else
                                <x-filament::button
                                    type="button"
                                    color="success"
                                    icon="heroicon-o-plus"
                                    wire:click="startEditing"
                                >
                                    {{ __('academic.curriculum_management.curriculum_years.academic_provisions.actions.add_data') }}
                                </x-filament::button>
                            @endif

                            <x-filament::button
                                type="button"
                                color="warning"
                                icon="heroicon-o-document-duplicate"
                                wire:click="mountAction('copyEvaluationRules')"
                            >
                                {{ __('academic.curriculum_management.study_program_curricula.actions.copy_data') }}
                            </x-filament::button>
                        </div>
                    </x-filament::section>
                @endif

                <!-- 3-Column Read-Only Evaluation Rules Table -->
                <x-filament::section compact>
                    @if (count($this->evaluationRuleRows) === 0)
                        <div style="padding: 2rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.72;">
                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.empty.no_data') }}
                        </div>
                    @else
                        <div style="overflow-x: auto;">
                            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="text-align: left; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.columns.semester') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.columns.min_total_credits') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.evaluation_rules.columns.min_gpa') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->evaluationRuleRows as $row)
                                        <tr class="fi-ta-row" wire:key="evaluation-rule-{{ $row['id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                            <td style="padding: 0.7rem 0.85rem; font-size: 0.875rem; font-weight: 600;">
                                                {{ $row['semester_label'] }}
                                            </td>
                                            <td style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                                {{ $row['min_total_credits'] }}
                                            </td>
                                            <td style="text-align: right; padding: 0.7rem 0.85rem; font-size: 0.875rem; font-weight: 600; font-variant-numeric: tabular-nums;">
                                                {{ $row['min_gpa_formatted'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-filament::section>
            @else
                <!-- Edit Mode Toolbar -->
                <x-filament::section compact>
                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.5rem;">
                        <x-filament::button
                            type="button"
                            color="success"
                            icon="heroicon-o-check"
                            wire:click="saveEvaluationRules"
                        >
                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.actions.save_data') }}
                        </x-filament::button>

                        <x-filament::button
                            type="button"
                            color="warning"
                            icon="heroicon-o-x-mark"
                            wire:click="cancelEditing"
                        >
                            {{ __('academic.curriculum_management.study_program_curricula.actions.cancel') }}
                        </x-filament::button>
                    </div>
                </x-filament::section>

                <!-- Edit Mode Repeater Form -->
                <form wire:submit="saveEvaluationRules" style="display: grid; gap: 1.25rem;">
                    {{ $this->evaluationRulesForm }}
                </form>
            @endif
        @endif
    </div>
</x-filament-panels::page>
