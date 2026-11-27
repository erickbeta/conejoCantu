@extends('admin.layout')

@section('title', 'Suscriptores')

@section('content')
<header class="admin-header">
    <a href="{{ route('admin.dashboard') }}" class="brand">CANTÚ<span>88</span></a>
    
    <div class="user-menu">
        <a href="{{ route('admin.dashboard') }}" style="color: var(--color-white); text-decoration: none; margin-right: 15px;">&larr; Volver al Panel</a>
        <span style="color: var(--color-gray); margin: 0 10px;">|</span>
        <form method="POST" action="{{ route('admin.logout') }}" style="display:inline;">
            @csrf
            <button type="submit">Cerrar Sesión</button>
        </form>
    </div>
</header>

<div class="container">
    <div style="margin-bottom: 2rem; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
        <div>
            <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">Suscriptores y Aportaciones</h1>
            <p style="color: var(--color-gray);">Visualiza y administra los miembros de Conejo Club y sus pagos en Mercado Pago.</p>
        </div>
    </div>

    <!-- Tarjetas de Resumen -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom: 2rem;">
        <div class="glass-panel" style="padding: 1.5rem;">
            <div style="color: var(--color-gray); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Suscripciones Activas</div>
            <div style="font-size: 2rem; font-weight: 900; color: #4ade80;">{{ $stats['active_count'] }}</div>
        </div>

        <div class="glass-panel" style="padding: 1.5rem;">
            <div style="color: var(--color-gray); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Total Recaudado (Activos)</div>
            <div style="font-size: 2rem; font-weight: 900; color: var(--color-white);">MXN ${{ number_format($stats['total_amount'], 2) }}</div>
        </div>

        <div class="glass-panel" style="padding: 1.5rem;">
            <div style="color: var(--color-gray); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Pagos Activos sin Cuenta</div>
            <div style="font-size: 2rem; font-weight: 900; color: #facc15;">{{ $stats['unclaimed_count'] }}</div>
        </div>

        <div class="glass-panel" style="padding: 1.5rem;">
            <div style="color: var(--color-gray); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Usuarios Registrados</div>
            <div style="font-size: 2rem; font-weight: 900; color: var(--color-red);">{{ $stats['registered_users'] }}</div>
        </div>
    </div>

    <!-- Filtros y Búsqueda -->
    <div class="glass-panel" style="padding: 1.25rem; margin-bottom: 1.5rem;">
        <form method="GET" action="{{ route('admin.subscribers.index') }}" style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: center;">
            <div style="flex: 1; min-width: 240px;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar por nombre, correo, plan o ID de Mercado Pago...">
            </div>
            <div>
                <select name="status" style="padding: 0.8rem 1rem; background: rgba(0, 0, 0, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--color-white); font-size: 1rem;">
                    <option value="">Todos los estados</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Activos</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pendientes</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelados</option>
                </select>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <button type="submit" class="btn" style="padding: 0.8rem 1.25rem;">Filtrar</button>
                @if(request()->filled('search') || request()->filled('status'))
                    <a href="{{ route('admin.subscribers.index') }}" class="btn" style="padding: 0.8rem 1.25rem; background: transparent; border: 1px solid var(--glass-border); color: var(--color-gray); text-decoration: none;">Limpiar</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabla de Suscriptores -->
    <div class="glass-panel" style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 1px solid var(--glass-border);">
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">#</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Suscriptor / Usuario</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Plan</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Monto</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Estado</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">ID Mercado Pago</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Fecha / Vigencia</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal; text-align: right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($subscriptions as $sub)
                <tr style="border-bottom: 1px solid var(--glass-border);">
                    <td style="padding: 1rem; color: var(--color-gray);">
                        #{{ str_pad($sub->id, 4, '0', STR_PAD_LEFT) }}
                    </td>
                    <td style="padding: 1rem;">
                        @if($sub->user)
                            <div style="font-weight: 700; color: var(--color-white);">{{ $sub->user->name }}</div>
                            <div style="font-size: 0.85rem; color: var(--color-gray);">
                                <a href="mailto:{{ $sub->user->email }}" style="color: var(--color-gray);">{{ $sub->user->email }}</a>
                            </div>
                            <div style="font-size: 0.75rem; color: #4ade80; margin-top: 2px;">Socio #{{ str_pad($sub->user->id, 5, '0', STR_PAD_LEFT) }}</div>
                        @else
                            <div style="font-weight: 600; color: #facc15;">Sin cuenta vinculada</div>
                            @if($sub->payer_email)
                                <div style="font-size: 0.85rem; color: var(--color-gray);">{{ $sub->payer_email }}</div>
                            @endif
                            @if($sub->claim_token && $sub->status === 'active')
                                <div style="font-size: 0.75rem; margin-top: 4px;">
                                    <a href="{{ route('register', ['payment_token' => $sub->claim_token]) }}" target="_blank" style="color: var(--color-red); text-decoration: underline;">Link de registro</a>
                                </div>
                            @endif
                        @endif
                    </td>
                    <td style="padding: 1rem; font-weight: 700;">
                        {{ $sub->plan_name }}
                    </td>
                    <td style="padding: 1rem; font-weight: 700; color: var(--color-white);">
                        MXN ${{ number_format($sub->amount, 2) }}
                    </td>
                    <td style="padding: 1rem;">
                        @if($sub->status === 'active')
                            <span style="display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; background: rgba(74, 222, 128, 0.15); color: #4ade80; border: 1px solid rgba(74, 222, 128, 0.3);">
                                ACTIVO
                            </span>
                        @elseif($sub->status === 'pending')
                            <span style="display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; background: rgba(250, 204, 21, 0.15); color: #facc15; border: 1px solid rgba(250, 204, 21, 0.3);">
                                PENDIENTE
                            </span>
                        @else
                            <span style="display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; background: rgba(230, 32, 32, 0.15); color: #ff6b6b; border: 1px solid rgba(230, 32, 32, 0.3);">
                                {{ strtoupper($sub->status) }}
                            </span>
                        @endif
                    </td>
                    <td style="padding: 1rem; font-size: 0.85rem; color: var(--color-gray); font-family: monospace;">
                        {{ $sub->mercadopago_id ?? '—' }}
                    </td>
                    <td style="padding: 1rem; font-size: 0.85rem; color: var(--color-gray);">
                        <div>Creado: {{ $sub->created_at->format('d/m/Y H:i') }}</div>
                        @if($sub->expires_at)
                            <div style="color: #4ade80;">Vence: {{ $sub->expires_at->format('d/m/Y') }}</div>
                        @endif
                    </td>
                    <td style="padding: 1rem; text-align: right; white-space: nowrap;">
                        <form action="{{ route('admin.subscribers.update-status', $sub) }}" method="POST" style="display: inline-block; margin-right: 0.5rem;">
                            @csrf
                            @method('PATCH')
                            <select name="status" onchange="this.form.submit()" style="padding: 0.35rem 0.6rem; background: rgba(0, 0, 0, 0.6); border: 1px solid var(--glass-border); border-radius: 6px; color: var(--color-white); font-size: 0.8rem; cursor: pointer;">
                                <option value="active" {{ $sub->status === 'active' ? 'selected' : '' }}>Activo</option>
                                <option value="pending" {{ $sub->status === 'pending' ? 'selected' : '' }}>Pendiente</option>
                                <option value="cancelled" {{ $sub->status === 'cancelled' ? 'selected' : '' }}>Cancelado</option>
                            </select>
                        </form>

                        <form action="{{ route('admin.subscribers.destroy', $sub) }}" method="POST" style="display: inline-block;" onsubmit="return confirm('¿Seguro que deseas eliminar este registro de suscripción?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn" style="padding: 0.35rem 0.75rem; font-size: 0.8rem; background: transparent; border: 1px solid var(--color-red); color: var(--color-red);">Eliminar</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="padding: 2.5rem; text-align: center; color: var(--color-gray);">
                        No se encontraron suscripciones ni aportaciones registradas.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 2rem;">
        {{ $subscriptions->links() }}
    </div>

    <!-- Tabla de Usuarios Registrados -->
    <div style="margin-top: 3rem; margin-bottom: 1rem;">
        <h2 style="font-size: 1.5rem; margin-bottom: 0.25rem;">Miembros Registrados ({{ $users->count() }})</h2>
        <p style="color: var(--color-gray); font-size: 0.9rem;">Usuarios que han creado una cuenta en Conejo Club.</p>
    </div>

    <div class="glass-panel" style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 1px solid var(--glass-border);">
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;"># Socio</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Nombre</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Correo Electrónico</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Cumpleaños</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Membresía Actual</th>
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;">Fecha de Registro</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr style="border-bottom: 1px solid var(--glass-border);">
                    <td style="padding: 1rem; color: var(--color-red); font-weight: 700;">
                        #{{ str_pad($user->id, 5, '0', STR_PAD_LEFT) }}
                    </td>
                    <td style="padding: 1rem; font-weight: 700;">{{ $user->name }}</td>
                    <td style="padding: 1rem;">
                        <a href="mailto:{{ $user->email }}" style="color: var(--color-gray);">{{ $user->email }}</a>
                    </td>
                    <td style="padding: 1rem; color: var(--color-gray);">
                        {{ $user->birthdate ? $user->birthdate->format('d/m/Y') : 'No registrado' }}
                    </td>
                    <td style="padding: 1rem;">
                        @if($user->subscription && $user->subscription->status === 'active')
                            <span style="color: #4ade80; font-weight: 700;">{{ $user->subscription->plan_name }}</span>
                            <span style="color: var(--color-gray); font-size: 0.85rem;">(MXN ${{ number_format($user->subscription->amount, 2) }})</span>
                        @elseif($user->subscription)
                            <span style="color: #facc15;">{{ $user->subscription->plan_name }} ({{ strtoupper($user->subscription->status) }})</span>
                        @else
                            <span style="color: var(--color-gray);">Sin suscripción</span>
                        @endif
                    </td>
                    <td style="padding: 1rem; color: var(--color-gray); font-size: 0.85rem;">
                        {{ $user->created_at->format('d/m/Y H:i') }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="padding: 2rem; text-align: center; color: var(--color-gray);">
                        Aún no hay usuarios registrados.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
