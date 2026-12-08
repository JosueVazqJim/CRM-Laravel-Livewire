<?php

namespace App\Livewire;

use App\Models\Companies\Company;
use App\Models\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Dashboard: solo administra los filtros (empresa, modo de vista y periodo).
 *
 * Cada métrica, gráfica y tabla es un componente en `App\Livewire\Dashboard\` que recibe
 * `companyId`, `userId`, `from` y `to` como props reactivas (ver `Dashboard\Concerns\WithDashboardFilters`).
 * El tablero kanban de actividades pendientes no depende de estos filtros.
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

    /** Atajos de periodo del selector de fechas. */
    public const PERIOD_PRESETS = [
        'today' => 'Hoy',
        'this_week' => 'Esta semana',
        'this_month' => 'Este mes',
        'last_month' => 'Mes anterior',
        'last_30_days' => 'Últimos 30 días',
        'last_90_days' => 'Últimos 90 días',
        'this_year' => 'Este año',
        'custom' => 'Personalizado',
    ];

    public string $periodPreset = 'this_month';

    /** Inicio del periodo (Y-m-d). */
    public string $dateFrom = '';

    /** Fin del periodo (Y-m-d), incluido. */
    public string $dateTo = '';

    public function mount(): void
    {
        $this->applyPeriodPreset('this_month');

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

    // ─── Periodo ────────────────────────────────────────────────────────────

    public function updatedPeriodPreset(): void
    {
        if ($this->periodPreset === 'custom') {
            return;
        }

        $this->applyPeriodPreset($this->periodPreset);
    }

    public function updatedDateFrom(): void
    {
        $this->normalizePeriod();
    }

    public function updatedDateTo(): void
    {
        $this->normalizePeriod();
    }

    private function applyPeriodPreset(string $preset): void
    {
        if (! array_key_exists($preset, self::PERIOD_PRESETS) || $preset === 'custom') {
            $preset = 'this_month';
        }

        $today = today();

        [$from, $to] = match ($preset) {
            'today' => [$today, $today],
            'this_week' => [$today->copy()->startOfWeek(), $today],
            'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
            'last_30_days' => [$today->copy()->subDays(29), $today],
            'last_90_days' => [$today->copy()->subDays(89), $today],
            'this_year' => [$today->copy()->startOfYear(), $today],
            default => [$today->copy()->startOfMonth(), $today],
        };

        $this->periodPreset = $preset;
        $this->dateFrom = $from->toDateString();
        $this->dateTo = $to->toDateString();
    }

    /**
     * Al editar las fechas a mano: valida el formato, ordena el rango y pasa a "Personalizado".
     * Una fecha inválida o vacía regresa al periodo por defecto.
     */
    private function normalizePeriod(): void
    {
        $from = $this->parseDate($this->dateFrom);
        $to = $this->parseDate($this->dateTo);

        if (! $from || ! $to) {
            $this->applyPeriodPreset('this_month');

            return;
        }

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        $this->periodPreset = 'custom';
        $this->dateFrom = $from->toDateString();
        $this->dateTo = $to->toDateString();
    }

    /**
     * Fecha Y-m-d estricta: rechaza valores vacíos o imposibles (ej. 2026-02-31, que Carbon desbordaría).
     */
    private function parseDate(string $value): ?Carbon
    {
        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        return $date && $date->format('Y-m-d') === $value ? $date->startOfDay() : null;
    }

    // ─── Modo de vista ──────────────────────────────────────────────────────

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
