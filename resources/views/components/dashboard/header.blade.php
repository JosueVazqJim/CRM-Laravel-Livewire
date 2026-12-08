{{-- Encabezado del dashboard con el selector de empresa (enlazado a `selectedCompanyId` del componente Dash). --}}
@props([
    'companiesOptions' => [],
    'selectedCompany' => null,
])

<x-mary-header title="Buen día, {{ auth()->user()->name }} 👋"
               subtitle="{{ now()->locale('es')->translatedFormat('l j \de F \de Y') }} | Aquí va el resumen de hoy"
               separator progress-indicator>
    <x-slot:actions>
        <div class="flex items-center gap-3">
            {{-- Avatar de la company --}}
            <x-mary-avatar
                    :image="$selectedCompany?->avatar_url ?? asset('images/empty-company.jpg')"
                    class="!w-36 !h-16 !rounded-lg object-cover shadow-sm {{ ! $selectedCompany ? 'opacity-50 grayscale' : '' }}"
            />

            @if(count($companiesOptions) > 1)
                <x-mary-choices-offline
                        wire:model.live="selectedCompanyId"
                        :options="$companiesOptions"
                        placeholder="Buscar empresa..."
                        no-result-text="No se encontraron empresas"
                        single
                        searchable
                        class="min-w-64 select-primary"
                />
            @elseif(count($companiesOptions) === 1)
                <span class="badge badge-outline gap-1">
                    <x-mary-icon name="o-building-office" class="w-3 h-3"/>
                    {{ $companiesOptions[0]['name'] }}
                </span>
            @endif
        </div>
    </x-slot:actions>
</x-mary-header>
