<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Dashboard\Concerns\WithDashboardFilters;
use App\Models\Quotes\QuoteVersion;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Tarjeta "Tasa de conversión": ganadas / (ganadas + perdidas) en los últimos METRICS_WINDOW_DAYS días.
 */
class ConversionCard extends Component
{
    use WithDashboardFilters;

    public bool $showModal = false;

    /** Filtro del modal: all | exitosa | sin_exito */
    public string $modalFilter = 'all';

    /**
     * @return array{won: int, lost: int, rate: float|null}
     */
    #[Computed]
    public function stats(): array
    {
        $counts = $this->closedVersionsInWindow()
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $won = (int) ($counts[QuoteVersion::STATUS_EXITOSA] ?? 0);
        $lost = (int) ($counts[QuoteVersion::STATUS_SIN_EXITO] ?? 0);

        return [
            'won' => $won,
            'lost' => $lost,
            'rate' => ($won + $lost) > 0 ? round($won / ($won + $lost) * 100, 1) : null,
        ];
    }

    public function openModal(string $filter = 'all'): void
    {
        $this->modalFilter = in_array($filter, [QuoteVersion::STATUS_EXITOSA, QuoteVersion::STATUS_SIN_EXITO], true)
            ? $filter
            : 'all';
        $this->showModal = true;
    }

    public function modalList(): Collection
    {
        return $this->closedVersionsInWindow()
            ->when($this->modalFilter !== 'all', fn (Builder $q) => $q->where('status', $this->modalFilter))
            ->with(['quote.user', 'quote.lead', 'quote.company'])
            ->orderByDesc('updated_at')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard.conversion-card');
    }
}
