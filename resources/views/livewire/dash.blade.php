<section class="w-full">
    <div class="relative mb-6 w-full">
        <x-dashboard.header :companies-options="$companiesOptions" :selected-company="$this->selectedCompany" />

        @if(empty($companiesOptions))
            <x-mary-alert
                title="Sin empresas asignadas"
                description="No tienes empresas asignadas. Contacta al administrador."
                icon="o-exclamation-triangle"
                class="alert-warning"
            />
        @else
            @php
                $companyId = $selectedCompanyId;
                $userId = $this->effectiveUserId;
            @endphp

            @if(auth()->user()->hasRole('admin'))
                <x-dashboard.view-mode-bar :mode="$adminViewMode" :user-options="$viewAsUserOptions" />
            @endif

            <x-dashboard.period-bar :presets="\App\Livewire\Dash::PERIOD_PRESETS" />

            {{-- Métricas --}}
            <div class="grid grid-cols-1 gap-4 mb-4 md:grid-cols-2 xl:grid-cols-4">
                <livewire:dashboard.pipeline-card :company-id="$companyId" :user-id="$userId" :from="$dateFrom" :to="$dateTo" wire:key="dash-pipeline" />
                <livewire:dashboard.new-leads-card :company-id="$companyId" :user-id="$userId" :from="$dateFrom" :to="$dateTo" wire:key="dash-new-leads" />
                <livewire:dashboard.conversion-card :company-id="$companyId" :user-id="$userId" :from="$dateFrom" :to="$dateTo" wire:key="dash-conversion" />
                <livewire:dashboard.open-quotes-card :company-id="$companyId" :user-id="$userId" :from="$dateFrom" :to="$dateTo" wire:key="dash-open-quotes" />
            </div>

            {{-- El kanban de actividades pendientes no depende de los filtros --}}
            <livewire:dashboard.pending-activities-kanban wire:key="dash-kanban" />

            {{-- Gráficas --}}
            <div class="grid grid-cols-1 auto-rows-min gap-4 md:grid-cols-2">
                <livewire:dashboard.leads-by-stage-chart :company-id="$companyId" :user-id="$userId" :from="$dateFrom" :to="$dateTo" wire:key="dash-leads-by-stage" />
                <livewire:dashboard.pipeline-by-seller-chart :company-id="$companyId" :user-id="$userId" :from="$dateFrom" :to="$dateTo" wire:key="dash-pipeline-by-seller" />
            </div>

            <div class="grid grid-cols-1 gap-4 mt-4 lg:grid-cols-3">
                <div class="min-w-0 lg:col-span-2">
                    <livewire:dashboard.revenue-chart :company-id="$companyId" :user-id="$userId" :from="$dateFrom" :to="$dateTo" wire:key="dash-revenue" />
                </div>
                <livewire:dashboard.leads-by-channel-chart :company-id="$companyId" :user-id="$userId" :from="$dateFrom" :to="$dateTo" wire:key="dash-leads-by-channel" />
            </div>

            {{-- Tablas --}}
            <div class="grid grid-cols-1 gap-4 mt-4 lg:grid-cols-2">
                <livewire:dashboard.top-products :company-id="$companyId" :user-id="$userId" :from="$dateFrom" :to="$dateTo" wire:key="dash-top-products" />
                <livewire:dashboard.stale-quotes :company-id="$companyId" :user-id="$userId" :from="$dateFrom" :to="$dateTo" wire:key="dash-stale-quotes" />
            </div>

            @if(auth()->user()->hasRole('admin') && $userId === null)
                <div class="mt-4">
                    <livewire:dashboard.seller-ranking :company-id="$companyId" :user-id="$userId" :from="$dateFrom" :to="$dateTo" wire:key="dash-seller-ranking" />
                </div>
            @endif
        @endif
    </div>
</section>
