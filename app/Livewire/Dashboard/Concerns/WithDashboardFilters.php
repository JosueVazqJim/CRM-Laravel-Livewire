<?php

namespace App\Livewire\Dashboard\Concerns;

use App\Models\Leads\Lead;
use App\Models\Quotes\QuoteVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Reactive;

/**
 * Filtros compartidos por los widgets del dashboard.
 *
 * El componente padre (`App\Livewire\Dash`) decide la empresa, el usuario efectivo y el periodo,
 * y los pasa como props reactivas: al cambiar un filtro, cada widget se vuelve a renderizar.
 */
trait WithDashboardFilters
{
    /** Días sin cambios para considerar una cotización abierta como estancada. */
    public const STALE_QUOTE_DAYS = 14;

    /** Estados en los que una cotización sigue abierta. */
    public const OPEN_STATUSES = [QuoteVersion::STATUS_EN_PROCESO, QuoteVersion::STATUS_EN_VALIDACION];

    #[Reactive]
    public ?int $companyId = null;

    /** Usuario efectivo; null = vista general del admin (todos los vendedores). */
    #[Reactive]
    public ?int $userId = null;

    /** Inicio del periodo (Y-m-d). Sin valor: inicio del mes actual. */
    #[Reactive]
    public ?string $from = null;

    /** Fin del periodo (Y-m-d), incluido. Sin valor: hoy. */
    #[Reactive]
    public ?string $to = null;

    protected function isGeneralView(): bool
    {
        return $this->userId === null;
    }

    // ─── Periodo ────────────────────────────────────────────────────────────

    protected function periodStart(): Carbon
    {
        return $this->from ? Carbon::parse($this->from)->startOfDay() : now()->startOfMonth();
    }

    protected function periodEnd(): Carbon
    {
        return $this->to ? Carbon::parse($this->to)->endOfDay() : now()->endOfDay();
    }

    /**
     * Periodo inmediatamente anterior con la misma cantidad de días (ej. 1–7 dic → 24–30 nov).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function previousPeriod(): array
    {
        $days = (int) $this->periodStart()->diffInDays($this->periodEnd()->copy()->startOfDay()) + 1;

        $end = $this->periodStart()->subDay()->endOfDay();
        $start = $end->copy()->subDays($days - 1)->startOfDay();

        return [$start, $end];
    }

    public function periodIncludesToday(): bool
    {
        return now()->between($this->periodStart(), $this->periodEnd());
    }

    /**
     * Restringe la columna de fecha al periodo seleccionado (o al periodo dado).
     *
     * @param  array{0: Carbon, 1: Carbon}|null  $period
     */
    protected function wherePeriod(Builder $query, string $column, ?array $period = null): Builder
    {
        return $query->whereBetween($column, $period ?? [$this->periodStart(), $this->periodEnd()]);
    }

    // ─── Consultas base ─────────────────────────────────────────────────────

    /**
     * Aplica los filtros (empresa y usuario efectivo) sobre la relación `quote`.
     */
    protected function applyQuoteScope(Builder $quoteQuery): void
    {
        if ($this->companyId) {
            $quoteQuery->where('company_id', $this->companyId);
        }

        if ($this->userId) {
            $quoteQuery->where('user_id', $this->userId);
        }
    }

    /**
     * Versiones de cotización visibles con los filtros de empresa y usuario (sin periodo).
     */
    protected function scopedVersions(): Builder
    {
        return QuoteVersion::query()
            ->whereHas('quote', fn (Builder $q) => $this->applyQuoteScope($q));
    }

    /**
     * Versiones exitosas cerradas dentro del periodo (o del periodo dado).
     *
     * @param  array{0: Carbon, 1: Carbon}|null  $period
     */
    protected function wonVersionsInPeriod(?array $period = null): Builder
    {
        return $this->wherePeriod(
            $this->scopedVersions()->where('status', QuoteVersion::STATUS_EXITOSA),
            'closed_at',
            $period,
        );
    }

    /**
     * Versiones abiertas y vigentes creadas en el periodo: sin una revisión posterior
     * que las reemplace, para no contar varias veces el mismo expediente.
     */
    protected function openCurrentVersions(): Builder
    {
        return $this->wherePeriod($this->scopedVersions(), 'created_at')
            ->whereIn('status', self::OPEN_STATUSES)
            ->whereDoesntHave('childVersionQuotes');
    }

    /**
     * Versiones ganadas o perdidas en el periodo (base de la tasa de conversión).
     * Se usa `updated_at` porque `closed_at` solo se llena en las exitosas.
     */
    protected function closedVersionsInPeriod(): Builder
    {
        return $this->wherePeriod($this->scopedVersions(), 'updated_at')
            ->whereIn('status', [QuoteVersion::STATUS_EXITOSA, QuoteVersion::STATUS_SIN_EXITO]);
    }

    /**
     * Leads de la empresa seleccionada; con usuario efectivo, solo los propios o compartidos con él.
     * Sin periodo: cada widget decide si lo aplica (ver `leadsInPeriod()`).
     */
    protected function scopedLeads(): Builder
    {
        return Lead::query()
            ->when($this->companyId, fn (Builder $q) => $q->where('company_id', $this->companyId))
            ->when($this->userId, fn (Builder $q) => $q->where(function (Builder $q): void {
                $q->where('user_id', $this->userId)
                    ->orWhereHas('userAccess', fn (Builder $qa) => $qa->where('user_id', $this->userId));
            }));
    }

    /**
     * Leads creados dentro del periodo.
     */
    protected function leadsInPeriod(): Builder
    {
        return $this->wherePeriod($this->scopedLeads(), 'creat_at');
    }
}
