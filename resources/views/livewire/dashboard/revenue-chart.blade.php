<div class="h-full min-w-0">
    <x-dashboard.chart-card title="Ingresos"
                            :subtitle="'Total en USD de cotizaciones exitosas por '.($this->groupsByDay() ? 'día' : 'mes')">
        <x-mary-chart wire:model="chart" />
    </x-dashboard.chart-card>
</div>
