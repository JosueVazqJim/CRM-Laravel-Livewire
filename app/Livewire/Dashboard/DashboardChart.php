<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Dashboard\Concerns\WithDashboardFilters;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Base de las gráficas del dashboard (`<x-mary-chart wire:model="chart" />`).
 *
 * Cada gráfica define su configuración de Chart.js y su serie de datos (etiqueta => valor);
 * la serie se recalcula en cada render, así refleja los filtros reactivos del padre.
 */
abstract class DashboardChart extends Component
{
    use WithDashboardFilters;

    public array $chart = [];

    /**
     * Configuración de Chart.js (tipo, colores, opciones) sin labels ni data.
     */
    abstract protected function baseConfig(): array;

    /**
     * Serie a graficar: etiqueta => valor.
     */
    abstract protected function series(): Collection;

    abstract protected function viewName(): string;

    public function render(): View
    {
        $series = $this->series();

        $chart = $this->baseConfig();
        Arr::set($chart, 'data.labels', $series->keys()->all());
        Arr::set($chart, 'data.datasets.0.data', $series->values()->all());
        $this->chart = $chart;

        return view($this->viewName());
    }
}
