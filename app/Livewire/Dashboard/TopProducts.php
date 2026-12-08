<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Dashboard\Concerns\WithDashboardFilters;
use App\Models\Quotes\QuoteItem;
use App\Models\Quotes\QuoteVersion;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Tabla "Productos más vendidos": top 5 por ingreso en cotizaciones exitosas cerradas en el periodo
 * (precio con descuento, en USD).
 */
class TopProducts extends Component
{
    use WithDashboardFilters;

    #[Computed]
    public function products(): Collection
    {
        return QuoteItem::query()
            ->whereNotNull('product_id')
            ->whereHas('quoteVersion', fn (Builder $v) => $v
                ->where('status', QuoteVersion::STATUS_EXITOSA)
                ->whereBetween('closed_at', [$this->periodStart(), $this->periodEnd()])
                ->whereHas('quote', fn (Builder $q) => $this->applyQuoteScope($q)))
            ->selectRaw('product_id,
                SUM(quantity) as units,
                COUNT(DISTINCT quote_version_id) as quotes_count,
                SUM(quantity * unit_price_converted * (1 - discount / 100)) as revenue')
            ->groupBy('product_id')
            ->orderByDesc('revenue')
            ->limit(5)
            ->with('product:id,name,sku')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard.top-products');
    }
}
