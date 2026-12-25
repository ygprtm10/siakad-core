<x-filament-panels::page>
    @include('filament.academic.components.lecture-class-summary-strip', ['summary' => $summary, 'showParticipantsRatio' => false])
    <x-filament::section compact>
        <x-slot name="heading">{{ $labels['comments'] }}</x-slot>
        @if ($comments === null)
            <p>{{ $labels['unmatched'] }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-white/10">
                @forelse ($comments as $comment)
                    <li style="padding:.875rem 0;white-space:pre-wrap;overflow-wrap:anywhere">{{ $comment }}</li>
                @empty
                    <li>{{ $labels['empty'] }}</li>
                @endforelse
            </ul>
        @endif
    </x-filament::section>
</x-filament-panels::page>
