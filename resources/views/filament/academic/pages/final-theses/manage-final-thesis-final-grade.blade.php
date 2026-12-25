<x-filament-panels::page>
    @include('filament.academic.components.final-thesis-summary-strip', ['summary' => $summary])
    <x-filament::section compact>
        <x-slot name="heading">{{ $labels['result'] }}</x-slot>
        <x-slot name="afterHeader">
            <x-filament::link :href="$stageUrl">{{ $labels['review'] }}</x-filament::link>
        </x-slot>
        <table class="w-full text-sm">
            <thead><tr>
                <th class="text-start">{{ $labels['stage'] }}</th>
                <th class="text-end">{{ $labels['weight'] }}</th>
                <th class="text-end">{{ $labels['score'] }}</th>
            </tr></thead>
            <tbody>
                @foreach ($grade['stages'] as $i => $stage)
                    <tr>
                        <td class="py-2">{{ $stage['name'] }}</td>
                        <td class="text-end">{{ $stage['weight_pct'] }}%</td>
                        <td class="text-end">{{ $grade['scores'][$i] ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($grade['error'])
            <x-filament::callout color="warning" :description="$grade['error']" />
        @else
            <p class="mt-4 text-end text-xl font-bold">{{ $grade['score'] }} ({{ $grade['letter'] }})</p>
        @endif
    </x-filament::section>
    <x-filament::section compact>
        <x-slot name="heading">{{ $labels['current'] }}</x-slot>
        <p class="text-xl font-bold">{{ $grade['current_score'] ?? '—' }} · {{ $grade['current_letter'] ?? '—' }}</p>
        @error('grade')
            <x-filament::callout color="danger" :description="$message" />
        @enderror
        @if ($grade['matches'])
            <p>{{ $labels['matches'] }}</p>
        @elseif ($this->record->status !== 'active')
            <p>{{ $labels['locked'] }}</p>
        @elseif ($this->canManage() && ! $grade['error'])
            <x-filament::button class="mt-4" wire:click="save" wire:confirm="{{ $labels['confirm'] }}" wire:loading.attr="disabled">
                {{ $labels['save'] }}
            </x-filament::button>
        @endif
    </x-filament::section>
</x-filament-panels::page>
