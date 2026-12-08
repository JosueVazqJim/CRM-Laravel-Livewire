@php
    $percentage = $this->changeVsPreviousPeriod;

    $textColor = match (true) {
        $percentage > 0 => 'text-emerald-600 dark:text-emerald-400',
        $percentage < 0 => 'text-red-600 dark:text-red-400',
        default => 'text-gray-500 dark:text-gray-400',
    };

    $bgColor = match (true) {
        $percentage > 0 => 'bg-emerald-100 dark:bg-emerald-500/10',
        $percentage < 0 => 'bg-red-100 dark:bg-red-500/10',
        default => 'bg-gray-100 dark:bg-gray-500/10',
    };
@endphp

<div class="h-full min-w-0">
    <x-dashboard.stat-card title="Pipeline del periodo" icon="o-banknotes" :icon-class="$textColor" :icon-bg-class="$bgColor">
        <h3 wire:click="openModal"
            class="mt-2 text-3xl font-bold text-gray-900 dark:text-white cursor-pointer hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">
            {{ $this->total }} USD
        </h3>

        <p class="mt-2 text-xs {{ $textColor }}">
            {{ $percentage }}% respecto al periodo anterior
        </p>
    </x-dashboard.stat-card>

    <x-mary-modal wire:model="showModal" :title="$this->modalTitle()">
        @if($showModal)
            @php $versions = $this->modalList() @endphp

            @if($versions->isEmpty())
                <x-dashboard.modal-empty message="No hay cotizaciones exitosas en este periodo." />
            @else
                <div class="space-y-2 max-h-[60vh] overflow-y-auto pr-1">
                    @foreach($versions as $version)
                        <x-dashboard.quote-version-row :version="$version" wire:key="pipeline-{{ $version->id }}">
                            <p class="text-sm font-bold text-emerald-600 dark:text-emerald-400">
                                ${{ number_format($version->total, 2) }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $version->closed_at?->format('d/m/Y H:i') ?? '—' }}
                            </p>
                            @if($version->quote?->user)
                                <p class="text-xs font-medium text-gray-700 dark:text-gray-300">
                                    {{ $version->quote->user->name }}
                                </p>
                            @endif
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
