<!-- Read-only Dosen Pengajar list for ViewLectureSession with substitute lecturer indicator, logic-free Blade template -->
<div style="display: grid; gap: 0.5rem;">
    @forelse ($lecturers as $lecturer)
        <div
            style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.6rem 0.875rem; border-radius: 0.5rem; border: 1px solid rgba(128, 128, 128, 0.20);"
        >
            <div style="font-size: 0.875rem; font-weight: 500;">
                {{ $lecturer['display_label'] }}
            </div>
            <div style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.8125rem;">
                @if ($lecturer['is_substitute'])
                    <x-filament::icon icon="heroicon-o-check-circle" style="width: 1.15rem; height: 1.15rem; color: #16A34A;" />
                @else
                    <x-filament::icon icon="heroicon-o-x-circle" style="width: 1.15rem; height: 1.15rem; color: #DC2626;" />
                @endif
                <span style="font-weight: 500; opacity: 0.82;">
                    {{ __('academic.class_data.lecture_sessions.fields.is_substitute') }}
                </span>
            </div>
        </div>
    @empty
        <div style="padding: 0.75rem; text-align: center; font-size: 0.875rem; opacity: 0.72;">
            {{ __('academic.class_data.lecture_sessions.empty.lecturers') }}
        </div>
    @endforelse
</div>
