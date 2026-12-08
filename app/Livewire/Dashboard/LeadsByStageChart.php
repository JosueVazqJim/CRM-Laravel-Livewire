<?php

namespace App\Livewire\Dashboard;

use Illuminate\Support\Collection;

/**
 * Gráfica "Leads por etapa": conteo de leads en cada etapa del embudo.
 */
class LeadsByStageChart extends DashboardChart
{
    protected function baseConfig(): array
    {
        return [
            'type' => 'bar',
            'data' => [
                'labels' => [],
                'datasets' => [[
                    'label' => 'Número de Leads',
                    'data' => [],
                    'backgroundColor' => ['rgba(54, 162, 235, 0.2)'],
                    'borderColor' => ['rgb(54, 162, 235)'],
                    'borderWidth' => '1',
                ]],
            ],
            'options' => ['responsive' => true],
        ];
    }

    protected function series(): Collection
    {
        return $this->scopedLeads()
            ->get(['id', 'funnel_stage'])
            ->groupBy('funnel_stage')
            ->map(fn (Collection $leads): int => $leads->count());
    }

    protected function viewName(): string
    {
        return 'livewire.dashboard.leads-by-stage-chart';
    }
}
