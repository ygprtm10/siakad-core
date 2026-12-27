<!-- Logic-free hierarchical University -> Faculty -> Study Program checkbox tree (100% native Filament 5 components) -->
<div style="display: flex; flex-direction: column; gap: 0.875rem;">
    @if (! empty($tree['faculties']))
        <div style="border: 1px solid rgba(148, 163, 184, 0.3); border-radius: 0.75rem; padding: 0.875rem 1rem; display: flex; flex-direction: column; gap: 0.875rem;">
            <!-- University select-all row -->
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding-bottom: 0.625rem; border-bottom: 1px solid rgba(148, 163, 184, 0.25);">
                <label style="display: inline-flex; align-items: center; gap: 0.625rem; font-weight: 700; font-size: 0.9375rem; cursor: pointer;">
                    @if (! empty($tree['all_locked']))
                        <span
                            style="display: inline-flex; flex-shrink: 0; color: #16a34a;"
                            title="{{ __('yudisium.periods.locked_program_tooltip') }}"
                        >
                            <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.25rem; height: 1.25rem;" />
                        </span>
                    @else
                        <x-filament::input.checkbox
                            wire:click="toggleAllPrograms"
                            :checked="(bool) ($tree['all_checked'] ?? false)"
                            :aria-label="$tree['university_name'] ?? __('yudisium.periods.sections.select_study_programs')"
                        />
                    @endif
                    <span>{{ $tree['university_name'] ?? '-' }}</span>
                </label>

                <x-filament::badge color="gray">
                    {{ __('yudisium.periods.selected_programs_counter', [
                        'selected' => (int) ($tree['total_selected'] ?? 0),
                        'total' => (int) ($tree['total_programs'] ?? 0),
                    ]) }}
                </x-filament::badge>
            </div>

            <!-- Faculty & 2-column Study Program grid -->
            <div style="display: flex; flex-direction: column; gap: 0.875rem; padding-left: 0.75rem;">
                @foreach ($tree['faculties'] as $faculty)
                    <div
                        wire:key="yudisium-tree-faculty-{{ $faculty['id'] }}"
                        style="display: flex; flex-direction: column; gap: 0.5rem; padding-bottom: 0.75rem; border-bottom: 1px dashed rgba(148, 163, 184, 0.25);"
                    >
                        <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600; font-size: 0.875rem; cursor: pointer;">
                            @if ($faculty['all_locked'])
                                <span
                                    style="display: inline-flex; flex-shrink: 0; color: #16a34a;"
                                    title="{{ __('yudisium.periods.locked_program_tooltip') }}"
                                >
                                    <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.125rem; height: 1.125rem;" />
                                </span>
                            @else
                                <x-filament::input.checkbox
                                    wire:click="toggleFacultyPrograms({{ $faculty['id'] }})"
                                    :checked="(bool) $faculty['all_checked']"
                                    :aria-label="$faculty['name']"
                                />
                            @endif
                            <span>{{ $faculty['name'] }}</span>
                        </label>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.5rem 1.5rem; padding-left: 1.5rem;">
                            @foreach ($faculty['programs'] as $program)
                                <div wire:key="yudisium-tree-prodi-{{ $program['id'] }}" style="min-width: 0;">
                                    @if ($program['locked'])
                                        <div
                                            style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem;"
                                            title="{{ __('yudisium.periods.locked_program_tooltip') }}"
                                        >
                                            <span style="display: inline-flex; flex-shrink: 0; color: #16a34a;">
                                                <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.125rem; height: 1.125rem;" />
                                            </span>
                                            <span style="font-weight: 500; white-space: normal; word-break: break-word;">
                                                {{ $program['label'] }}
                                            </span>
                                        </div>
                                    @else
                                        <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer;">
                                            <x-filament::input.checkbox
                                                wire:click="toggleProgram({{ $program['id'] }})"
                                                :checked="(bool) $program['checked']"
                                                :aria-label="$program['label']"
                                            />
                                            <span style="white-space: normal; word-break: break-word;">
                                                {{ $program['label'] }}
                                            </span>
                                        </label>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
            :description="__('yudisium.periods.empty_study_programs')"
        />
    @endif
</div>
