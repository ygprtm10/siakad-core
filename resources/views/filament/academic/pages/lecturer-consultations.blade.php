<style>
    .threads{display:flex;align-items:start;flex-wrap:wrap;gap:20px}
    .threads aside{flex:1 1 260px;min-width:0}
    .threads section{flex:2 1 440px;min-width:0}
    .threads .topics{max-height:55vh;overflow:auto}
    .topics button{display:grid;gap:5px;width:100%;padding:14px;text-align:left;border-radius:12px;cursor:pointer}
    .topics button:is(:hover,[aria-pressed=true]){background:var(--bg);color:var(--accent)}
    .threads .message{border-radius:15px;padding:14px;background:var(--bg);width:fit-content;max-width:93%}
    .threads .sent{margin-left:auto;background:color-mix(in srgb,var(--accent) 12%,var(--paper))}
    @media(max-width:760px){.threads .topics{max-height:30vh}.threads button{min-height:44px}}
    .threads .message p{white-space:pre-wrap}
</style>
<div class="threads">
    <aside class="campus-card service-panel">
        <h2>{{ $labels['topics'] }} ({{ $topics->count() }})</h2>
        <div class="topics">
            @forelse ($topics as $item)
                <button wire:key="topic-{{ $item->id }}" wire:click="openTopic({{ $item->id }})" aria-pressed="{{ $selected === $item->id ? 'true' : 'false' }}">
                    <strong>{{ $item->resolved_student_name }}</strong>
                    {{ $item->topic }}
                    <small>{{ $statuses[$item->status] }} · {{ $item->last_post_at?->format('d/m/Y H:i') }}</small>
                </button>
            @empty
                <p>{{ __('academic.consultations.empty') }}</p>
            @endforelse
        </div>
    </aside>
    <section class="campus-card service-panel" wire:key="thread-{{ $selected }}">
        <h2>{{ $thread?->topic ?? $labels['choose'] }}</h2>
        @if ($thread)
            <small>{{ $thread->resolved_student_name }} · {{ $thread->academicPeriod?->name }} · {{ $thread->approved_plan_id ? __('academic.consultations.columns.is_krs_approved') : $labels['pending'] }}</small>
            @foreach ($messages as $message)
                <article wire:key="message-{{ $message->id }}" class="message {{ $message->sender_role === 'lecturer' ? 'sent' : '' }}">
                    <small>{{ $labels[$message->sender_role] }} · {{ $message->created_at->format('d/m/Y H:i') }}</small>
                    <p>{{ $message->body }}</p>
                </article>
            @endforeach
            @if ($closed)
                <p>{{ $labels['closed'] }}</p>
            @else
                <form wire:submit="sendMessage" class="service-panel">
                    <label>{{ __('academic.portal_details.message') }}
                        <textarea wire:model="data.body" rows="4" maxlength="4000" required
                            style="width:100%;padding:12px;border:1px solid var(--line);border-radius:10px;background:var(--paper);color:var(--ink)"></textarea>
                    </label>
                    @error('data.body') <p role="alert">{{ $message }}</p> @enderror
                    <div class="service-tools">
                        <button class="service-button primary" type="submit" wire:loading.attr="disabled">{{ $labels['send'] }}</button>
                        @if ($canComplete)
                            <button class="service-button" type="button" wire:click="completeTopic" wire:confirm="{{ $labels['confirm'] }}">{{ $labels['finish'] }}</button>
                        @endif
                    </div>
                </form>
            @endif
        @endif
    </section>
</div>
