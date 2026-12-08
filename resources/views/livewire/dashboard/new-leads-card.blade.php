<div class="h-full min-w-0">
    <x-dashboard.stat-card title="Leads nuevos esta semana" icon="o-user-plus"
                           icon-class="text-sky-600 dark:text-sky-400" icon-bg-class="bg-sky-100 dark:bg-sky-500/10">
        <h3 wire:click="openModal('week')"
            class="mt-2 text-3xl font-bold text-gray-900 dark:text-white cursor-pointer hover:text-sky-600 dark:hover:text-sky-400 transition-colors">
            {{ $this->countThisWeek }}
        </h3>

        <p wire:click="openModal('today')"
           class="mt-2 text-xs text-sky-600 dark:text-sky-400 cursor-pointer hover:underline">
            {{ $this->countToday }} llegaron hoy
        </p>
    </x-dashboard.stat-card>

    <x-mary-modal wire:model="showModal"
        :title="$modalPeriod === 'week' ? 'Leads nuevos esta semana' : 'Leads que llegaron hoy'">

        @if($showModal)
            @php $leads = $this->modalList() @endphp

            @if($leads->isEmpty())
                <x-dashboard.modal-empty message="No hay leads en este período." />
            @else
                <div class="space-y-2 max-h-[60vh] overflow-y-auto pr-1">
                    @foreach($leads as $lead)
                        <a href="{{ route('leads.show', $lead) }}"
                           wire:key="new-lead-{{ $lead->id }}"
                           class="flex items-center justify-between p-3 rounded-xl border border-neutral-100 dark:border-neutral-700 bg-base-100 hover:bg-base-200 transition-colors">

                            {{-- Empresa + nombre --}}
                            <div class="flex items-center gap-3 min-w-0">
                                <x-mary-avatar
                                    :image="$lead->company?->avatar_url ?? asset('images/empty-company.jpg')"
                                    class="!w-10 !h-10 !rounded-lg flex-shrink-0"
                                />
                                <div class="min-w-0">
                                    <p class="font-medium text-sm text-gray-900 dark:text-white truncate">
                                        {{ $lead->name_company ?? '—' }}
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ ucfirst($lead->funnel_stage ?? '—') }}
                                    </p>
                                </div>
                            </div>

                            {{-- Fecha + usuario --}}
                            <div class="text-right flex-shrink-0 ml-4">
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $lead->creat_at?->format('d/m/Y H:i') ?? '—' }}
                                </p>
                                @if($lead->user)
                                    <p class="text-xs font-medium text-gray-700 dark:text-gray-300">
                                        {{ $lead->user->first_name }} {{ $lead->user->paternal_surname }}
                                    </p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        @endif

        <x-slot:actions>
            <x-mary-button label="Cerrar" wire:click="$set('showModal', false)" />
        </x-slot:actions>
    </x-mary-modal>
</div>
