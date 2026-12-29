<form wire:submit="save" x-data="{ saved: false }" x-on:materials-updated="saved = true" style="display:grid;gap:12px">
    <label>{{ __('lecturer_home.meetings') }}
        <select wire:model="sessionId" required>
            <option value="">—</option>
            @foreach ($sessions as $session)
                <option value="{{ $session->id }}">#{{ $session->session_number }} · {{ $session->session_date?->format('d/m/Y') }}</option>
            @endforeach
        </select>
        @error('sessionId') <small role="alert">{{ $message }}</small> @enderror
    </label>
    <label>{{ __('lecturer_home.material_file') }}
        <input type="file" wire:model="file" accept=".pdf,.ppt,.pptx,.doc,.docx">
        @error('file') <small role="alert">{{ $message }}</small> @enderror
    </label>
    <label>{{ __('lecturer_home.material_link') }}
        <input type="url" wire:model="url" placeholder="https://">
        @error('url') <small role="alert">{{ $message }}</small> @enderror
    </label>
    <button class="pill" wire:loading.attr="disabled">{{ __('lecturer_home.save') }}</button>
    <span wire:loading>{{ __('lecturer_home.material_uploading') }}</span>
    <span x-show="saved" x-cloak role="status">{{ __('lecturer_home.material_saved') }}</span>
</form>
