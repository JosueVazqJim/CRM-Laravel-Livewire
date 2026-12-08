<?php

namespace App\Livewire\Dashboard;

use App\Models\Quotes\QuoteVersion;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * Gráfica "Ingresos": total en USD de cotizaciones exitosas cerradas en el periodo.
 *
 * Agrupa por día en periodos cortos (menos de MAX_DAILY_DAYS días) y por mes en los largos.
 * La agrupación se hace en PHP para no depender de funciones de fecha propias de cada motor
 * (DATE_FORMAT en MySQL, strftime en SQLite). Los días/meses sin ventas aparecen con 0
 * para que la gráfica no tenga huecos.
 */
class RevenueChart extends DashboardChart
{
    /** Días a partir de los cuales se agrupa por mes en lugar de por día. */
    public const MAX_DAILY_DAYS = 62;

    public function groupsByDay(): bool
    {
        return $this->periodStart()->diffInDays($this->periodEnd()) < self::MAX_DAILY_DAYS;
    }

    protected function baseConfig(): array
    {
        return [
            'type' => 'line',
            'data' => [
                'labels' => [],
                'datasets' => [[
                    'label' => 'Ventas (USD)',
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
     * Etiqueta del día (d/m) o del mes (Y-m) => total.
     */
    protected function series(): Collection
    {
        $byDay = $this->groupsByDay();
        $format = $byDay ? 'd/m' : 'Y-m';

        $totals = $this->wonVersionsInPeriod()
            ->get(['closed_at', 'total'])
            ->groupBy(fn (QuoteVersion $version): string => $version->closed_at->format($format))
            ->map(fn (Collection $versions): int => (int) round($versions->sum('total')));

        $buckets = $byDay
            ? CarbonPeriod::create($this->periodStart(), '1 day', $this->periodEnd())
            : CarbonPeriod::create($this->periodStart()->startOfMonth(), '1 month', $this->periodEnd());

        return collect($buckets)->mapWithKeys(fn ($date): array => [
            $date->format($format) => $totals->get($date->format($format), 0),
        ]);
    }

    protected function viewName(): string
    {
        return 'livewire.dashboard.revenue-chart';
    }
}
