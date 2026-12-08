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
 * Tarjeta "Pipeline del mes": total de cotizaciones exitosas cerradas este mes
 * y variación contra el mes anterior.
 */
class PipelineCard extends Component
{
    use WithDashboardFilters;

    public bool $showModal = false;

    private function wonVersionsThisMonth(): Builder
    {
        return $this->scopedVersions()
            ->where('status', QuoteVersion::STATUS_EXITOSA)
            ->where('closed_at', '>=', now()->startOfMonth());
    }

    #[Computed]
    public function totalThisMonth(): float
    {
        return round((float) $this->wonVersionsThisMonth()->sum('total'), 2);
    }

    /**
     * Variación porcentual contra el mes anterior (100 si el mes anterior no tuvo ventas).
     */
    #[Computed]
    public function changeVsLastMonth(): float
    {
        $lastMonth = (float) $this->scopedVersions()
            ->where('status', QuoteVersion::STATUS_EXITOSA)
            ->whereBetween('closed_at', [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()])
            ->sum('total');

        if ($lastMonth <= 0) {
            return 100;
        }

        return round((($this->totalThisMonth - $lastMonth) / $lastMonth) * 100, 2);
    }

    public function openModal(): void
    {
        $this->showModal = true;
    }

    public function modalList(): Collection
    {
        return $this->wonVersionsThisMonth()
            ->with(['quote.user', 'quote.lead', 'quote.company'])
            ->orderByDesc('closed_at')
            ->get();
    }

    public function modalTitle(): string
    {
        if (! auth()->user()->hasRole('admin')) {
            return 'Cotizaciones que generaron el pipeline del mes';
        }

        return match (true) {
            $this->isGeneralView() => 'Cotizaciones del mes (todos los vendedores)',
            $this->userId === auth()->id() => 'Mis cotizaciones del mes',
            default => 'Cotizaciones del mes de '.(User::find($this->userId)?->name ?? 'usuario'),
        };
    }

    public function render(): View
    {
        return view('livewire.dashboard.pipeline-card');
    }
}
