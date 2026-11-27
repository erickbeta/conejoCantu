@extends('admin.layout')

@section('title', 'Nuevo Contenido Multimedia')

@section('content')
<header class="admin-header">
    <a href="{{ route('admin.dashboard') }}" class="brand">CANTÚ<span>88</span></a>
    
    <div class="user-menu">
        <a href="{{ route('admin.subscription-media.index') }}" style="color: var(--color-white); text-decoration: none;">&larr; Volver a Multimedia</a>
    </div>
</header>

<div class="container" style="max-width: 850px;">
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">Subir Contenido Multimedia</h1>
        <p style="color: var(--color-gray);">Agrega videos, fotos, documentos descargables o noticias y elige qué niveles de suscripción los recibirán.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-error">
            <ul style="margin-left: 1.2rem;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="glass-panel" style="padding: 2rem;">
        <form action="{{ route('admin.subscription-media.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="form-group">
                <label for="title">Título del Contenido *</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" required placeholder="Ej. Video de Bienvenida Conejo Club / Detrás de escena GP México">
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.25rem;">
                <div class="form-group">
                    <label for="media_type">Tipo de Multimedia *</label>
                    <select id="media_type" name="media_type" required style="width: 100%; padding: 0.8rem 1rem; background: rgba(0, 0, 0, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--color-white); font-size: 1rem;">
                        <option value="video" {{ old('media_type') === 'video' ? 'selected' : '' }}>🎬 Video (Archivo MP4 o Link YouTube/Vimeo)</option>
                        <option value="image" {{ old('media_type') === 'image' ? 'selected' : '' }}>📸 Foto / Imagen Exclusiva</option>
                        <option value="document" {{ old('media_type') === 'document' ? 'selected' : '' }}>📄 Descargable (Credencial, Diploma, PDF)</option>
                        <option value="news" {{ old('media_type') === 'news' ? 'selected' : '' }}>📰 Noticia / Comunicado Exclusivo</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="sort_order">Orden de Aparición</label>
                    <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', 1) }}">
                </div>
            </div>

            <div class="form-group">
                <label for="description">Descripción / Texto del Contenido</label>
                <textarea id="description" name="description" rows="4" placeholder="Escribe una descripción o el cuerpo de la noticia para tus suscriptores..." style="width: 100%; padding: 0.8rem 1rem; background: rgba(0, 0, 0, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--color-white); font-size: 1rem;">{{ old('description') }}</textarea>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem; padding: 1.25rem; background: rgba(0,0,0,0.3); border-radius: 10px; border: 1px solid var(--glass-border);">
                <div>
                    <label for="file">Subir Archivo Multimedia (Video, Foto o PDF)</label>
                    <input type="file" id="file" name="file" accept="video/*,image/*,.pdf,.zip" style="padding: 0.6rem;">
                    <small style="color: var(--color-gray); display: block; margin-top: 4px;">Puedes subir un archivo directo desde tu equipo (máx. 100 MB).</small>
                </div>

                <div>
                    <label for="external_url">O Enlace Externo (YouTube, Vimeo, Drive, etc.)</label>
                    <input type="url" id="external_url" name="external_url" value="{{ old('external_url') }}" placeholder="https://www.youtube.com/watch?v=...">
                    <small style="color: var(--color-gray); display: block; margin-top: 4px;">Si es un video de YouTube, se reproducirá integrado dentro del panel del socio.</small>
                </div>
            </div>

            <div class="form-group">
                <label for="thumbnail">Imagen de Portada / Miniatura (Opcional)</label>
                <input type="file" id="thumbnail" name="thumbnail" accept="image/*" style="padding: 0.6rem;">
                <small style="color: var(--color-gray); display: block; margin-top: 4px;">Útil para darle una portada personalizada a tus videos o documentos descargables.</small>
            </div>

            <!-- Selección de Suscripciones -->
            <div class="form-group" style="padding: 1.5rem; background: rgba(230, 32, 32, 0.05); border: 1px solid rgba(230, 32, 32, 0.25); border-radius: 10px;">
                <label style="color: var(--color-white); font-size: 1rem; font-weight: 700; margin-bottom: 0.25rem;">¿Qué suscripciones recibirán este contenido?</label>
                <p style="color: var(--color-gray); font-size: 0.85rem; margin-bottom: 1rem;">Marca los planes que tendrán acceso. Si no marcas ninguno, estará disponible para <strong>todas las suscripciones activas</strong>.</p>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem;">
                    @foreach($plans as $planKey => $planLabel)
                        <label style="display: flex; align-items: center; gap: 10px; padding: 0.75rem 1rem; background: rgba(0,0,0,0.45); border: 1px solid var(--glass-border); border-radius: 8px; cursor: pointer; color: var(--color-white); margin-bottom: 0;">
                            <input type="checkbox" name="allowed_plans[]" value="{{ $planKey }}" {{ is_array(old('allowed_plans')) && in_array($planKey, old('allowed_plans')) ? 'checked' : '' }} style="width: 18px; height: 18px; accent-color: var(--color-red);">
                            <span>{{ $planLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="form-group" style="display: flex; align-items: center; gap: 10px;">
                <input type="checkbox" id="is_active" name="is_active" value="1" checked style="width: 18px; height: 18px; accent-color: var(--color-red);">
                <label for="is_active" style="margin-bottom: 0; color: var(--color-white); cursor: pointer;">Publicar inmediatamente (visible en el panel de los suscriptores)</label>
            </div>

            <div class="form-group" style="display: flex; align-items: center; gap: 10px;">
                <input type="checkbox" id="send_email_on_create" name="send_email_on_create" value="1" checked style="width: 18px; height: 18px; accent-color: var(--color-red);">
                <label for="send_email_on_create" style="margin-bottom: 0; color: var(--color-white); cursor: pointer;">✉ Enviar automáticamente por correo a todos los suscriptores activos de las suscripciones seleccionadas</label>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
                <a href="{{ route('admin.subscription-media.index') }}" class="btn" style="background: transparent; border: 1px solid var(--glass-border); color: var(--color-gray); text-decoration: none;">Cancelar</a>
                <button type="submit" class="btn">Guardar Contenido Multimedia</button>
            </div>
        </form>
    </div>
</div>
@endsection
