@extends('admin.layout')

@section('title', 'Editar Contenido Multimedia')

@section('content')
<header class="admin-header">
    <a href="{{ route('admin.dashboard') }}" class="brand">CANTÚ<span>88</span></a>
    
    <div class="user-menu">
        <a href="{{ route('admin.subscription-media.index') }}" style="color: var(--color-white); text-decoration: none;">&larr; Volver a Multimedia</a>
    </div>
</header>

<div class="container" style="max-width: 850px;">
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">Editar Contenido Multimedia</h1>
        <p style="color: var(--color-gray);">Modifica los archivos, enlaces o qué suscripciones tienen acceso a este contenido.</p>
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
        <form action="{{ route('admin.subscription-media.update', $media) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="title">Título del Contenido *</label>
                <input type="text" id="title" name="title" value="{{ old('title', $media->title) }}" required>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.25rem;">
                <div class="form-group">
                    <label for="media_type">Tipo de Multimedia *</label>
                    <select id="media_type" name="media_type" required style="width: 100%; padding: 0.8rem 1rem; background: rgba(0, 0, 0, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--color-white); font-size: 1rem;">
                        <option value="video" {{ old('media_type', $media->media_type) === 'video' ? 'selected' : '' }}>🎬 Video (Archivo MP4 o Link YouTube/Vimeo)</option>
                        <option value="image" {{ old('media_type', $media->media_type) === 'image' ? 'selected' : '' }}>📸 Foto / Imagen Exclusiva</option>
                        <option value="document" {{ old('media_type', $media->media_type) === 'document' ? 'selected' : '' }}>📄 Descargable (Credencial, Diploma, PDF)</option>
                        <option value="news" {{ old('media_type', $media->media_type) === 'news' ? 'selected' : '' }}>📰 Noticia / Comunicado Exclusivo</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="sort_order">Orden de Aparición</label>
                    <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $media->sort_order) }}">
                </div>
            </div>

            <div class="form-group">
                <label for="description">Descripción / Texto del Contenido</label>
                <textarea id="description" name="description" rows="4" style="width: 100%; padding: 0.8rem 1rem; background: rgba(0, 0, 0, 0.5); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--color-white); font-size: 1rem;">{{ old('description', $media->description) }}</textarea>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem; padding: 1.25rem; background: rgba(0,0,0,0.3); border-radius: 10px; border: 1px solid var(--glass-border);">
                <div>
                    <label for="file">Reemplazar Archivo Multimedia</label>
                    @if($media->file_path)
                        <div style="margin-bottom: 0.5rem; font-size: 0.85rem; color: #4ade80;">
                            ✓ Archivo actual: <a href="{{ asset('storage/' . $media->file_path) }}" target="_blank" style="color: var(--color-white); text-decoration: underline;">Ver archivo</a>
                        </div>
                    @endif
                    <input type="file" id="file" name="file" accept="video/*,image/*,.pdf,.zip" style="padding: 0.6rem;">
                </div>

                <div>
                    <label for="external_url">Enlace Externo (YouTube, Vimeo, Drive, etc.)</label>
                    <input type="url" id="external_url" name="external_url" value="{{ old('external_url', $media->external_url) }}" placeholder="https://www.youtube.com/watch?v=...">
                </div>
            </div>

            <div class="form-group">
                <label for="thumbnail">Imagen de Portada / Miniatura (Opcional)</label>
                @if($media->thumbnail_path)
                    <div style="margin-bottom: 0.5rem;">
                        <img src="{{ asset('storage/' . $media->thumbnail_path) }}" alt="" style="height: 60px; border-radius: 6px;">
                    </div>
                @endif
                <input type="file" id="thumbnail" name="thumbnail" accept="image/*" style="padding: 0.6rem;">
            </div>

            <!-- Selección de Suscripciones -->
            @php
                $selectedPlans = old('allowed_plans', $media->allowed_plans ?? []);
            @endphp
            <div class="form-group" style="padding: 1.5rem; background: rgba(230, 32, 32, 0.05); border: 1px solid rgba(230, 32, 32, 0.25); border-radius: 10px;">
                <label style="color: var(--color-white); font-size: 1rem; font-weight: 700; margin-bottom: 0.25rem;">¿Qué suscripciones recibirán este contenido?</label>
                <p style="color: var(--color-gray); font-size: 0.85rem; margin-bottom: 1rem;">Marca los planes que tendrán acceso. Si no marcas ninguno, estará disponible para <strong>todas las suscripciones activas</strong>.</p>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem;">
                    @foreach($plans as $planKey => $planLabel)
                        <label style="display: flex; align-items: center; gap: 10px; padding: 0.75rem 1rem; background: rgba(0,0,0,0.45); border: 1px solid var(--glass-border); border-radius: 8px; cursor: pointer; color: var(--color-white); margin-bottom: 0;">
                            <input type="checkbox" name="allowed_plans[]" value="{{ $planKey }}" {{ is_array($selectedPlans) && in_array($planKey, $selectedPlans) ? 'checked' : '' }} style="width: 18px; height: 18px; accent-color: var(--color-red);">
                            <span>{{ $planLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="form-group" style="display: flex; align-items: center; gap: 10px;">
                <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $media->is_active) ? 'checked' : '' }} style="width: 18px; height: 18px; accent-color: var(--color-red);">
                <label for="is_active" style="margin-bottom: 0; color: var(--color-white); cursor: pointer;">Contenido visible para los suscriptores</label>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
                <a href="{{ route('admin.subscription-media.index') }}" class="btn" style="background: transparent; border: 1px solid var(--glass-border); color: var(--color-gray); text-decoration: none;">Cancelar</a>
                <button type="submit" class="btn">Actualizar Contenido</button>
            </div>
        </form>
    </div>
</div>
@endsection
