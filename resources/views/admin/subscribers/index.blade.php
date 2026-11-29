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
            <p style="color: var(--color-gray);">Visualiza y administra los miembros que han pagado en Mercado Pago (se excluyen intentos no pagados).</p>
        </div>
    </div>

    <!-- Tarjetas de Resumen (Clicables como filtros rápidos) -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.25rem; margin-bottom: 2rem;">
        <a href="{{ route('admin.subscribers.index', ['status' => 'active']) }}" class="glass-panel" style="padding: 1.5rem; text-decoration: none; border-color: {{ request('status') === 'active' ? '#4ade80' : 'var(--glass-border)' }};">
            <div style="color: var(--color-gray); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Activos (Pagados)</div>
            <div style="font-size: 2rem; font-weight: 900; color: #4ade80;">{{ $stats['active_count'] }}</div>
        </a>

        <a href="{{ route('admin.subscribers.index', ['status' => 'cancelled']) }}" class="glass-panel" style="padding: 1.5rem; text-decoration: none; border-color: {{ request('status') === 'cancelled' ? '#ff6b6b' : 'var(--glass-border)' }};">
            <div style="color: var(--color-gray); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Cancelados</div>
            <div style="font-size: 2rem; font-weight: 900; color: #ff6b6b;">{{ $stats['cancelled_count'] }}</div>
        </a>

        <a href="{{ route('admin.subscribers.index', ['account' => 'registered']) }}" class="glass-panel" style="padding: 1.5rem; text-decoration: none; border-color: {{ request('account') === 'registered' ? 'var(--color-red)' : 'var(--glass-border)' }};">
            <div style="color: var(--color-gray); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Usuarios Registrados</div>
            <div style="font-size: 2rem; font-weight: 900; color: var(--color-red);">{{ $stats['registered_users'] }}</div>
        </a>

        <a href="{{ route('admin.subscribers.index', ['account' => 'unclaimed']) }}" class="glass-panel" style="padding: 1.5rem; text-decoration: none; border-color: {{ request('account') === 'unclaimed' ? '#facc15' : 'var(--glass-border)' }};">
            <div style="color: var(--color-gray); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Pagados sin Cuenta</div>
            <div style="font-size: 2rem; font-weight: 900; color: #facc15;">{{ $stats['unclaimed_count'] }}</div>
        </a>

        <div class="glass-panel" style="padding: 1.5rem;">
            <div style="color: var(--color-gray); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Total Recaudado (Activos)</div>
            <div style="font-size: 1.8rem; font-weight: 900; color: var(--color-white);">MXN ${{ number_format($stats['total_amount'], 2) }}</div>
        </div>
    </div>

    <!-- Filtros y Búsqueda de Suscripciones -->
    <div class="glass-panel" style="padding: 1.25rem; margin-bottom: 1.5rem;">
        <form method="GET" action="{{ route('admin.subscribers.index') }}" style="display: flex; flex-wrap: wrap; gap: 0.85rem; align-items: center;">
            <div style="flex: 1; min-width: 220px;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar por nombre, correo, plan o ID de Mercado Pago...">
            </div>

            <div>
                <select name="status" style="padding: 0.8rem 1rem; background: rgba(0, 0, 0, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--color-white); font-size: 0.95rem;">
                    <option value="">Estado: Activos y Cancelados</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Solo Activos</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Solo Cancelados</option>
                </select>
            </div>

            <div>
                <select name="account" style="padding: 0.8rem 1rem; background: rgba(0, 0, 0, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--color-white); font-size: 0.95rem;">
                    <option value="">Cuenta: Todos</option>
                    <option value="registered" {{ request('account') === 'registered' ? 'selected' : '' }}>Con Cuenta Registrada</option>
                    <option value="unclaimed" {{ request('account') === 'unclaimed' ? 'selected' : '' }}>Sin Cuenta (Por Vincular)</option>
                </select>
            </div>

            @if($availablePlans->count() > 0)
            <div>
                <select name="plan" style="padding: 0.8rem 1rem; background: rgba(0, 0, 0, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--color-white); font-size: 0.95rem;">
                    <option value="">Plan: Todos</option>
                    @foreach($availablePlans as $planName)
                        <option value="{{ $planName }}" {{ request('plan') === $planName ? 'selected' : '' }}>{{ $planName }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            @if(request()->filled('user_filter'))
                <input type="hidden" name="user_filter" value="{{ request('user_filter') }}">
            @endif

            <div style="display: flex; gap: 0.5rem;">
                <button type="submit" class="btn" style="padding: 0.8rem 1.25rem;">Filtrar</button>
                @if(request()->filled('search') || request()->filled('status') || request()->filled('account') || request()->filled('plan'))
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
                    <th style="padding: 1rem; color: var(--color-gray); font-weight: normal;"># Socio</th>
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
                    <td style="padding: 1rem; color: var(--color-red); font-weight: 800;">
                        #{{ $sub->formatted_member_number ?? '—' }}
                    </td>
                    <td style="padding: 1rem;">
                        @if($sub->user)
                            <div style="font-weight: 700; color: var(--color-white);">{{ $sub->user->name }}</div>
                            <div style="font-size: 0.85rem; color: var(--color-gray);">
                                <a href="mailto:{{ $sub->user->email }}" style="color: var(--color-gray);">{{ $sub->user->email }}</a>
                            </div>
                            <div style="font-size: 0.75rem; color: #4ade80; margin-top: 2px;">Socio #{{ $sub->formatted_member_number ?? $sub->user->formatted_member_number }}</div>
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
                        <div style="margin-top: 4px; display: flex; flex-direction: column; gap: 2px;">
                            <a href="{{ route('admin.subscribers.diploma', $sub) }}" style="font-size: 0.75rem; color: #facc15; text-decoration: underline;">📜 Descargar Diploma</a>
                            @if(\App\Services\CredentialGeneratorService::isElitePlan($sub->plan_name))
                                <a href="{{ route('admin.subscribers.credential', $sub) }}" style="font-size: 0.75rem; color: #4ade80; text-decoration: underline;">🪪 Descargar Credencial Elite</a>
                            @endif
                        </div>
                    </td>
                    <td style="padding: 1rem; font-weight: 700; color: var(--color-white);">
                        MXN ${{ number_format($sub->amount, 2) }}
                    </td>
                    <td style="padding: 1rem;">
                        @if($sub->status === 'active')
                            <span style="display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; background: rgba(74, 222, 128, 0.15); color: #4ade80; border: 1px solid rgba(74, 222, 128, 0.3);">
                                ACTIVO
                            </span>
                        @else
                            <span style="display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; background: rgba(230, 32, 32, 0.15); color: #ff6b6b; border: 1px solid rgba(230, 32, 32, 0.3);">
                                CANCELADO
                            </span>
                        @endif
                    </td>
                    <td style="padding: 1rem; font-size: 0.85rem; color: var(--color-gray); font-family: monospace;">
                        {{ $sub->mercadopago_id ?? '—' }}
                    </td>
                    <td style="padding: 1rem; font-size: 0.85rem; color: var(--color-gray);">
                        <div>Pago: {{ $sub->created_at->format('d/m/Y H:i') }}</div>
                        @if($sub->expires_at)
                            <div style="color: {{ $sub->status === 'active' ? '#4ade80' : 'var(--color-gray)' }};">Vence: {{ $sub->expires_at->format('d/m/Y') }}</div>
                        @endif
                    </td>
                    <td style="padding: 1rem; text-align: right; white-space: nowrap;">
                        <form action="{{ route('admin.subscribers.update-status', $sub) }}" method="POST" style="display: inline-block; margin-right: 0.5rem;">
                            @csrf
                            @method('PATCH')
                            <select name="status" onchange="this.form.submit()" style="padding: 0.35rem 0.6rem; background: rgba(0, 0, 0, 0.6); border: 1px solid var(--glass-border); border-radius: 6px; color: var(--color-white); font-size: 0.8rem; cursor: pointer;">
                                <option value="active" {{ $sub->status === 'active' ? 'selected' : '' }}>Activo</option>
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
                        No se encontraron suscripciones con los filtros seleccionados.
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
    <div style="margin-top: 3rem; margin-bottom: 1rem; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
        <div>
            <h2 style="font-size: 1.5rem; margin-bottom: 0.25rem;">Miembros Registrados ({{ $users->count() }})</h2>
            <p style="color: var(--color-gray); font-size: 0.9rem;">Usuarios que han creado una cuenta en Conejo Club.</p>
        </div>

        <!-- Filtro rápido para la tabla de usuarios registrados -->
        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            <a href="{{ route('admin.subscribers.index', array_merge(request()->except('user_filter'), ['user_filter' => ''])) }}"
               class="btn"
               style="padding: 0.45rem 0.9rem; font-size: 0.8rem; text-decoration: none; background: {{ !request('user_filter') ? 'var(--color-red)' : 'transparent' }}; border: 1px solid {{ !request('user_filter') ? 'var(--color-red)' : 'var(--glass-border)' }};">
                Todos
            </a>
            <a href="{{ route('admin.subscribers.index', array_merge(request()->except('user_filter'), ['user_filter' => 'active'])) }}"
               class="btn"
               style="padding: 0.45rem 0.9rem; font-size: 0.8rem; text-decoration: none; background: {{ request('user_filter') === 'active' ? 'var(--color-red)' : 'transparent' }}; border: 1px solid {{ request('user_filter') === 'active' ? 'var(--color-red)' : 'var(--glass-border)' }};">
                Con Membresía Activa
            </a>
            <a href="{{ route('admin.subscribers.index', array_merge(request()->except('user_filter'), ['user_filter' => 'cancelled'])) }}"
               class="btn"
               style="padding: 0.45rem 0.9rem; font-size: 0.8rem; text-decoration: none; background: {{ request('user_filter') === 'cancelled' ? 'var(--color-red)' : 'transparent' }}; border: 1px solid {{ request('user_filter') === 'cancelled' ? 'var(--color-red)' : 'var(--glass-border)' }};">
                Cancelados
            </a>
            <a href="{{ route('admin.subscribers.index', array_merge(request()->except('user_filter'), ['user_filter' => 'no_sub'])) }}"
               class="btn"
               style="padding: 0.45rem 0.9rem; font-size: 0.8rem; text-decoration: none; background: {{ request('user_filter') === 'no_sub' ? 'var(--color-red)' : 'transparent' }}; border: 1px solid {{ request('user_filter') === 'no_sub' ? 'var(--color-red)' : 'var(--glass-border)' }};">
                Sin Suscripción
            </a>
        </div>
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
                        @if($user->formatted_member_number)
                            #{{ $user->formatted_member_number }}
                        @else
                            <span style="color: var(--color-gray); font-weight: normal;">Sin asignar</span>
                        @endif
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
                        @elseif($user->subscription && $user->subscription->status === 'cancelled')
                            <span style="color: #ff6b6b; font-weight: 700;">{{ $user->subscription->plan_name }} (CANCELADO)</span>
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
                        No se encontraron usuarios registrados con este filtro.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
