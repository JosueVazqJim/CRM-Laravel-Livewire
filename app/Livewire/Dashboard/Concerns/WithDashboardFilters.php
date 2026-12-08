<?php

namespace App\Livewire\Dashboard\Concerns;

use App\Models\Leads\Lead;
use App\Models\Quotes\QuoteVersion;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Reactive;

/**
 * Filtros compartidos por los widgets del dashboard.
 *
 * El componente padre (`App\Livewire\Dash`) decide la empresa y el usuario efectivo
 * y los pasa como props reactivas: al cambiar un filtro, cada widget se vuelve a renderizar.
 */
trait WithDashboardFilters
{
    /** Ventana (días) para conversión, ticket promedio y ranking. */
    public const METRICS_WINDOW_DAYS = 90;

    /** Días sin cambios para considerar una cotización abierta como estancada. */
    public const STALE_QUOTE_DAYS = 14;

    /** Estados en los que una cotización sigue abierta. */
    public const OPEN_STATUSES = [QuoteVersion::STATUS_EN_PROCESO, QuoteVersion::STATUS_EN_VALIDACION];

    #[Reactive]
    public ?int $companyId = null;

    /** Usuario efectivo; null = vista general del admin (todos los vendedores). */
    #[Reactive]
    public ?int $userId = null;

    protected function isGeneralView(): bool
    {
        return $this->userId === null;
    }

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
     * Versiones de cotización visibles con los filtros actuales.
     */
    protected function scopedVersions(): Builder
    {
        return QuoteVersion::query()
            ->whereHas('quote', fn (Builder $q) => $this->applyQuoteScope($q));
    }

    /**
     * Versiones abiertas y vigentes: sin una revisión posterior que las reemplace,
     * para no contar varias veces el mismo expediente.
     */
    protected function openCurrentVersions(): Builder
    {
        return $this->scopedVersions()
            ->whereIn('status', self::OPEN_STATUSES)
            ->whereDoesntHave('childVersionQuotes');
    }

    /**
     * Versiones ganadas o perdidas en los últimos METRICS_WINDOW_DAYS días (base de la tasa de conversión).
     */
    protected function closedVersionsInWindow(): Builder
    {
        return $this->scopedVersions()
            ->whereIn('status', [QuoteVersion::STATUS_EXITOSA, QuoteVersion::STATUS_SIN_EXITO])
            ->where('updated_at', '>=', now()->subDays(self::METRICS_WINDOW_DAYS));
    }

    /**
     * Leads de la empresa seleccionada; con usuario efectivo, solo los propios o compartidos con él.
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
}
