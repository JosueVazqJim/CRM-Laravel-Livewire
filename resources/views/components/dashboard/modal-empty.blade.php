{{-- Estado vacío de los modales del dashboard. --}}
@props(['message'])

<div class="flex flex-col items-center gap-3 py-10 text-gray-400 dark:text-gray-500">
    <x-mary-icon name="o-inbox" class="w-12 h-12" />
    <p class="text-sm">{{ $message }}</p>
</div>
