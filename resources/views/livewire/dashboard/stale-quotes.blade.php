<div class="h-full min-w-0">
    <x-dashboard.panel title="Cotizaciones sin movimiento"
                       subtitle="Creadas en el periodo, abiertas y sin cambios en más de {{ $this::STALE_QUOTE_DAYS }} días">
        @if($this->versions->isEmpty())
            <p class="py-8 text-center text-sm text-gray-400 dark:text-gray-500">Todo al día 🎉</p>
        @else
            <div class="mt-4 space-y-2">
                @foreach($this->versions as $version)
                    <a href="{{ route('quotes.show', $version->id) }}"
                       wire:navigate
                       wire:key="stale-{{ $version->id }}"
                       class="flex items-center justify-between gap-3 rounded-xl border border-neutral-100 dark:border-neutral-700 bg-base-100 p-3 transition-colors hover:bg-base-200">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-gray-900 dark:text-white">
                                {{ $version->quote?->lead?->name_company ?? '—' }}
                            </p>
                            <p class="truncate font-mono text-xs text-gray-500 dark:text-gray-400">
                                {{ $version->folio }}
                                @if($version->quote?->user)
                                    · {{ $version->quote->user->first_name }}
                                @endif
                            </p>
                        </div>
                        <div class="flex-shrink-0 text-right">
                            <p class="text-sm font-semibold">${{ number_format($version->total, 2) }}</p>
                            <span class="badge badge-sm badge-warning">
                                {{ (int) $version->updated_at->diffInDays(now()) }} días
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </x-dashboard.panel>
</div>
