<div class="h-full min-w-0">
    <x-dashboard.panel title="Ranking de vendedores"
                       subtitle="Cotizaciones cerradas en los últimos {{ $this::METRICS_WINDOW_DAYS }} días">
        @if($this->sellers->isEmpty())
            <p class="py-8 text-center text-sm text-gray-400 dark:text-gray-500">Sin cotizaciones cerradas en el periodo.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Vendedor</th>
                            <th class="text-right">Ganadas</th>
                            <th class="text-right">Perdidas</th>
                            <th class="min-w-40">Conversión</th>
                            <th class="text-right">Monto ganado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($this->sellers as $position => $seller)
                            <tr wire:key="seller-{{ $seller['user']?->id ?? $position }}">
                                <td class="font-semibold text-gray-500">{{ $position + 1 }}</td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <div class="avatar">
                                            <div class="w-8 rounded-full">
                                                <img src="{{ $seller['user']?->avatar_url ?? asset('images/empty-user.jpg') }}" alt="" />
                                            </div>
                                        </div>
                                        <span class="font-medium">{{ $seller['user']?->name ?? 'Usuario eliminado' }}</span>
                                    </div>
                                </td>
                                <td class="text-right text-emerald-600 dark:text-emerald-400">{{ $seller['won'] }}</td>
                                <td class="text-right text-red-600 dark:text-red-400">{{ $seller['lost'] }}</td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <progress class="progress progress-primary w-24" value="{{ $seller['rate'] }}" max="100"></progress>
                                        <span class="text-xs">{{ $seller['rate'] }}%</span>
                                    </div>
                                </td>
                                <td class="text-right font-semibold">${{ number_format($seller['amount'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-dashboard.panel>
</div>
