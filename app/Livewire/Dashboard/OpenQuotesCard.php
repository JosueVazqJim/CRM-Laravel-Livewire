<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Dashboard\Concerns\WithDashboardFilters;
use App\Models\Quotes\QuoteVersion;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Tarjeta "Cotizaciones abiertas": cantidad y monto de las versiones vigentes en proceso o validación,
 * más el ticket promedio de las ganadas en los últimos METRICS_WINDOW_DAYS días.
 */
class OpenQuotesCard extends Component
{
    use WithDashboardFilters;

    public bool $showModal = false;

    /**
     * @return array{count: int, amount: float}
     */
    #[Computed]
    public function stats(): array
    {
        $stats = $this->openCurrentVersions()
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total), 0) as amount')
            ->first();

        return [
            'count' => (int) $stats->cnt,
            'amount' => round((float) $stats->amount, 2),
        ];
    }

    #[Computed]
    public function avgWonTicket(): float
    {
        return round((float) $this->closedVersionsInWindow()
            ->where('status', QuoteVersion::STATUS_EXITOSA)
            ->avg('total'), 2);
    }

    public function openModal(): void
    {
        $this->showModal = true;
    }

    public function modalList(): Collection
    {
        return $this->openCurrentVersions()
            ->with(['quote.user', 'quote.lead', 'quote.company'])
            ->orderBy('updated_at')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard.open-quotes-card');
    }
}
