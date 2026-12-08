<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Dashboard\Concerns\WithDashboardFilters;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Lista "Cotizaciones sin movimiento": creadas en el periodo, abiertas y sin cambios en más de STALE_QUOTE_DAYS días.
 */
class StaleQuotes extends Component
{
    use WithDashboardFilters;

    #[Computed]
    public function versions(): Collection
    {
        return $this->openCurrentVersions()
            ->where('updated_at', '<', now()->subDays(self::STALE_QUOTE_DAYS))
            ->with(['quote:id,lead_id,user_id', 'quote.lead:id,name_company', 'quote.user:id,first_name,paternal_surname,maternal_surname'])
            ->orderBy('updated_at')
            ->limit(6)
            ->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard.stale-quotes');
    }
}
