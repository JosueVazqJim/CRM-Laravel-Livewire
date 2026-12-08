<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Dashboard\Concerns\WithDashboardFilters;
use App\Models\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Tarjeta "Leads nuevos": leads creados esta semana y hoy.
 *
 * En la vista general del admin solo cuenta los leads que llegan automáticamente
 * (usuario `system_meta`); en las demás vistas, los propios o compartidos del usuario efectivo.
 */
class NewLeadsCard extends Component
{
    use WithDashboardFilters;

    public bool $showModal = false;

    /** week | today */
    public string $modalPeriod = 'week';

    private function newLeadsQuery(string $period): Builder
    {
        $query = $this->scopedLeads()
            ->when(
                $period === 'week',
                fn (Builder $q) => $q->whereDate('creat_at', '>=', now()->startOfWeek()),
                fn (Builder $q) => $q->whereDate('creat_at', today()),
            );

        if ($this->isGeneralView()) {
            $metaUserId = User::where('first_name', 'system_meta')->value('id');

            $metaUserId
                ? $query->where('user_id', $metaUserId)
                : $query->whereRaw('0 = 1');
        }

        return $query;
    }

    #[Computed]
    public function countThisWeek(): int
    {
        return $this->newLeadsQuery('week')->count();
    }

    #[Computed]
    public function countToday(): int
    {
        return $this->newLeadsQuery('today')->count();
    }

    public function openModal(string $period): void
    {
        $this->modalPeriod = $period === 'today' ? 'today' : 'week';
        $this->showModal = true;
    }

    public function modalList(): Collection
    {
        return $this->newLeadsQuery($this->modalPeriod)
            ->with([
                'user:id,first_name,paternal_surname,avatar',
                'company:id,name,avatar',
            ])
            ->orderByDesc('creat_at')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard.new-leads-card');
    }
}
