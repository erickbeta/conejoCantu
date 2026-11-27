@extends('admin.layout')

@section('title', 'Multimedia por Suscripción')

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
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 2rem;">
        <div>
            <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">Multimedia por Suscripción</h1>
            <p style="color: var(--color-gray);">Gestiona los videos, fotos, descargables y noticias exclusivas que recibe cada membresía en su panel privado.</p>
        </div>
        <a href="{{ route('admin.subscription-media.create') }}" class="btn" style="text-decoration: none;">+ Nuevo Contenido Multimedia</a>
    </div>

    <!-- Filtros por Plan y Tipo de Multimedia -->
    <div class="glass-panel" style="padding: 1.25rem; margin-bottom: 1.5rem;">
        <form method="GET" action="{{ route('admin.subscription-media.index') }}" style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: center;">
            <div>
                <select name="plan" style="padding: 0.8rem 1rem; background: rgba(0, 0, 0, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--color-white); font-size: 0.95rem;">
                    <option value="">Suscripción: Todas</option>
                    @foreach($plans as $planKey => $planLabel)
                        <option value="{{ $planKey }}" {{ request('plan') === $planKey ? 'selected' : '' }}>{{ $planLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <select name="media_type" style="padding: 0.8rem 1rem; background: rgba(0, 0, 0, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--color-white); font-size: 0.95rem;">
                    <option value="">Formato: Todos</option>
                    <option value="video" {{ request('media_type') === 'video' ? 'selected' : '' }}>🎬 Video</option>
                    <option value="image" {{ request('media_type') === 'image' ? 'selected' : '' }}>📸 Foto / Galería</option>
                    <option value="document" {{ request('media_type') === 'document' ? 'selected' : '' }}>📄 Descargable / Credencial / Diploma</option>
                    <option value="news" {{ request('media_type') === 'news' ? 'selected' : '' }}>📰 Noticia Exclusiva</option>
                </select>
            </div>

            <div style="display: flex; gap: 0.5rem;">
                <button type="submit" class="btn" style="padding: 0.8rem 1.25rem;">Filtrar</button>
                @if(request()->filled('plan') || request()->filled('media_type'))
                    <a href="{{ route('admin.subscription-media.index') }}" class="btn" style="padding: 0.8rem 1.25rem; background: transparent; border: 1px solid var(--glass-border); color: var(--color-gray); text-decoration: none;">Limpiar</a>
                @endif
            </div>
        </form>
    </div>

    <div class="glass-panel" style="padding: 1rem; overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 1px solid var(--glass-border); color: var(--color-gray);">
                    <th style="padding: 1rem;">Orden</th>
                    <th style="padding: 1rem;">Vista Previa</th>
                    <th style="padding: 1rem;">Título y Descripción</th>
                    <th style="padding: 1rem;">Tipo</th>
                    <th style="padding: 1rem;">Suscripciones que lo reciben</th>
                    <th style="padding: 1rem;">Estado</th>
                    <th style="padding: 1rem; text-align: right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                        <td style="padding: 1rem; font-weight: bold; color: var(--color-gray);">{{ $item->sort_order }}</td>
                        <td style="padding: 1rem;">
                            @if($item->thumbnail_path)
                                <img src="{{ asset('storage/' . $item->thumbnail_path) }}" alt="" style="width: 72px; height: 50px; object-fit: cover; border-radius: 8px;">
                            @elseif($item->media_type === 'image' && $item->file_path)
                                <img src="{{ asset('storage/' . $item->file_path) }}" alt="" style="width: 72px; height: 50px; object-fit: cover; border-radius: 8px;">
                            @else
                                <div style="width: 72px; height: 50px; background: rgba(230, 32, 32, 0.12); border: 1px solid rgba(230, 32, 32, 0.3); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                                    @if($item->media_type === 'video') 🎬
                                    @elseif($item->media_type === 'image') 📸
                                    @elseif($item->media_type === 'document') 📄
                                    @else 📰
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td style="padding: 1rem;">
                            <div style="font-weight: 700; color: var(--color-white);">{{ $item->title }}</div>
                            @if($item->description)
                                <div style="font-size: 0.85rem; color: var(--color-gray); margin-top: 2px;">{{ \Illuminate\Support\Str::limit($item->description, 70) }}</div>
                            @endif
                        </td>
                        <td style="padding: 1rem;">
                            @if($item->media_type === 'video')
                                <span style="background: rgba(230, 32, 32, 0.15); color: #ff6b6b; padding: 4px 10px; border-radius: 6px; font-size: 0.8rem; font-weight: 700;">🎬 Video</span>
                            @elseif($item->media_type === 'image')
                                <span style="background: rgba(59, 130, 246, 0.15); color: #60a5fa; padding: 4px 10px; border-radius: 6px; font-size: 0.8rem; font-weight: 700;">📸 Foto</span>
                            @elseif($item->media_type === 'document')
                                <span style="background: rgba(168, 85, 247, 0.15); color: #c084fc; padding: 4px 10px; border-radius: 6px; font-size: 0.8rem; font-weight: 700;">📄 Descargable</span>
                            @else
                                <span style="background: rgba(234, 179, 8, 0.15); color: #facc15; padding: 4px 10px; border-radius: 6px; font-size: 0.8rem; font-weight: 700;">📰 Noticia</span>
                            @endif
                        </td>
                        <td style="padding: 1rem;">
                            @if(empty($item->allowed_plans))
                                <span style="display: inline-block; background: rgba(74, 222, 128, 0.15); color: #4ade80; border: 1px solid rgba(74, 222, 128, 0.3); padding: 3px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700;">
                                    Todas las Suscripciones
                                </span>
                            @else
                                <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                    @foreach($item->allowed_plans as $planKey)
                                        <span style="display: inline-block; background: rgba(255, 255, 255, 0.08); color: var(--color-white); border: 1px solid var(--glass-border); padding: 2px 8px; border-radius: 999px; font-size: 0.75rem;">
                                            {{ $plans[$planKey] ?? $planKey }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td style="padding: 1rem;">
                            @if($item->is_active)
                                <span style="color: #4ade80; font-size: 0.85rem; font-weight: 700;">● Visible</span>
                            @else
                                <span style="color: var(--color-gray); font-size: 0.85rem;">● Oculto</span>
                            @endif
                        </td>
                        <td style="padding: 1rem; text-align: right; white-space: nowrap;">
                            <form action="{{ route('admin.subscription-media.send-email', $item) }}" method="POST" style="display:inline; margin-right: 0.4rem;" onsubmit="return confirm('¿Enviar este contenido por correo a todos los suscriptores activos de los planes asignados?');">
                                @csrf
                                <button type="submit" class="btn" style="padding: 0.4rem 0.9rem; font-size: 0.8rem; background: rgba(34, 197, 94, 0.15); border: 1px solid rgba(34, 197, 94, 0.4); color: #4ade80;">✉ Enviar por Correo</button>
                            </form>
                            <a href="{{ route('admin.subscription-media.edit', $item) }}" class="btn" style="padding: 0.4rem 0.9rem; font-size: 0.8rem; margin-right: 0.4rem; text-decoration: none;">Editar</a>
                            <form action="{{ route('admin.subscription-media.destroy', $item) }}" method="POST" style="display:inline;" onsubmit="return confirm('¿Seguro que deseas eliminar este contenido multimedia?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn" style="padding: 0.4rem 0.9rem; font-size: 0.8rem; background: transparent; border: 1px solid var(--color-red); color: var(--color-red);">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 2.5rem; text-align: center; color: var(--color-gray);">
                            No hay contenido multimedia cargado todavía. Haz clic en <strong>+ Nuevo Contenido Multimedia</strong> para agregar videos, fotos o beneficios por suscripción.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
