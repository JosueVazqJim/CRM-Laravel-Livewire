<div class="h-full min-w-0">
    <x-dashboard.panel title="Productos más vendidos"
                       subtitle="Por ingreso en cotizaciones exitosas del periodo (USD, con descuento)">
        @if($this->products->isEmpty())
            <p class="py-8 text-center text-sm text-gray-400 dark:text-gray-500">No hay ventas en este periodo.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th class="text-right">Unidades</th>
                            <th class="text-right">Cotizaciones</th>
                            <th class="text-right">Ingreso</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($this->products as $row)
                            <tr wire:key="top-product-{{ $row->product_id }}">
                                <td class="max-w-56">
                                    <p class="truncate font-medium">{{ $row->product?->name ?? 'Producto eliminado' }}</p>
                                    <p class="truncate font-mono text-xs text-gray-500 dark:text-gray-400">{{ $row->product?->sku }}</p>
                                </td>
                                <td class="text-right">{{ number_format($row->units, 0) }}</td>
                                <td class="text-right">{{ $row->quotes_count }}</td>
                                <td class="text-right font-semibold text-emerald-600 dark:text-emerald-400">
                                    ${{ number_format($row->revenue, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-dashboard.panel>
</div>
