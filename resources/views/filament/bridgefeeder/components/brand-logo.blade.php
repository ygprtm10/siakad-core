<!-- Native Filament BridgeFeeder topbar brand logo with solid primary accent -->
<div style="display: flex; align-items: center; gap: 0.625rem; line-height: 1.2;">
    <span style="display: inline-flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; border-radius: 0.5rem; background: rgb(37, 99, 235); color: #ffffff; flex-shrink: 0;">
        <x-filament::icon icon="heroicon-o-cloud-arrow-up" :size="\Filament\Support\Enums\IconSize::Medium" />
    </span>
    <div style="display: flex; flex-direction: column; min-width: 0;">
        <span style="font-size: 0.9rem; font-weight: 700; letter-spacing: -0.01em; white-space: nowrap;">
            {{ __('bridgefeeder.panel.brand_title') }}
        </span>
        <span style="font-size: 0.7rem; font-weight: 500; opacity: 0.72; white-space: nowrap;">
            {{ __('bridgefeeder.panel.brand_subtitle') }}
        </span>
    </div>
</div>
