{{-- Panel con título y subtítulo para las tablas del dashboard. --}}
@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->class(['h-full rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 p-5']) }}>
    <h2 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $title }}</h2>
    @if($subtitle)
        <span class="text-sm text-gray-500 dark:text-gray-400">{{ $subtitle }}</span>
    @endif

    {{ $slot }}
</div>
