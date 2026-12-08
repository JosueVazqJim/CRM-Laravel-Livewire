<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Dashboard\Concerns\WithDashboardFilters;
use App\Models\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Tarjeta "Pipeline": total de cotizaciones exitosas cerradas en el periodo
 * y variación contra el periodo anterior de la misma duración.
 */
class PipelineCard extends Component
{
    use WithDashboardFilters;

    public bool $showModal = false;

    #[Computed]
    public function total(): float
    {
        return round((float) $this->wonVersionsInPeriod()->sum('total'), 2);
    }

    /**
     * Variación porcentual contra el periodo anterior (100 si el periodo anterior no tuvo ventas).
     */
    #[Computed]
    public function changeVsPreviousPeriod(): float
    {
        $previous = (float) $this->wonVersionsInPeriod($this->previousPeriod())->sum('total');

        if ($previous <= 0) {
            return 100;
        }

        return round((($this->total - $previous) / $previous) * 100, 2);
    }

    public function openModal(): void
    {
        $this->showModal = true;
    }

    public function modalList(): Collection
    {
        return $this->wonVersionsInPeriod()
            ->with(['quote.user', 'quote.lead', 'quote.company'])
            ->orderByDesc('closed_at')
            ->get();
    }

    public function modalTitle(): string
    {
        if (! auth()->user()->hasRole('admin')) {
            return 'Cotizaciones que generaron el pipeline del periodo';
        }

        return match (true) {
            $this->isGeneralView() => 'Cotizaciones del periodo (todos los vendedores)',
            $this->userId === auth()->id() => 'Mis cotizaciones del periodo',
            default => 'Cotizaciones del periodo de '.(User::find($this->userId)?->name ?? 'usuario'),
        };
    }

    public function render(): View
    {
        return view('livewire.dashboard.pipeline-card');
    }
}
