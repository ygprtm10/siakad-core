<x-filament-panels::page>
    <div style="display:flex;flex-wrap:wrap;align-items:start;gap:1.25rem">
        <div style="flex:1 1 18rem;min-width:0">
            <x-filament::section compact>
                <x-slot name="heading">{{ $labels['topics'] }}</x-slot>
                @unless ($advisor)
                    <x-slot name="afterHeader">
                        <x-filament::button size="sm" wire:click="openTopic(null)" icon="heroicon-o-plus">{{ $labels['new'] }}</x-filament::button>
                    </x-slot>
                @endunless
                <div style="max-height:65vh;overflow:auto">
                    @forelse ($topics as $item)
                        <button type="button" wire:key="topic-{{ $item->id }}" wire:click="openTopic({{ $item->id }})"
                            aria-pressed="{{ $selected === $item->id ? 'true' : 'false' }}"
                            style="display:grid;text-align:start;gap:.35rem;padding:.9rem;width:100%;overflow-wrap:anywhere;border-inline-start:3px solid {{ $selected === $item->id ? 'currentColor' : 'transparent' }}">
                            <strong>{{ $item->topic }}</strong>
                            <span>{{ $advisor ? $item->resolved_student_name : $item->resolved_advisor_name }}</span>
                            <small>{{ $statuses[$item->status] }} · {{ $item->last_post_at?->format('d/m/Y H:i') }}</small>
                        </button>
                    @empty
                        <p>{{ __('academic.consultations.empty') }}</p>
                    @endforelse
                </div>
            </x-filament::section>
        </div>
        <div style="flex:2 1 25rem;min-width:0;overflow-wrap:anywhere" wire:key="thread-{{ $selected ?? 'new' }}">
            <x-filament::section compact>
                <x-slot name="heading">{{ $thread?->topic ?? ($advisor ? $labels['choose'] : $labels['new']) }}</x-slot>
                @if ($thread)
                    <div class="flex flex-wrap gap-2">
                        <x-filament::badge>{{ $thread->academicPeriod?->name }}</x-filament::badge>
                        <x-filament::badge :color="$thread->approved_plan_id ? 'success' : 'gray'">
                            {{ $thread->approved_plan_id ? __('academic.consultations.columns.is_krs_approved') : $labels['pending'] }}
                        </x-filament::badge>
                    </div>
                    @foreach ($messages as $message)
                        <article wire:key="message-{{ $message->id }}" style="padding:1rem 0;border-bottom:1px solid rgba(128,128,128,.2)">
                            <strong>{{ $labels[$message->sender_role] }}</strong>
                            <small> · {{ $message->created_at->format('d/m/Y H:i') }}</small>
                            <p style="white-space:pre-wrap">{{ $message->body }}</p>
                        </article>
                    @endforeach
                @endif
                @if ($closed || $reassigned)
                    <p class="mt-4">{{ $closed ? $labels['closed'] : $labels['reassigned'] }}</p>
                @elseif ($thread || ! $advisor)
                    <form wire:submit="sendMessage" class="mt-4 grid gap-4">
                        {{ $this->form }}
                        <div class="flex flex-wrap gap-2">
                            <x-filament::button type="submit" wire:loading.attr="disabled">{{ $labels['send'] }}</x-filament::button>
                            @if ($canComplete)
                                <x-filament::button type="button" color="gray" wire:click="completeTopic" wire:confirm="{{ $labels['confirm'] }}">{{ $labels['finish'] }}</x-filament::button>
                            @endif
                        </div>
                    </form>
                @endif
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
