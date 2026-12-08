<?php

namespace App\Livewire\Dashboard;

use Illuminate\Support\Collection;

/**
 * Gráfica "Leads por canal": origen (`undermine_channel`) de los leads creados en el periodo.
 */
class LeadsByChannelChart extends DashboardChart
{
    protected function baseConfig(): array
    {
        return [
            'type' => 'doughnut',
            'data' => [
                'labels' => [],
                'datasets' => [[
                    'label' => 'Leads',
                    'data' => [],
                    'backgroundColor' => [
                        'rgba(54, 162, 235, 0.7)',
                        'rgba(153, 102, 255, 0.7)',
                        'rgba(75, 192, 192, 0.7)',
                        'rgba(255, 159, 64, 0.7)',
                        'rgba(255, 99, 132, 0.7)',
                        'rgba(201, 203, 207, 0.7)',
                    ],
                    'borderWidth' => 0,
                ]],
            ],
            'options' => [
                'responsive' => true,
                'plugins' => ['legend' => ['position' => 'bottom']],
            ],
        ];
    }

    protected function series(): Collection
    {
        return $this->leadsInPeriod()
            ->selectRaw('undermine_channel, COUNT(*) as total')
            ->groupBy('undermine_channel')
            ->orderByDesc('total')
            ->pluck('total', 'undermine_channel')
            ->mapWithKeys(fn (int $total, ?string $channel): array => [
                filled($channel) ? ucfirst($channel) : 'Sin canal' => $total,
            ]);
    }

    protected function viewName(): string
    {
        return 'livewire.dashboard.leads-by-channel-chart';
    }
}
