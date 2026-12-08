<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Dashboard\Concerns\WithDashboardFilters;
use App\Models\Quotes\QuoteVersion;
use App\Models\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Tabla "Ranking de vendedores": cotizaciones cerradas en los últimos METRICS_WINDOW_DAYS días.
 * Solo para el admin en la vista general.
 */
class SellerRanking extends Component
{
    use WithDashboardFilters;

    #[Computed]
    public function sellers(): Collection
    {
        if (! auth()->user()->hasRole('admin') || ! $this->isGeneralView()) {
            return collect();
        }

        $rows = QuoteVersion::query()
            ->join('quotes', 'quotes.id', '=', 'quote_versions.quote_id')
            ->when($this->companyId, fn (Builder $q) => $q->where('quotes.company_id', $this->companyId))
            ->whereIn('quote_versions.status', [QuoteVersion::STATUS_EXITOSA, QuoteVersion::STATUS_SIN_EXITO])
            ->where('quote_versions.updated_at', '>=', now()->subDays(self::METRICS_WINDOW_DAYS))
            ->selectRaw("quotes.user_id,
                SUM(CASE WHEN quote_versions.status = 'exitosa' THEN 1 ELSE 0 END) as won,
                SUM(CASE WHEN quote_versions.status = 'sin_exito' THEN 1 ELSE 0 END) as lost,
                SUM(CASE WHEN quote_versions.status = 'exitosa' THEN quote_versions.total ELSE 0 END) as amount")
            ->groupBy('quotes.user_id')
            ->orderByDesc('amount')
            ->limit(8)
            ->get();

        $users = User::query()
            ->whereIn('id', $rows->pluck('user_id'))
            ->get(['id', 'first_name', 'paternal_surname', 'maternal_surname', 'avatar'])
            ->keyBy('id');

        return $rows->map(fn ($row): array => [
            'user' => $users->get($row->user_id),
            'won' => (int) $row->won,
            'lost' => (int) $row->lost,
            'amount' => round((float) $row->amount, 2),
            'rate' => ($row->won + $row->lost) > 0 ? round($row->won / ($row->won + $row->lost) * 100) : 0,
        ]);
    }

    public function render(): View
    {
        return view('livewire.dashboard.seller-ranking');
    }
}
