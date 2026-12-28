<div class="forum">
    <style>
        .forum form{display:grid;gap:10px;margin:14px 0}
        .forum :is(input,textarea){border:1px solid var(--line);border-radius:10px;padding:10px;background:var(--paper);min-width:0}
        .forum button{justify-self:start;background:#007467;color:white;padding:9px 16px;border-radius:10px;cursor:pointer}
        .forum article{border-top:1px solid var(--line);padding:18px 0}
        .forum p{white-space:pre-wrap;margin:10px 0}
        .forum aside{padding:10px 14px;margin:10px 0;background:var(--bg);border-radius:12px}
    </style>
    <label>
        {{ __('lecturer_home.search_threads') }}
        <input type="search" wire:model.live.debounce.400ms="search" maxlength="160" placeholder="{{ __('lecturer_home.search_threads') }}">
    </label>
    <form wire:submit="post">
        <input wire:model="title" maxlength="160" required placeholder="{{ __('lecturer_home.topic') }}">
        <textarea wire:model="body" maxlength="4000" required placeholder="{{ __('lecturer_home.message') }}"></textarea>
        <button wire:loading.attr="disabled">{{ __('lecturer_home.start_thread') }}</button>
    </form>
    @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
    @forelse ($threads as $thread)
        <article wire:key="thread-{{ $thread->id }}">
            <h3>{{ $thread->title }}</h3>
            <small>{{ $thread->name }} · {{ $thread->created_at }}</small>
            <p>{{ $thread->body }}</p>
            @foreach ($answers->get($thread->id, []) as $reply)
                <aside wire:key="reply-{{ $reply->id }}">
                    <small>{{ $reply->name }} · {{ $reply->created_at }}</small>
                    <p>{{ $reply->body }}</p>
                </aside>
            @endforeach
            <form wire:submit="post({{ $thread->id }})">
                <textarea required maxlength="4000" wire:model="replies.{{ $thread->id }}" placeholder="{{ __('lecturer_home.message') }}"></textarea>
                <button wire:loading.attr="disabled">{{ __('lecturer_home.reply') }}</button>
            </form>
        </article>
    @empty
        <p>{{ __('lecturer_home.no_threads') }}</p>
    @endforelse
    @if ($hasMore)
        <button type="button" wire:click="loadMore" wire:loading.attr="disabled">{{ __('lecturer_home.more_threads') }}</button>
    @endif
</div>
