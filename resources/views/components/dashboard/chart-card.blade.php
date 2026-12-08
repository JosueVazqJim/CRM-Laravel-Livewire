{{-- Contenedor de gráfica del dashboard. Slot opcional `actions` a la derecha del título (ej. un selector). --}}
@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->class(['h-full relative overflow-x-auto rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 p-5']) }}>
    <div @class(['relative z-10 p-4', 'space-y-4' => isset($actions)])>
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $title }}</h2>
                @if($subtitle)
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $subtitle }}</span>
                @endif
            </div>

            {{ $actions ?? '' }}
        </div>

        {{ $slot }}
    </div>
</div>
