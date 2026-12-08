<?php

namespace App\Livewire;

use App\Models\Companies\Company;
use App\Models\Users\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Dashboard: solo administra los filtros (empresa y modo de vista).
 *
 * Cada métrica, gráfica y tabla es un componente en `App\Livewire\Dashboard\` que recibe
 * `companyId` y `userId` como props reactivas (ver `Dashboard\Concerns\WithDashboardFilters`).
 */
#[Title('Dashboard')]
class Dash extends Component
{
    public ?int $selectedCompanyId = null;

    public array $companiesOptions = [];

    /** Solo admin: general | mine | user */
    public string $adminViewMode = 'general';

    public ?int $viewAsUserId = null;

    public array $viewAsUserOptions = [];

    public function mount(): void
    {
        $user = auth()->user();

        $companies = $user->hasRole('admin')
            ? Company::where('active', true)->get()
            : $user->companies()->where('active', true)->get();

        $this->companiesOptions = $companies
            ->map(fn (Company $c): array => ['id' => $c->id, 'name' => $c->name])
            ->toArray();

        $this->selectedCompanyId = $companies->first()?->id;

        $this->loadViewAsUserOptions();
    }

    public function updatedSelectedCompanyId(): void
    {
        $this->adminViewMode = 'general';
        $this->viewAsUserId = null;

        $this->loadViewAsUserOptions();
    }

    public function updatedViewAsUserId(): void
    {
        $this->adminViewMode = 'user';
    }

    public function setViewMode(string $mode): void
    {
        if (! in_array($mode, ['general', 'mine', 'user'], true)) {
            return;
        }

        $this->adminViewMode = $mode;

        if ($mode === 'user' && ! $this->viewAsUserId) {
            $this->viewAsUserId = $this->viewAsUserOptions[0]['id'] ?? auth()->id();
        }
    }

    /**
     * Usuario cuyos datos se muestran; null = vista general del admin (todos los vendedores).
     */
    #[Computed]
    public function effectiveUserId(): ?int
    {
        if (! auth()->user()->hasRole('admin')) {
            return auth()->id();
        }

        return match ($this->adminViewMode) {
            'mine' => auth()->id(),
            'user' => $this->viewAsUserId,
            default => null,
        };
    }

    #[Computed]
    public function selectedCompany(): ?Company
    {
        return $this->selectedCompanyId
            ? Company::find($this->selectedCompanyId)
            : null;
    }

    private function loadViewAsUserOptions(): void
    {
        if (! auth()->user()->hasRole('admin') || ! $this->selectedCompanyId) {
            return;
        }

        $this->viewAsUserOptions = User::where('active', true)
            ->whereHas('companies', fn ($q) => $q->where('companies.id', $this->selectedCompanyId))
            ->get()
            ->map(fn (User $u): array => ['id' => $u->id, 'name' => $u->name])
            ->toArray();
    }

    public function render(): View
    {
        return view('livewire.dash');
    }
}
