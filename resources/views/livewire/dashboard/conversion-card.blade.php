@php $stats = $this->stats; @endphp

<div class="h-full min-w-0">
    <x-dashboard.stat-card icon="o-arrow-trending-up"
                           icon-class="text-violet-600 dark:text-violet-400" icon-bg-class="bg-violet-100 dark:bg-violet-500/10">
        <x-slot:title>
            Tasa de conversión
            <span class="text-xs">({{ $this::METRICS_WINDOW_DAYS }} días)</span>
        </x-slot:title>

        <h3 wire:click="openModal('all')"
            class="mt-2 text-3xl font-bold text-gray-900 dark:text-white cursor-pointer hover:text-violet-600 dark:hover:text-violet-400 transition-colors">
            {{ $stats['rate'] !== null ? $stats['rate'].'%' : '—' }}
        </h3>

        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
            <span wire:click="openModal('exitosa')"
                  class="text-emerald-600 dark:text-emerald-400 cursor-pointer hover:underline">{{ $stats['won'] }} {{ $stats['won'] === 1 ? 'ganada' : 'ganadas' }}</span>
            ·
            <span wire:click="openModal('sin_exito')"
                  class="text-red-600 dark:text-red-400 cursor-pointer hover:underline">{{ $stats['lost'] }} {{ $stats['lost'] === 1 ? 'perdida' : 'perdidas' }}</span>
        </p>
    </x-dashboard.stat-card>

    <x-mary-modal wire:model="showModal"
        title="Cotizaciones cerradas (últimos {{ $this::METRICS_WINDOW_DAYS }} días)">

        @if($showModal)
            @php $versions = $this->modalList() @endphp

            {{-- Filtro --}}
            <div class="mb-3 flex gap-2">
                @foreach(['all' => 'Todas', 'exitosa' => 'Ganadas', 'sin_exito' => 'Perdidas'] as $filterKey => $filterLabel)
                    <x-mary-button :label="$filterLabel"
                        wire:click="$set('modalFilter', '{{ $filterKey }}')"
                        class="btn-xs {{ $modalFilter === $filterKey ? 'btn-primary' : 'btn-ghost' }}" />
                @endforeach
            </div>

            @if($versions->isEmpty())
                <x-dashboard.modal-empty message="No hay cotizaciones cerradas en este período." />
            @else
                <div class="space-y-2 max-h-[60vh] overflow-y-auto pr-1">
                    @foreach($versions as $version)
                        @php $won = $version->status === \App\Models\Quotes\QuoteVersion::STATUS_EXITOSA; @endphp
                        <x-dashboard.quote-version-row :version="$version" wire:key="conversion-{{ $version->id }}">
                            <span class="badge badge-sm {{ $won ? 'badge-success' : 'badge-error' }} text-white">
                                {{ $won ? 'Ganada' : 'Perdida' }}
                            </span>
                            <p class="text-sm font-bold {{ $won ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-gray-400 line-through' }}">
                                ${{ number_format($version->total, 2) }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $version->updated_at?->format('d/m/Y') ?? '—' }}
                                @if($version->quote?->user)
                                    · {{ $version->quote->user->first_name }}
                                @endif
                            </p>
                        </x-dashboard.quote-version-row>
                    @endforeach
                </div>
            @endif
        @endif

        <x-slot:actions>
            <x-mary-button label="Cerrar" wire:click="$set('showModal', false)" />
        </x-slot:actions>
    </x-mary-modal>
</div>
