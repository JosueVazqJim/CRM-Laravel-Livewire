{{--
    Fila de una versión de cotización en los modales del dashboard.
    Izquierda: avatar de la empresa, lead y folio. Derecha: el slot (estado, total, fechas...).
    Requiere eager loading de quote.company, quote.lead y quote.user.
--}}
@props([
    'version',
    'showSeller' => false,
])

<a href="{{ route('quotes.show', $version->id) }}"
    {{ $attributes->class(['flex items-center justify-between p-3 rounded-xl border border-neutral-100 dark:border-neutral-700 bg-base-100 hover:bg-base-200 transition-colors']) }}>

    {{-- Lead + folio --}}
    <div class="flex items-center gap-3 min-w-0">
        <x-mary-avatar
            :image="$version->quote?->company?->avatar_url ?? asset('images/empty-company.jpg')"
            class="!w-10 !h-10 !rounded-lg flex-shrink-0"
        />
        <div class="min-w-0">
            <p class="font-medium text-sm text-gray-900 dark:text-white truncate">
                {{ $version->quote?->lead?->name_company ?? '—' }}
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400 font-mono truncate">
                {{ $version->folio }}
                @if($showSeller && $version->quote?->user)
                    · {{ $version->quote->user->first_name }}
                @endif
            </p>
        </div>
    </div>

    <div class="text-right flex-shrink-0 ml-4">
        {{ $slot }}
    </div>
</a>
