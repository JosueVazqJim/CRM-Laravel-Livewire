<?php

namespace App\Livewire\Dashboard;

use App\Models\Quotes\QuoteVersion;
use Illuminate\Support\Collection;

/**
 * Gráfica "Ingresos mensuales": total en USD de cotizaciones exitosas por mes (últimos 6 meses).
 */
class SalesPerMonthChart extends DashboardChart
{
    protected function baseConfig(): array
    {
        return [
            'type' => 'line',
            'data' => [
                'labels' => [],
                'datasets' => [[
                    'label' => 'Ventas por mes',
                    'data' => [],
                    'backgroundColor' => ['rgba(75, 192, 192, 0.2)'],
                    'borderColor' => ['rgb(75, 192, 192)'],
                    'borderWidth' => '1',
                ]],
            ],
            'options' => ['responsive' => true],
        ];
    }

    /**
     * Mes (Y-m) => total, incluido el mes actual.
     *
     * La agrupación se hace en PHP para no depender de funciones de fecha propias
     * de cada motor (DATE_FORMAT en MySQL, strftime en SQLite). Los meses sin
     * ventas aparecen con 0 para que la gráfica no tenga huecos.
     */
    protected function series(): Collection
    {
        $from = now()->subMonths(5)->startOfMonth();

        $totalsByMonth = $this->scopedVersions()
            ->where('status', QuoteVersion::STATUS_EXITOSA)
            ->where('closed_at', '>=', $from)
            ->get(['closed_at', 'total'])
            ->groupBy(fn (QuoteVersion $version): string => $version->closed_at->format('Y-m'))
            ->map(fn (Collection $versions): int => (int) round($versions->sum('total')));

        return collect(range(0, 5))->mapWithKeys(function (int $offset) use ($from, $totalsByMonth): array {
            $month = $from->copy()->addMonths($offset)->format('Y-m');

            return [$month => $totalsByMonth->get($month, 0)];
        });
    }

    protected function viewName(): string
    {
        return 'livewire.dashboard.sales-per-month-chart';
    }
}
