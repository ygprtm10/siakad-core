<!-- Logic-free hierarchical University -> Faculty -> 2-column Study Program checkbox tree with live eligible graduate counts -->
<div style="display: flex; flex-direction: column; gap: 0.875rem;">
    @if (! empty($tree['faculties']))
        <div style="border: 1px solid rgba(148, 163, 184, 0.3); border-radius: 0.75rem; padding: 0.875rem 1rem; display: flex; flex-direction: column; gap: 0.875rem;">
            <!-- University select-all row -->
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding-bottom: 0.625rem; border-bottom: 1px solid rgba(148, 163, 184, 0.25);">
                <label style="display: inline-flex; align-items: center; gap: 0.625rem; font-weight: 700; font-size: 0.9375rem; cursor: pointer;">
                    <x-filament::input.checkbox
                        wire:click="toggleAllPrograms"
                        :checked="(bool) ($tree['all_checked'] ?? false)"
                        :aria-label="$tree['university_name'] ?? __('graduation_period.groups.sections.study_programs')"
                    />
                    <span>{{ $tree['university_name'] ?? '-' }}</span>
                </label>

                <x-filament::badge color="gray">
                    {{ __('graduation_period.groups.counters.selected_programs_badge', [
                        'selected' => (int) ($tree['total_selected'] ?? 0),
                        'total' => (int) ($tree['total_programs'] ?? 0),
                    ]) }}
                </x-filament::badge>
            </div>

            <!-- Faculty & 2-column Study Program grid -->
            <div style="display: flex; flex-direction: column; gap: 0.875rem; padding-left: 0.75rem;">
                @foreach ($tree['faculties'] as $faculty)
                    <div
                        wire:key="grad-group-tree-faculty-{{ $faculty['id'] }}"
                        style="display: flex; flex-direction: column; gap: 0.5rem; padding-bottom: 0.75rem; border-bottom: 1px dashed rgba(148, 163, 184, 0.25);"
                    >
                        <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600; font-size: 0.875rem; cursor: pointer;">
                            <x-filament::input.checkbox
                                wire:click="toggleFacultyPrograms({{ $faculty['id'] }})"
                                :checked="(bool) $faculty['all_checked']"
                                :aria-label="$faculty['name']"
                            />
                            <span>{{ $faculty['name'] }}</span>
                        </label>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.5rem 1.5rem; padding-left: 1.5rem;">
                            @foreach ($faculty['programs'] as $program)
                                <div wire:key="grad-group-tree-prodi-{{ $program['id'] }}" style="min-width: 0;">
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
            :description="__('graduation_period.groups.empty_study_programs')"
        />
    @endif
</div>
