<!-- Topbar action linking authenticated users back to the centralized Gate module launcher -->
<x-filament::button
    tag="a"
    :href="url('/gate')"
    color="gray"
    outlined
    size="sm"
    icon="heroicon-o-squares-2x2"
>
    {{ __('gate.launcher.switch_module') }}
</x-filament::button>
