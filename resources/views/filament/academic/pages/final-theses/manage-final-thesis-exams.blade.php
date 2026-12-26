<x-filament-panels::page>
    @include('filament.academic.components.final-thesis-summary-strip', ['summary' => $summary])
    <form wire:submit="save" class="grid gap-6">
        @if ($errors->has('data.exam_requirements'))
            <x-filament::callout color="danger" :description="$errors->first('data.exam_requirements')" />
        @endif
        {{ $this->form }}
        @if ($this->canManage())
            <div>
                <x-filament::button type="submit" wire:loading.attr="disabled">
                    {{ __('academic.final_theses.exams.save') }}
                </x-filament::button>
            </div>
        @endif
    </form>
</x-filament-panels::page>
