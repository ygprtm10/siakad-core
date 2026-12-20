<!-- Full master status checklist for all 3 Sebaran tabs in ViewLectureClass, logic-free Blade template -->
<style>
    .siakad-sebaran-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.4rem 1.5rem;
    }

    @media (max-width: 640px) {
        .siakad-sebaran-grid-2 {
            grid-template-columns: minmax(0, 1fr);
        }
    }
</style>

@if ($mode === 'study_programs')
    <div style="border: 1px solid rgba(128, 128, 128, 0.24); border-radius: 0.5rem; overflow: hidden;">
        <!-- University Root Row -->
        <div style="display: flex; align-items: center; gap: 0.55rem; padding: 0.7rem 0.95rem; border-bottom: 1px solid rgba(128, 128, 128, 0.22); background: rgba(128, 128, 128, 0.05);">
            <x-filament::icon
                :icon="$data['university_all_selected'] ? 'heroicon-m-check' : 'heroicon-m-x-mark'"
                style="width: 1.05rem; height: 1.05rem; flex-shrink: 0; color: {{ $data['university_all_selected'] ? '#16A34A' : '#DC2626' }};"
            />
            <span style="font-size: 0.875rem; font-weight: 700; color: var(--primary-600, #2563EB);">
                {{ $data['university_name'] }}
            </span>
        </div>

        <!-- Indented Faculty & Study Program Blocks -->
        @forelse ($data['faculties'] as $faculty)
            <div style="padding: 0.75rem 0.95rem 0.75rem 1.85rem; {{ $loop->last ? '' : 'border-bottom: 1px solid rgba(128, 128, 128, 0.16);' }}">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <x-filament::icon
                        :icon="$faculty['all_selected'] ? 'heroicon-m-check' : 'heroicon-m-x-mark'"
                        style="width: 1rem; height: 1rem; flex-shrink: 0; color: {{ $faculty['all_selected'] ? '#16A34A' : '#DC2626' }};"
                    />
                    <span style="font-size: 0.875rem; font-weight: 700;">
                        {{ $faculty['name'] }}
                    </span>
                </div>

                <div class="siakad-sebaran-grid-2" style="padding-left: 1.5rem; margin-top: 0.45rem;">
                    @foreach ($faculty['programs'] as $program)
                        <div style="display: flex; align-items: flex-start; gap: 0.45rem; font-size: 0.84375rem; line-height: 1.35;">
                            <x-filament::icon
                                :icon="$program['selected'] ? 'heroicon-m-check' : 'heroicon-m-x-mark'"
                                style="width: 0.95rem; height: 0.95rem; margin-top: 0.15rem; flex-shrink: 0; color: {{ $program['selected'] ? '#16A34A' : '#DC2626' }};"
                            />
                            <span style="{{ $program['selected'] ? 'font-weight: 500;' : 'opacity: 0.82;' }}">
                                {{ $program['label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div style="padding: 0.85rem 0.95rem; font-size: 0.875rem; opacity: 0.72;">
                {{ __('academic.class_data.lecture_classes.empty.not_configured') }}
            </div>
        @endforelse
    </div>
@elseif ($mode === 'lecture_systems')
    <div style="border: 1px solid rgba(128, 128, 128, 0.24); border-radius: 0.5rem; overflow: hidden;">
        <!-- Select-All Header Row -->
        <div style="display: flex; align-items: center; gap: 0.55rem; padding: 0.7rem 0.95rem; background: rgba(128, 128, 128, 0.05);">
            <x-filament::icon
                :icon="$data['all_selected'] ? 'heroicon-m-check' : 'heroicon-m-x-mark'"
                style="width: 1.05rem; height: 1.05rem; flex-shrink: 0; color: {{ $data['all_selected'] ? '#16A34A' : '#DC2626' }};"
            />
            <span style="font-size: 0.875rem; font-weight: 700;">
                {{ $data['all_label'] }}
            </span>
        </div>

        <!-- Indented Single-Column Master Rows -->
        @forelse ($data['items'] as $item)
            <div style="display: flex; align-items: center; gap: 0.5rem; padding: 0.55rem 0.95rem 0.55rem 2.1rem; border-top: 1px solid rgba(128, 128, 128, 0.16); font-size: 0.84375rem;">
                <x-filament::icon
                    :icon="$item['selected'] ? 'heroicon-m-check' : 'heroicon-m-x-mark'"
                    style="width: 0.95rem; height: 0.95rem; flex-shrink: 0; color: {{ $item['selected'] ? '#16A34A' : '#DC2626' }};"
                />
                <span style="{{ $item['selected'] ? 'font-weight: 500;' : 'opacity: 0.82;' }}">
                    {{ $item['name'] }}
                </span>
            </div>
        @empty
            <div style="padding: 0.85rem 0.95rem; border-top: 1px solid rgba(128, 128, 128, 0.16); font-size: 0.875rem; opacity: 0.72;">
                {{ __('academic.class_data.lecture_classes.empty.not_configured') }}
            </div>
        @endforelse
    </div>
@else
    <div style="border: 1px solid rgba(128, 128, 128, 0.24); border-radius: 0.5rem; overflow: hidden;">
        <!-- Select-All Header Row -->
        <div style="display: flex; align-items: center; gap: 0.55rem; padding: 0.7rem 0.95rem; background: rgba(128, 128, 128, 0.05);">
            <x-filament::icon
                :icon="$data['all_selected'] ? 'heroicon-m-check' : 'heroicon-m-x-mark'"
                style="width: 1.05rem; height: 1.05rem; flex-shrink: 0; color: {{ $data['all_selected'] ? '#16A34A' : '#DC2626' }};"
            />
            <span style="font-size: 0.875rem; font-weight: 700;">
                {{ $data['all_label'] }}
            </span>
        </div>

        <!-- Indented 2-Column Master Grid -->
        @if (! empty($data['items']))
            <div class="siakad-sebaran-grid-2" style="padding: 0.7rem 0.95rem 0.7rem 2.1rem; border-top: 1px solid rgba(128, 128, 128, 0.16);">
                @foreach ($data['items'] as $item)
                    <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.84375rem; line-height: 1.35;">
                        <x-filament::icon
                            :icon="$item['selected'] ? 'heroicon-m-check' : 'heroicon-m-x-mark'"
                            style="width: 0.95rem; height: 0.95rem; flex-shrink: 0; color: {{ $item['selected'] ? '#16A34A' : '#DC2626' }};"
                        />
                        <span style="{{ $item['selected'] ? 'font-weight: 500;' : 'opacity: 0.82;' }}">
                            {{ $item['name'] }}
                        </span>
                    </div>
                @endforeach
            </div>
        @else
            <div style="padding: 0.85rem 0.95rem; border-top: 1px solid rgba(128, 128, 128, 0.16); font-size: 0.875rem; opacity: 0.72;">
                {{ __('academic.class_data.lecture_classes.empty.not_configured') }}
            </div>
        @endif
    </div>
@endif
