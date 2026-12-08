{{-- Tarjeta de métrica del dashboard: título, contenido libre (valor + detalle) e icono a la derecha. --}}
@props([
    'title',
    'icon',
    'iconClass' => '',
    'iconBgClass' => '',
])

<div {{ $attributes->class(['h-full rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 p-5']) }}>
    <div class="flex items-start justify-between">
        <div>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ $title }}
            </p>

            {{ $slot }}
        </div>

        <div class="rounded-xl {{ $iconBgClass }} p-3">
            <x-dynamic-component :component="'heroicon-'.$icon" class="w-6 h-6 {{ $iconClass }}" />
        </div>
    </div>
</div>
