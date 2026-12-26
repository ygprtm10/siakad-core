<div class="campus">
    @include('filament.student.navigation', ['active' => 'advisor'])
    <main class="campus-width portal">
        <section class="campus-hero">
            <a href="{{ url('/student') }}">← {{ __('student_home.home') }}</a>
            <h1>{{ $this->getTitle() }}</h1>
        </section>
        <style>
            .portal .inbox{display:grid;grid-template-columns:minmax(260px,1fr) minmax(0,2fr);gap:18px;align-items:start}
            .portal .topics{max-height:55vh;overflow:auto}
            .portal .topic{display:grid;width:100%;text-align:start;gap:4px;padding:13px;border-radius:12px;cursor:pointer;overflow-wrap:anywhere}
            .portal .topic:hover,.portal .topic[aria-pressed=true]{background:color-mix(in srgb,var(--accent) 10%,transparent)}
            .portal .topic[aria-pressed=true]{box-shadow:inset 3px 0 var(--accent)}
            .portal .messages{display:grid;gap:14px;margin:20px 0}
            .portal .bubble{justify-self:start;max-width:88%;padding:14px 16px;border-radius:16px 16px 16px 3px;background:var(--bg);min-width:0}
            .portal .bubble.mine{justify-self:end;border-radius:16px 16px 3px;background:color-mix(in srgb,var(--accent) 11%,var(--paper))}
            .portal .bubble p{white-space:pre-wrap;color:var(--ink);font-size:14px}
            .portal .reply{display:grid;gap:16px;margin-top:18px}
            .portal .reply button{justify-self:end}
            @media(max-width:760px){
                .portal .inbox{grid-template-columns:minmax(0,1fr)}
                .portal .topics{max-height:180px}
                .portal .bubble{max-width:96%}
            }
        </style>
        <div class="inbox">
            <section class="campus-card">
                <div class="campus-heading">
                    <h2>{{ $labels['topics'] }}</h2>
                    <button class="action light" type="button" wire:click="openTopic(null)" wire:loading.attr="disabled">+ {{ $labels['new'] }}</button>
                </div>
                <div class="topics">
                    @forelse ($topics as $item)
                        <button type="button" class="topic" wire:key="topic-{{ $item->id }}" wire:click="openTopic({{ $item->id }})" aria-pressed="{{ $selected === $item->id ? 'true' : 'false' }}">
                            <strong>{{ $item->topic }}</strong>
                            <span>{{ $item->resolved_advisor_name }}</span>
                            <small>{{ $statuses[$item->status] }} · {{ $item->last_post_at?->translatedFormat('d M Y, H:i') }}</small>
                        </button>
                    @empty
                        <p>{{ __('academic.consultations.empty') }}</p>
                    @endforelse
                </div>
            </section>
            <section class="campus-card" wire:key="thread-{{ $selected ?? 'new' }}">
                <div class="campus-heading">
                    <h2>{{ $thread?->topic ?? $labels['new'] }}</h2>
                    @if ($thread)
                        <span class="pill">{{ $statuses[$thread->status] }}</span>
                    @endif
                </div>
                @if ($thread)
                    <strong>{{ $thread->resolved_advisor_name }}</strong>
                    <p>{{ $thread->academicPeriod?->name }} · {{ $thread->approved_plan_id ? __('academic.consultations.columns.is_krs_approved') : $labels['pending'] }}</p>
                    <div class="messages" role="log">
                        @foreach ($messages as $message)
                            <article @class(['bubble', 'mine' => $message->sender_role === 'student']) wire:key="message-{{ $message->id }}">
                                <small>{{ $labels[$message->sender_role] }} · {{ $message->created_at->translatedFormat('d M, H:i') }}</small>
                                <p>{{ $message->body }}</p>
                            </article>
                        @endforeach
                    </div>
                @endif
                @if ($closed || $reassigned)
                    <p class="notice">{{ $closed ? $labels['closed'] : $labels['reassigned'] }}</p>
                @else
                    <form class="reply" wire:submit="sendMessage">
                        {{ $this->form }}
                        <button class="action" type="submit" wire:loading.attr="disabled">{{ $labels['send'] }}</button>
                    </form>
                @endif
            </section>
        </div>
    </main>
    <x-filament-actions::modals />
</div>
