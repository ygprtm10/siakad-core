<!-- Selected student list rendered inside Setujui / Batalkan Setujui confirmation modals; logic-free Blade -->
@if (! empty($students))
    <div style="text-align: left; max-height: 14rem; overflow-y: auto; padding: 0.75rem 1rem; border-radius: 0.5rem; border: 1px solid rgba(128, 128, 128, 0.25);">
        <ul style="margin: 0; padding-left: 1.125rem; display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.875rem; font-weight: 500;">
            @foreach ($students as $studentLabel)
                <li>{{ $studentLabel }}</li>
            @endforeach
        </ul>
    </div>
@endif
