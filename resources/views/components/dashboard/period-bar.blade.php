{{--
    Selector de periodo del dashboard (enlazado a `periodPreset`, `dateFrom` y `dateTo` del componente Dash).
    Elegir un atajo llena las fechas; editar una fecha cambia el atajo a "Personalizado".
--}}
@props([
    'presets' => [],
])

@php
    $presetOptions = collect($presets)
        ->map(fn (string $label, string $key): array => ['id' => $key, 'name' => $label])
        ->values()
        ->all();
@endphp

<div class="flex flex-wrap items-end gap-3 mb-4 p-3
            bg-white dark:bg-neutral-900
            rounded-2xl border border-neutral-200 dark:border-neutral-700">

    <div class="flex items-center gap-2 self-center text-sm font-medium text-gray-600 dark:text-gray-300">
        <x-mary-icon name="o-calendar-days" class="w-5 h-5" />
        Periodo
    </div>

    <x-mary-select
        wire:model.live="periodPreset"
        :options="$presetOptions"
        class="select-sm min-w-44"
    />

    <div class="flex flex-wrap items-center gap-2">
        <x-mary-input
            type="date"
            wire:model.change="dateFrom"
            aria-label="Desde"
            class="input-sm"
        />
        <span class="text-sm text-gray-500 dark:text-gray-400">a</span>
        <x-mary-input
            type="date"
            wire:model.change="dateTo"
            aria-label="Hasta"
            class="input-sm"
        />
    </div>

    <span class="ml-auto self-center text-xs text-gray-500 dark:text-gray-400" wire:loading.delay>
        Actualizando...
    </span>
</div>
