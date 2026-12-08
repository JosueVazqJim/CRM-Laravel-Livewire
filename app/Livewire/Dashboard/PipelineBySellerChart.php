<?php

namespace App\Livewire\Dashboard;

use App\Models\Quotes\QuoteVersion;
use App\Models\Users\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

/**
 * Gráfica "Pipeline por vendedor": versiones de cotización creadas en el periodo, por estado.
 *
 * Con usuario efectivo muestra las de ese usuario; en la vista general del admin
 * se elige el vendedor con un selector propio (`sellerId`).
 */
class PipelineBySellerChart extends DashboardChart
{
    public ?int $sellerId = null;

    /**
     * Vendedores activos de la empresa seleccionada (todos los activos si no hay empresa).
     *
     * @return array<int, array{id: int, name: string}>
     */
    #[Computed]
    public function sellerOptions(): array
    {
        return User::query()
            ->where('active', true)
            ->when($this->companyId, fn ($q) => $q->whereHas('companies', fn ($c) => $c->where('companies.id', $this->companyId)))
            ->get()
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name])
            ->all();
    }

    protected function baseConfig(): array
    {
        return [
            'type' => 'bar',
            'data' => [
                'labels' => [],
                'datasets' => [[
                    'label' => 'Leads',
                    'data' => [],
                    'backgroundColor' => ['rgba(153, 102, 255, 0.2)'],
                    'borderColor' => ['rgb(153, 102, 255)'],
                    'borderWidth' => '1',
                ]],
            ],
            'options' => ['responsive' => true, 'indexAxis' => 'y'],
        ];
    }

    protected function series(): Collection
    {
        $sellerId = $this->userId ?? $this->resolveSellerId();

        return QuoteVersion::query()
            ->whereBetween('created_at', [$this->periodStart(), $this->periodEnd()])
            ->whereHas('quote', function ($q) use ($sellerId): void {
                if ($this->companyId) {
                    $q->where('company_id', $this->companyId);
                }
                if ($sellerId) {
                    $q->where('user_id', $sellerId);
                }
            })
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) as total')
            ->pluck('total', 'status');
    }

    /**
     * En vista general: conserva el vendedor elegido si sigue en las opciones; si no, toma el primero.
     */
    private function resolveSellerId(): ?int
    {
        $ids = array_column($this->sellerOptions, 'id');

        if (! in_array($this->sellerId, $ids, true)) {
            $this->sellerId = $ids[0] ?? auth()->id();
        }

        return $this->sellerId;
    }

    protected function viewName(): string
    {
        return 'livewire.dashboard.pipeline-by-seller-chart';
    }
}
