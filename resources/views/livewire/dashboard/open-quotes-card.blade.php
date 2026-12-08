@php $stats = $this->stats; @endphp

<div class="h-full min-w-0">
    <x-dashboard.stat-card title="Cotizaciones abiertas" icon="o-document-text"
                           icon-class="text-amber-600 dark:text-amber-400" icon-bg-class="bg-amber-100 dark:bg-amber-500/10">
        <h3 wire:click="openModal"
            class="mt-2 text-3xl font-bold text-gray-900 dark:text-white cursor-pointer hover:text-amber-600 dark:hover:text-amber-400 transition-colors">
            {{ $stats['count'] }}
            <span class="text-base font-medium text-gray-500 dark:text-gray-400">
                · ${{ number_format($stats['amount'], 0) }} USD
            </span>
        </h3>

        <p class="mt-2 text-xs text-amber-600 dark:text-amber-400">
            Ticket promedio ganado: ${{ number_format($this->avgWonTicket, 2) }} USD
        </p>
    </x-dashboard.stat-card>

    <x-mary-modal wire:model="showModal" title="Cotizaciones abiertas">
        @if($showModal)
            @php $versions = $this->modalList() @endphp

            @if($versions->isEmpty())
                <x-dashboard.modal-empty message="No hay cotizaciones abiertas." />
            @else
                <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">
                    Creadas en el periodo, en proceso o en validación, ordenadas de la más antigua a la más reciente sin cambios.
                </p>

                <div class="space-y-2 max-h-[60vh] overflow-y-auto pr-1">
                    @foreach($versions as $version)
                        @php
                            $idleDays = (int) $version->updated_at->diffInDays(now());
                            $isStale = $idleDays > $this::STALE_QUOTE_DAYS;
                        @endphp
                        <x-dashboard.quote-version-row :version="$version" show-seller wire:key="open-quote-{{ $version->id }}">
                            <span class="badge badge-sm badge-outline">
                                {{ $version->status === \App\Models\Quotes\QuoteVersion::STATUS_EN_VALIDACION ? 'En validación' : 'En proceso' }}
                            </span>
                            <p class="text-sm font-bold text-gray-900 dark:text-white">
                                ${{ number_format($version->total, 2) }}
                            </p>
                            <p class="text-xs {{ $isStale ? 'text-amber-600 dark:text-amber-400 font-medium' : 'text-gray-500 dark:text-gray-400' }}">
                                {{ $idleDays === 0 ? 'Actualizada hoy' : "Sin cambios hace {$idleDays} ".($idleDays === 1 ? 'día' : 'días') }}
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
