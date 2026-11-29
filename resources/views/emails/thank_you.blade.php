<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Arial', sans-serif; line-height: 1.6; color: #f5f5f5; background-color: #0f0f11; padding: 20px; margin: 0; }
        .container { max-width: 640px; margin: 0 auto; background-color: #1a1a1d; padding: 32px; border: 1px solid #e62020; border-radius: 14px; }
        .header { text-align: center; margin-bottom: 28px; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 20px; }
        .badge-plan { display: inline-block; background-color: rgba(230, 32, 32, 0.15); border: 1px solid #e62020; color: #ff4d4d; font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 1.5px; padding: 5px 14px; border-radius: 999px; margin-bottom: 10px; }
        .header h1 { color: #ffffff; text-transform: uppercase; font-size: 26px; margin: 6px 0; letter-spacing: 0.5px; }
        .header h1 span { color: #e62020; }
        .content { font-size: 15px; color: #d1d5db; }
        .highlight { color: #ffffff; font-weight: bold; }
        .box { background-color: #121215; border: 1px solid rgba(255,255,255,0.08); border-radius: 10px; padding: 20px; margin: 22px 0; }
        .box-title { color: #ffffff; font-size: 16px; font-weight: bold; text-transform: uppercase; margin: 0 0 12px 0; border-left: 3px solid #e62020; padding-left: 10px; }
        .benefits-list { margin: 0; padding-left: 18px; color: #d1d5db; }
        .benefits-list li { margin-bottom: 8px; }
        .media-card { background-color: #18181c; border: 1px solid rgba(230, 32, 32, 0.3); border-radius: 10px; padding: 16px; margin-bottom: 14px; }
        .media-type { display: inline-block; background-color: #e62020; color: #ffffff; font-size: 11px; font-weight: bold; text-transform: uppercase; padding: 3px 8px; border-radius: 4px; margin-bottom: 6px; }
        .media-title { color: #ffffff; font-size: 17px; font-weight: bold; margin: 4px 0 6px 0; }
        .media-desc { color: #9ca3af; font-size: 14px; margin: 0 0 12px 0; white-space: pre-line; }
        .btn { display: inline-block; background-color: #e62020; color: #ffffff !important; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: bold; text-transform: uppercase; font-size: 14px; margin-top: 10px; }
        .btn-sm { display: inline-block; background-color: #e62020; color: #ffffff !important; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-weight: bold; text-transform: uppercase; font-size: 12px; }
        .footer { margin-top: 35px; text-align: center; font-size: 12px; color: #6b7280; border-top: 1px solid rgba(255,255,255,0.08); padding-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="badge-plan">{{ $data['plan'] ?? 'Club Oro' }}</div>
            @if(!empty($data['is_new_media_notification']))
                <h1>¡Nuevo Contenido Exclusivo en <span>Conejo Club</span>!</h1>
                <p style="color: #9ca3af; margin: 4px 0 0 0;">Hemos agregado nuevo material multimedia para tu suscripción.</p>
            @else
                <h1>¡Bienvenido a <span>{{ $data['plan'] ?? 'Club Oro' }}</span>!</h1>
                <p style="color: #9ca3af; margin: 4px 0 0 0;">Tu apoyo nos acerca cada vez más a la Fórmula 1.</p>
            @endif
        </div>
        
        <div class="content">
            <p>Hola <span class="highlight">{{ $data['name'] ?? 'Miembro Conejo Club' }}</span>,</p>

            @if(!empty($data['member_number']))
                <p style="background: rgba(234, 179, 8, 0.12); border: 1px solid rgba(234, 179, 8, 0.35); color: #facc15; padding: 10px 14px; border-radius: 8px; font-weight: bold; text-align: center;">
                    🏁 Tu Número Oficial de Socio Conejo Club: #{{ $data['member_number'] }}
                </p>
            @endif

            @if(!empty($data['is_new_media_notification']))
                <p>Como miembro activo de <span class="highlight">{{ $data['plan'] ?? 'Conejo Club' }}</span>, tienes acceso directo al nuevo contenido multimedia que acabamos de publicar para ti:</p>
            @else
                <p>Queremos agradecerte enormemente por unirte con tu membresía <span class="highlight">{{ $data['plan'] ?? 'Club Oro' }}</span>. Gracias a personas como tú, este gran proyecto sigue acelerando hacia la meta.</p>
            @endif

            <!-- Beneficios incluidos en la suscripción -->
            @if(!empty($benefits) && empty($data['is_new_media_notification']))
                <div class="box">
                    <div class="box-title">Beneficios incluidos en tu {{ $data['plan'] ?? 'Club Oro' }}</div>
                    <ul class="benefits-list">
                        @foreach($benefits as $benefit)
                            <li>{{ $benefit }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Diploma Oficial de Reconocimiento Personalizado -->
            @if(!empty($diploma) && (!empty($diploma['svg_url']) || !empty($diploma['pptx_url'])))
                <div class="box" style="border-color: #E1AB39; background-color: #16161a;">
                    <div class="box-title" style="border-left-color: #E1AB39;">📜 Tu Diploma Digital de Miembro Oficial Conejo Club</div>
                    <p style="font-size: 14px; color: #d1d5db; margin-top: 0;">
                        Hemos personalizado automáticamente tu <strong>Diploma Oficial de Reconocimiento</strong> otorgado a <strong style="color: #facc15;">{{ mb_strtoupper($data['name'] ?? 'Miembro Conejo Club') }}</strong>.
                    </p>
                    <p style="font-size: 13px; color: #9ca3af;">
                        Lo encontrarás adjunto en este correo y también puedes abrirlo o descargarlo directamente aquí:
                    </p>
                    <div style="margin-top: 12px;">
                        @if(!empty($diploma['pptx_url']))
                            <a href="{{ $diploma['pptx_url'] }}" target="_blank" class="btn-sm" style="background-color: #A27430; margin-right: 8px;">⬇ Descargar Diploma (.PPTX)</a>
                        @endif
                        @if(!empty($diploma['svg_url']))
                            <a href="{{ $diploma['svg_url'] }}" target="_blank" class="btn-sm" style="background-color: #262262; border: 1px solid #E1AB39;">📜 Ver Diploma en Alta Resolución</a>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Credencial Personalizada Club Elite -->
            @if(!empty($credential) && (!empty($credential['svg_url']) || !empty($credential['pptx_url']) || !empty($credential['png_url'])))
                <div class="box" style="border-color: #e62020; background-color: #16161a;">
                    <div class="box-title">🪪 Tu Credencial Oficial Club Elite Personalizada</div>
                    <p style="font-size: 14px; color: #d1d5db; margin-top: 0;">
                        Hemos generado automáticamente tu credencial oficial personalizada con tu nombre (<strong style="color: #fff;">{{ mb_strtoupper($data['name'] ?? 'Socio Elite') }}</strong>) y tu número oficial de socio (<strong style="color: #facc15;">#{{ $data['member_number'] ?? '0006' }}</strong>).
                    </p>
                    @if(!empty($credential['png_url']))
                        <div style="margin: 14px 0; text-align: center;">
                            <img src="{{ $credential['png_url'] }}" alt="Credencial Oficial Club Elite" style="max-width: 100%; border-radius: 10px; border: 1px solid rgba(255,255,255,0.15);">
                        </div>
                    @endif
                    <p style="font-size: 13px; color: #9ca3af;">
                        La encontrarás adjunta directamente en este correo lista para descargar e imprimir, y también disponible en los siguientes enlaces:
                    </p>
                    <div style="margin-top: 12px;">
                        @if(!empty($credential['png_url']))
                            <a href="{{ $credential['png_url'] }}" target="_blank" class="btn-sm" style="margin-right: 8px;">⬇ Descargar Imagen (.PNG)</a>
                        @endif
                        @if(!empty($credential['pptx_url']))
                            <a href="{{ $credential['pptx_url'] }}" target="_blank" class="btn-sm" style="margin-right: 8px;">⬇ Descargar Credencial (.PPTX)</a>
                        @endif
                        @if(!empty($credential['svg_url']))
                            <a href="{{ $credential['svg_url'] }}" target="_blank" class="btn-sm">🪪 Ver Credencial en Alta Resolución</a>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Contenido Multimedia asignado a la suscripción -->
            @if(isset($mediaItems) && $mediaItems->count() > 0)
                <div class="box">
                    <div class="box-title">Contenido Multimedia de tu Suscripción</div>
                    <p style="font-size: 13px; color: #9ca3af; margin-top: 0; margin-bottom: 14px;">
                        Accede o descarga directamente tu contenido exclusivo a continuación (los documentos e imágenes también se adjuntan en este correo):
                    </p>

                    @foreach($mediaItems as $media)
                        <div class="media-card">
                            <span class="media-type">
                                @if($media->media_type === 'video') 🎬 Video
                                @elseif($media->media_type === 'image') 📸 Foto Exclusiva
                                @elseif($media->media_type === 'document') 📄 Descargable / Credencial / Diploma
                                @else 📰 Noticia Exclusiva
                                @endif
                            </span>
                            <div class="media-title">{{ $media->title }}</div>
                            @if($media->description)
                                <p class="media-desc">{{ $media->description }}</p>
                            @endif

                            @if($media->media_type === 'image' && $media->file_path)
                                <div style="margin: 10px 0;">
                                    <img src="{{ asset('storage/' . $media->file_path) }}" alt="{{ $media->title }}" style="max-width: 100%; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1);">
                                </div>
                            @elseif($media->thumbnail_path)
                                <div style="margin: 10px 0;">
                                    <img src="{{ asset('storage/' . $media->thumbnail_path) }}" alt="{{ $media->title }}" style="max-width: 100%; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1);">
                                </div>
                            @endif

                            <div style="margin-top: 10px;">
                                @if($media->file_path)
                                    <a href="{{ asset('storage/' . $media->file_path) }}" target="_blank" class="btn-sm">
                                        @if($media->media_type === 'video') ▶ Ver Video
                                        @elseif($media->media_type === 'image') 📸 Ver / Descargar Imagen
                                        @else ⬇ Descargar Archivo
                                        @endif
                                    </a>
                                @endif

                                @if($media->external_url)
                                    <a href="{{ $media->external_url }}" target="_blank" class="btn-sm" style="margin-left: {{ $media->file_path ? '8px' : '0' }};">
                                        @if($media->media_type === 'video') ▶ Reproducir Video
                                        @else 🔗 Abrir Enlace Exclusivo
                                        @endif
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if(isset($data['claim_url']) && $data['claim_url'])
                <p>Tu pago fue registrado exitosamente. Para terminar de activar tu cuenta y entrar siempre a tu panel privado de miembro, haz clic en el siguiente botón:</p>
                <div style="text-align: center; margin: 24px 0;">
                    <a href="{{ $data['claim_url'] }}" class="btn">Crear mi Cuenta y Acceder al Panel</a>
                </div>
            @elseif(isset($data['is_subscription']) && $data['is_subscription'])
                <p>También puedes consultar todo tu contenido exclusivo en cualquier momento iniciando sesión en tu Panel Privado de Conejo Club:</p>
                <div style="text-align: center; margin: 24px 0;">
                    <a href="{{ url('/dashboard') }}" class="btn">Ir a mi Panel de Miembro</a>
                </div>
            @endif
            
            <p style="margin-top: 30px;">¡Vamos juntos a la Fórmula 1!</p>
            <p><strong>Cristian "Conejo" Cantú #88</strong></p>
        </div>
        
        <div class="footer">
            <p>Este correo fue enviado automáticamente a los miembros de Conejo Club.<br>Si tienes alguna duda, escríbenos a contacto@conejocantu.com</p>
        </div>
    </div>
</body>
</html>
