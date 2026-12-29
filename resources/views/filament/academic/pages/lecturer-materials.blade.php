<details class="campus-card">
    <summary style="cursor:pointer">{{ __('lecturer_home.manage_materials') }}</summary>
    @livewire(\App\Livewire\Academic\LecturerMaterialsEditor::class, ['lectureId' => $lecture->id], key('materials-editor-'.$lecture->id))
</details>
<div x-data="{ term: '' }">
    <input type="search" x-model="term" style="width:100%;padding:12px;margin:14px 0;border:1px solid var(--line);border-radius:10px" placeholder="{{ __('lecturer_home.search_material') }}">
    @forelse ($this->materials as $session)
        <article class="campus-row" x-show="$el.textContent.toLowerCase().includes(term.toLowerCase())">
            <time>{{ $session->session_date?->format('d/m/Y') }}</time>
            <div>
                <small>{{ __('lecturer_home.meetings') }} #{{ $session->session_number }}</small>
                <strong>{{ strip_tags((string) ($session->actual_topic ?: $session->planned_topic)) }}</strong>
                <div class="course-actions">
                    @if (filter_var($session->material_url, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($session->material_url, PHP_URL_SCHEME)), ['http','https'], true))
                        <a href="{{ $session->material_url }}" target="_blank" rel="noopener noreferrer">{{ __('lecturer_home.open_material') }} ↗</a>
                    @endif
                    @foreach ($session->material_attachment_items as $file)
                        <a href="{{ $file['url'] }}" target="_blank" rel="noopener">{{ $file['name'] }} ↗</a>
                    @endforeach
                </div>
            </div>
        </article>
    @empty
        <p>{{ __('lecturer_home.no_material') }}</p>
    @endforelse
</div>
