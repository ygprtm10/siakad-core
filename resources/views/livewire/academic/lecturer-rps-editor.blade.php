<form wire:submit="save" x-data="{ saved: false }" x-on:rps-saved="saved = true" style="display:grid;gap:14px">
    @foreach (array_keys($form) as $field)
        <label>
            {{ __('academic.curriculum_management.courses.rps.fields.'.$field) }}
            <textarea wire:model="form.{{ $field }}" x-on:input="saved = false" maxlength="20000" rows="4"
                style="display:block;width:100%;padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--paper)"></textarea>
            @error('form.'.$field) <small role="alert">{{ $message }}</small> @enderror
        </label>
    @endforeach
    @error('form') <p role="alert">{{ $message }}</p> @enderror
    <button class="pill" wire:loading.attr="disabled">{{ __('lecturer_home.save_rps') }}</button>
    <p x-show="saved" x-cloak role="status">{{ __('lecturer_home.rps_saved') }}</p>
</form>
