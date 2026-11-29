@extends('admin.layout')

@section('title', 'Pedidos y Envíos de Merch')

@section('content')
<header class="admin-header">
    <a href="{{ route('admin.dashboard') }}" class="brand">CANTÚ<span>88</span></a>
    
    <div class="user-menu">
        <a href="{{ route('admin.merch.index') }}" style="color: var(--color-gray); text-decoration: none; margin-right: 15px;">🛍 Catálogo de Merch</a>
        <span style="color: var(--color-gray); margin: 0 5px;">|</span>
        <a href="{{ route('admin.dashboard') }}" style="color: var(--color-white); text-decoration: none; margin: 0 15px;">&larr; Volver al Panel</a>
        <span style="color: var(--color-gray); margin: 0 5px;">|</span>
        <form method="POST" action="{{ route('admin.logout') }}" style="display:inline;">
            @csrf
            <button type="submit">Cerrar Sesión</button>
        </form>
    </div>
</header>

<div class="container">
    <div style="margin-bottom: 2rem; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
        <div>
            <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">📦 Pedidos y Envíos de Merch</h1>
            <p style="color: var(--color-gray);">Consulta las direcciones de envío de las compras confirmadas y registra sus números de guía.</p>
        </div>
        <a href="{{ route('admin.merch.index') }}" class="btn" style="text-decoration: none; background: transparent; border: 1px solid var(--glass-border); color: var(--color-white);">Ver Productos de Tienda</a>
    </div>

    <!-- Tarjetas de Resumen / Filtros Rápidos -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.25rem; margin-bottom: 2rem;">
        <a href="{{ route('admin.merch-orders.index') }}" class="glass-panel" style="padding: 1.5rem; text-decoration: none; border-color: {{ !request('shipping_status') ? 'var(--color-red)' : 'var(--glass-border)' }};">
            <div style="color: var(--color-gray); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Total Pedidos Pagados</div>
            <div style="font-size: 2rem; font-weight: 900; color: var(--color-white);">{{ $stats['paid_total'] }}</div>
        </a>

        <a href="{{ route('admin.merch-orders.index', ['shipping_status' => 'pending']) }}" class="glass-panel" style="padding: 1.5rem; text-decoration: none; border-color: {{ request('shipping_status') === 'pending' ? '#facc15' : 'var(--glass-border)' }};">
            <div style="color: var(--color-gray); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Por Enviar</div>
            <div style="font-size: 2rem; font-weight: 900; color: #facc15;">{{ $stats['pending_shipping'] }}</div>
        </a>

        <a href="{{ route('admin.merch-orders.index', ['shipping_status' => 'shipped']) }}" class="glass-panel" style="padding: 1.5rem; text-decoration: none; border-color: {{ request('shipping_status') === 'shipped' ? '#60a5fa' : 'var(--glass-border)' }};">
            <div style="color: var(--color-gray); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">En Camino (Enviados)</div>
            <div style="font-size: 2rem; font-weight: 900; color: #60a5fa;">{{ $stats['shipped_count'] }}</div>
        </a>

        <a href="{{ route('admin.merch-orders.index', ['shipping_status' => 'delivered']) }}" class="glass-panel" style="padding: 1.5rem; text-decoration: none; border-color: {{ request('shipping_status') === 'delivered' ? '#4ade80' : 'var(--glass-border)' }};">
            <div style="color: var(--color-gray); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Entregados</div>
            <div style="font-size: 2rem; font-weight: 900; color: #4ade80;">{{ $stats['delivered_count'] }}</div>
        </a>

        <div class="glass-panel" style="padding: 1.5rem;">
            <div style="color: var(--color-gray); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Ventas de Merch</div>
            <div style="font-size: 1.75rem; font-weight: 900; color: #4ade80;">MXN ${{ number_format($stats['total_revenue'], 2) }}</div>
        </div>
    </div>

    <!-- Buscador y Filtro -->
    <div class="glass-panel" style="padding: 1.25rem; margin-bottom: 1.5rem;">
        <form method="GET" action="{{ route('admin.merch-orders.index') }}" style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: center;">
            <div style="flex: 1; min-width: 240px;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar por destinatario, correo, teléfono, producto, C.P., ciudad o estado...">
            </div>
            <div>
                <select name="shipping_status" style="padding: 0.8rem 1rem; background: rgba(0, 0, 0, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--color-white); font-size: 0.95rem;">
                    <option value="">Envío: Todos</option>
                    <option value="pending" {{ request('shipping_status') === 'pending' ? 'selected' : '' }}>⏳ Por Enviar</option>
                    <option value="shipped" {{ request('shipping_status') === 'shipped' ? 'selected' : '' }}>🚚 Enviado</option>
                    <option value="delivered" {{ request('shipping_status') === 'delivered' ? 'selected' : '' }}>✅ Entregado</option>
                </select>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <button type="submit" class="btn" style="padding: 0.8rem 1.25rem;">Filtrar</button>
                @if(request()->filled('search') || request()->filled('shipping_status'))
                    <a href="{{ route('admin.merch-orders.index') }}" class="btn" style="padding: 0.8rem 1.25rem; background: transparent; border: 1px solid var(--glass-border); color: var(--color-gray); text-decoration: none;">Limpiar</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Listado de Pedidos y Direcciones de Envío -->
    <div class="glass-panel" style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 1px solid var(--glass-border);">
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Pedido</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Artículo</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Destinatario y Contacto</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Dirección de Envío Completa</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Estado de Envío y Guía</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal; text-align: right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr style="border-bottom: 1px solid var(--glass-border); vertical-align: top;">
                        <td style="padding: 1rem;">
                            <div style="font-weight: 800; color: var(--color-red);">#{{ str_pad($order->id, 4, '0', STR_PAD_LEFT) }}</div>
                            <div style="font-size: 0.8rem; color: var(--color-gray); margin-top: 2px;">{{ $order->created_at->format('d/m/Y H:i') }}</div>
                            @if($order->mercadopago_id)
                                <div style="font-size: 0.75rem; color: var(--color-gray); font-family: monospace; margin-top: 4px;">MP: {{ $order->mercadopago_id }}</div>
                            @endif
                        </td>
                        <td style="padding: 1rem;">
                            @if(!empty($order->items_json) && is_array($order->items_json))
                                <div style="display: flex; flex-direction: column; gap: 4px; margin-bottom: 6px;">
                                    @foreach($order->items_json as $item)
                                        <div style="font-size: 0.9rem; color: var(--color-white);">
                                            <strong style="color: var(--color-red);">{{ $item['quantity'] ?? 1 }}x</strong>
                                            <strong>{{ $item['title'] ?? 'Artículo' }}</strong>
                                            <span style="color: var(--color-gray); font-size: 0.8rem;">(MXN ${{ number_format((float)($item['line_total'] ?? (($item['unit_price'] ?? 0) * ($item['quantity'] ?? 1))), 2) }})</span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div style="font-weight: 700; color: var(--color-white);">{{ $order->product_title }}</div>
                                <div style="font-size: 0.85rem; color: var(--color-gray); margin-top: 2px;">
                                    Cantidad: <strong style="color: var(--color-white);">{{ $order->quantity }}</strong>
                                    (MXN ${{ number_format($order->unit_price * $order->quantity, 2) }})
                                </div>
                            @endif
                            <div style="font-size: 0.8rem; color: var(--color-gray); margin-top: 2px;">
                                + Envío único (1 partida): MXN ${{ number_format($order->shipping_cost ?? 0, 2) }}
                            </div>
                            <div style="font-weight: 800; color: #4ade80; margin-top: 4px;">Total: MXN ${{ number_format($order->total_amount, 2) }}</div>
                        </td>
                        <td style="padding: 1rem;">
                            <div style="font-weight: 700; color: var(--color-white);">{{ $order->recipient_name }}</div>
                            <div style="font-size: 0.85rem; color: var(--color-gray); margin-top: 2px;">
                                📞 <a href="tel:{{ $order->phone }}" style="color: var(--color-white);">{{ $order->phone }}</a>
                            </div>
                            <div style="font-size: 0.85rem; color: var(--color-gray); margin-top: 2px;">
                                ✉ <a href="mailto:{{ $order->recipient_email }}" style="color: var(--color-gray);">{{ $order->recipient_email }}</a>
                            </div>
                        </td>
                        <td style="padding: 1rem; max-width: 320px;">
                            <div style="font-weight: 600; color: var(--color-white);">{{ $order->street_address }}</div>
                            <div style="font-size: 0.85rem; color: #d1d5db;">Col. {{ $order->neighborhood }}, C.P. <strong style="color: #facc15;">{{ $order->postal_code }}</strong></div>
                            <div style="font-size: 0.85rem; color: #d1d5db;">{{ $order->city }}, {{ $order->state }}, {{ $order->country }}</div>
                            @if($order->references)
                                <div style="font-size: 0.8rem; color: var(--color-gray); margin-top: 4px; background: rgba(255,255,255,0.04); padding: 6px 8px; border-radius: 6px;">
                                    <strong>Ref:</strong> {{ $order->references }}
                                </div>
                            @endif
                        </td>
                        <td style="padding: 1rem; min-width: 240px;">
                            <form action="{{ route('admin.merch-orders.update-shipping', $order) }}" method="POST" style="display: flex; flex-direction: column; gap: 0.45rem;">
                                @csrf
                                @method('PATCH')
                                <select name="shipping_status" style="padding: 0.45rem 0.6rem; background: rgba(0, 0, 0, 0.6); border: 1px solid var(--glass-border); border-radius: 6px; color: var(--color-white); font-size: 0.85rem;">
                                    <option value="pending" {{ $order->shipping_status === 'pending' ? 'selected' : '' }}>⏳ Por Enviar</option>
                                    <option value="shipped" {{ $order->shipping_status === 'shipped' ? 'selected' : '' }}>🚚 Enviado</option>
                                    <option value="delivered" {{ $order->shipping_status === 'delivered' ? 'selected' : '' }}>✅ Entregado</option>
                                </select>
                                <div style="display: flex; gap: 0.35rem;">
                                    <input type="text" name="carrier" value="{{ $order->carrier }}" placeholder="Paquetería (DHL/FedEx)" style="padding: 0.4rem 0.6rem; font-size: 0.8rem; width: 45%;">
                                    <input type="text" name="tracking_number" value="{{ $order->tracking_number }}" placeholder="# de Guía" style="padding: 0.4rem 0.6rem; font-size: 0.8rem; width: 55%;">
                                </div>
                                <button type="submit" class="btn" style="padding: 0.4rem 0.8rem; font-size: 0.75rem;">Guardar Envío</button>
                            </form>
                        </td>
                        <td style="padding: 1rem; text-align: right;">
                            <form action="{{ route('admin.merch-orders.destroy', $order) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar este pedido?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn" style="padding: 0.4rem 0.8rem; font-size: 0.75rem; background: transparent; border: 1px solid var(--color-red); color: var(--color-red);">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding: 2.5rem; text-align: center; color: var(--color-gray);">
                            No hay pedidos de Merch pagados con los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 2rem;">
        {{ $orders->links() }}
    </div>
</div>
@endsection
