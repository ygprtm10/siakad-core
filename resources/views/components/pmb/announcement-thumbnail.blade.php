@props(['thumbnailUrl' => null, 'title' => '', 'rounded' => 'rounded-t-xl'])

<!-- Uniform aspect-video announcement media header with native Filament heroicon-o-newspaper fallback -->
<div class="aspect-video w-full overflow-hidden {{ $rounded }}">
    @if ($thumbnailUrl)
        <img
            src="{{ $thumbnailUrl }}"
            alt="{{ $title }}"
            class="h-full w-full object-cover"
        >
    @else
        <div
            data-announcement-thumbnail-fallback
            class="flex h-full w-full items-center justify-center bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400"
        >
            <x-filament::icon icon="heroicon-o-newspaper" class="h-12 w-12" />
        </div>
    @endif
</div>
