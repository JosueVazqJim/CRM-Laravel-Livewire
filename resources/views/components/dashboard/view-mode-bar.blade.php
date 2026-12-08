{{-- Barra de modos de vista del admin (enlazada a `setViewMode()` y `viewAsUserId` del componente Dash). --}}
@props([
    'mode' => 'general',
    'userOptions' => [],
])

<div class="flex overflow-x-auto items-center gap-3 mb-4 p-3
            bg-white dark:bg-neutral-900
            rounded-2xl border border-neutral-200 dark:border-neutral-700">

    <x-mary-button
        label="Mi info"
        icon="o-user"
        wire:click="setViewMode('mine')"
        class="{{ $mode === 'mine' ? 'btn-primary' : 'btn-ghost' }} btn-sm"
    />

    <x-mary-button
        label="Vista general"
        icon="o-building-office"
        wire:click="setViewMode('general')"
        class="{{ $mode === 'general' ? 'btn-primary' : 'btn-ghost' }} btn-sm"
    />

    <div class="w-px h-6 bg-neutral-200 dark:bg-neutral-700"></div>

    <div class="flex items-center gap-2">
        <x-mary-button
            label="Ver por usuario"
            icon="o-users"
            wire:click="setViewMode('user')"
            class="{{ $mode === 'user' ? 'btn-primary' : 'btn-ghost' }} btn-sm"
        />
        @if($mode === 'user')
            <x-mary-select
                wire:model.live="viewAsUserId"
                :options="$userOptions"
                icon="o-user-circle"
                class="min-w-44"
            />
        @endif
    </div>
</div>
