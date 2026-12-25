<!-- Native Filament 5 info callout listing supported letter number placeholder tokens -->
<x-filament::callout
    color="info"
    icon="heroicon-o-information-circle"
    :heading="__('academic.report_templates.active_student_letter.callout_title')"
    :description="__('academic.report_templates.active_student_letter.callout_heading')"
>
    <x-slot name="footer">
        <dl style="display: grid; gap: 0.4rem; font-size: 0.8125rem; width: 100%; margin: 0;">
            @foreach ($placeholders as $placeholder)
                <div style="display: grid; grid-template-columns: minmax(10rem, 12rem) 0.75rem minmax(0, 1fr); gap: 0.25rem; align-items: baseline;">
                    <dt style="font-family: monospace; font-weight: 600;">
                        {{ $placeholder['token'] }}
                    </dt>
                    <span style="opacity: 0.6;">:</span>
                    <dd style="margin: 0; opacity: 0.88;">
                        {{ $placeholder['description'] }}
                    </dd>
                </div>
            @endforeach
        </dl>
    </x-slot>
</x-filament::callout>
