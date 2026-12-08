<div class="h-full min-w-0">
    <x-dashboard.chart-card title="Pipeline por vendedor" subtitle="Cotizaciones del periodo por etapa">
        @if($userId === null)
            <x-slot:actions>
                <div class="w-48">
                    <x-mary-select
                        wire:model.live="sellerId"
                        :options="$this->sellerOptions"
                        icon="o-user"
                    />
                </div>
            </x-slot:actions>
        @endif

        <x-mary-chart wire:model="chart" />
    </x-dashboard.chart-card>
</div>
