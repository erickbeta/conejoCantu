<x-app-layout>
    <x-slot name="header">
        <h2 class="font-racing uppercase text-3xl tracking-widest text-white leading-tight">
            Panel Exclusivo <span class="text-brand-red">Conejo Club</span>
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
            
            @if(session('success'))
                <div class="p-4 rounded-xl bg-green-500/10 border border-green-500/40 text-green-400 font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 rounded-xl bg-brand-red/10 border border-brand-red/40 text-red-400 font-medium">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Bienvenida -->
            <div class="glass-panel p-6 border-l-4 border-brand-red flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h3 class="text-xl font-bold text-white mb-2">¡Hola, {{ Auth::user()->name }}!</h3>
                    <p class="text-gray-400">Bienvenido a tu espacio privado. Aquí encontrarás todo el contenido exclusivo dependiendo de tu nivel de membresía en el Conejo Club.</p>
                </div>
                @if(Auth::user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="bg-brand-red hover:bg-brand-red-hover text-white px-6 py-3 font-racing uppercase tracking-wider text-lg transition-all duration-300 hover:scale-105 rounded-lg shadow-[0_0_20px_rgba(230,32,32,0.4)] text-center shrink-0">
                        ⚙ Ir al Panel de Administración
                    </a>
                @endif
            </div>

            <!-- Verificación de Suscripción -->
            @php
                $user = Auth::user();
                $hasActiveSubscription = $user->hasActiveSubscription(); 
                $userPlan = $user->isAdmin()
                    ? 'Administrador (Acceso Total)'
                    : ($hasActiveSubscription && $user->subscription ? $user->subscription->plan_name : 'Ninguno');
            @endphp

            @if(!$hasActiveSubscription)
                <!-- Pantalla Bloqueada (No Suscrito) -->
                <div class="glass-panel p-12 text-center relative overflow-hidden group">
                    <div class="absolute inset-0 bg-brand-red/5 z-0"></div>
                    
                    <div class="relative z-10 flex flex-col items-center">
                        <div class="w-20 h-20 rounded-full bg-brand-dark border-2 border-brand-red/50 flex items-center justify-center mb-6 shadow-[0_0_30px_rgba(230,32,32,0.3)]">
                            <svg class="w-10 h-10 text-brand-red" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                        </div>
                        
                        <h3 class="text-3xl font-racing uppercase text-white mb-4">Contenido Bloqueado</h3>
                        <p class="text-gray-400 max-w-lg mx-auto mb-8">Para acceder a videos exclusivos, detrás de escena de las carreras, y beneficios del equipo, necesitas una membresía activa del Conejo Club.</p>
                        
                        <a href="/#suscripciones" class="bg-brand-red hover:bg-brand-red-hover text-white px-8 py-3 font-racing uppercase tracking-wider text-xl transition-all duration-300 hover:scale-105 rounded-lg shadow-[0_0_20px_rgba(230,32,32,0.4)]">
                            Ver Planes de Suscripción
                        </a>

                        <!-- Recuperación manual de pago -->
                        <div class="mt-10 pt-8 border-t border-white/10 w-full max-w-md">
                            <p class="text-sm text-gray-300 font-semibold mb-1">¿Ya realizaste tu pago y cerraste la ventana?</p>
                            <p class="text-xs text-gray-400 mb-4">Ingresa tu número de operación/comprobante de Mercado Pago o el correo con el que pagaste para vincular tu membresía:</p>
                            <form action="{{ route('payment.claim') }}" method="POST" class="flex flex-col sm:flex-row gap-2">
                                @csrf
                                <input type="text" name="reference" required placeholder="Ej. 1234567890 o correo@ejemplo.com" class="flex-grow bg-brand-black/80 border border-white/20 rounded-lg px-4 py-2 text-sm text-white placeholder-gray-500 focus:border-brand-red focus:outline-none">
                                <button type="submit" class="bg-white/10 hover:bg-brand-red text-white font-racing uppercase tracking-wider px-5 py-2 rounded-lg transition-colors text-base shrink-0">
                                    Vincular Pago
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                <!-- Pantalla Desbloqueada (Contenido Premium) -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Tarjeta de Membresía Actual -->
                    <div class="glass-panel p-6 bg-gradient-to-br from-brand-dark to-black border-yellow-500/30 flex flex-col justify-between">
                        <div>
                            <div class="text-sm text-gray-400 uppercase tracking-widest mb-1">Tu Membresía</div>
                            <div class="text-3xl font-racing text-yellow-500 uppercase">{{ $userPlan }}</div>
                            <div class="mt-2 text-xs text-gray-400">
                                Socio #{{ $user->formatted_member_number ?? ($user->isAdmin() ? '0088' : '0006') }}
                            </div>
                        </div>
                        <div class="mt-4 text-sm text-gray-300">
                            Estado: <span class="text-green-400 font-bold">Activa</span>
                        </div>
                    </div>

                    <div class="glass-panel p-6 md:col-span-2 flex flex-col justify-center">
                        <h4 class="text-2xl font-racing text-white uppercase tracking-wide mb-2">Tu Contenido Exclusivo</h4>
                        <p class="text-sm text-gray-400">
                            Aquí tienes acceso directo a tu diploma oficial personalizado, videos, galería de fotos, documentos descargables y noticias exclusivas incluidas en tu nivel de suscripción <strong class="text-white">{{ $userPlan }}</strong>.
                        </p>
                    </div>
                </div>

                @if(!empty($diploma) && !empty($diploma['svg_url']))
                    @php
                        $dipMemberNumber = $user->formatted_member_number ?? ($user->isAdmin() ? '0088' : '0006');
                    @endphp
                    <div class="glass-panel p-6 md:p-8 border border-yellow-500/40">
                        <div class="flex flex-col lg:flex-row items-center gap-8">
                            <div class="w-full lg:w-3/5">
                                <div class="rounded-xl overflow-hidden border border-yellow-500/30 shadow-2xl bg-[#262262]">
                                    <img id="member-diploma-img" src="{{ $diploma['svg_url'] }}?v={{ time() }}" alt="Diploma Oficial Conejo Club" class="w-full h-auto block" crossorigin="anonymous">
                                </div>
                            </div>
                            <div class="w-full lg:w-2/5 flex flex-col justify-center space-y-4">
                                <div class="inline-block w-fit px-3 py-1 bg-yellow-500/20 border border-yellow-500 text-yellow-400 text-xs font-bold uppercase tracking-widest rounded-full">
                                    Reconocimiento Oficial Personalizado
                                </div>
                                <h3 class="text-3xl font-racing uppercase text-white tracking-wide">
                                    Diploma <span class="text-yellow-400">Conejo Club</span>
                                </h3>
                                <p class="text-sm text-gray-300 leading-relaxed">
                                    Tu diploma oficial de miembro otorgado a <strong class="text-white">{{ $user->name }}</strong> ha sido generado automáticamente con tu nombre y está listo para descargar o imprimir.
                                </p>
                                <div class="flex flex-col sm:flex-row lg:flex-col gap-3 pt-2">
                                    <button type="button" onclick="downloadDiplomaPng('{{ $dipMemberNumber }}')" class="w-full bg-yellow-500 hover:bg-yellow-400 text-black font-racing uppercase tracking-wider text-lg py-3 px-6 rounded-xl transition-all shadow-[0_0_20px_rgba(234,179,8,0.35)] text-center cursor-pointer">
                                        ⬇ Descargar Diploma en Imagen (PNG)
                                    </button>
                                    <button type="button" onclick="printDiploma()" class="w-full bg-white/10 hover:bg-white/20 border border-white/20 text-white font-racing uppercase tracking-wider text-lg py-2.5 px-6 rounded-xl transition-all text-center cursor-pointer">
                                        🖨 Imprimir Diploma Ahora
                                    </button>
                                    @if(!empty($diploma['pptx_url']))
                                        <a href="{{ $diploma['pptx_url'] }}" download="Diploma-Conejo-Club-{{ $dipMemberNumber }}.pptx" class="w-full bg-transparent hover:bg-white/5 border border-white/15 text-gray-300 font-racing uppercase tracking-wider text-base py-2.5 px-6 rounded-xl transition-all text-center block">
                                            ⬇ Descargar Documento Editable (.PPTX)
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <script>
                        function downloadDiplomaPng(memberNumber) {
                            const img = document.getElementById('member-diploma-img');
                            if (!img) return;
                            const canvas = document.createElement('canvas');
                            canvas.width = 1415;
                            canvas.height = 1000;
                            const ctx = canvas.getContext('2d');
                            const tempImg = new Image();
                            tempImg.crossOrigin = 'anonymous';
                            tempImg.onload = function () {
                                ctx.drawImage(tempImg, 0, 0, 1415, 1000);
                                const link = document.createElement('a');
                                link.download = 'Diploma-Conejo-Club-' + memberNumber + '.png';
                                link.href = canvas.toDataURL('image/png');
                                link.click();
                            };
                            tempImg.src = img.src;
                        }

                        function printDiploma() {
                            const img = document.getElementById('member-diploma-img');
                            if (!img) return;
                            const win = window.open('', '_blank');
                            win.document.write('<html><head><title>Imprimir Diploma Conejo Club</title><style>body{margin:0;display:flex;justify-content:center;align-items:center;min-height:100vh;background:#262262;}img{max-width:100%;height:auto;}</style></head><body><img src="' + img.src + '" onload="window.print();"/></body></html>');
                            win.document.close();
                        }
                    </script>
                @endif

                @if(!empty($credential) && !empty($credential['svg_url']))
                    @php
                        $credMemberNumber = $user->formatted_member_number ?? ($user->isAdmin() ? '0088' : '0006');
                    @endphp
                    <div class="glass-panel p-6 md:p-8 border border-brand-red/50">
                        <div class="flex flex-col lg:flex-row items-center gap-8">
                            <div class="w-full lg:w-3/5">
                                <div class="rounded-xl overflow-hidden border border-white/15 shadow-2xl bg-black">
                                    <img id="elite-credential-img" src="{{ $credential['svg_url'] }}?v={{ time() }}" alt="Credencial Oficial Club Elite" class="w-full h-auto block" crossorigin="anonymous">
                                </div>
                            </div>
                            <div class="w-full lg:w-2/5 flex flex-col justify-center space-y-4">
                                <div class="inline-block w-fit px-3 py-1 bg-brand-red/20 border border-brand-red text-brand-red text-xs font-bold uppercase tracking-widest rounded-full">
                                    Credencial Oficial Personalizada
                                </div>
                                <h3 class="text-3xl font-racing uppercase text-white tracking-wide">
                                    Credencial <span class="text-brand-red">Club Elite</span>
                                </h3>
                                <p class="text-sm text-gray-300 leading-relaxed">
                                    Tu credencial oficial de miembro <strong class="text-white">{{ $user->name }}</strong> (<strong class="text-yellow-400">Socio #{{ $credMemberNumber }}</strong>) ha sido generada automáticamente y está lista para que la descargues o la imprimas.
                                </p>
                                <div class="flex flex-col sm:flex-row lg:flex-col gap-3 pt-2">
                                    <button type="button" onclick="downloadCredentialPng('{{ $credMemberNumber }}')" class="w-full bg-brand-red hover:bg-red-700 text-white font-racing uppercase tracking-wider text-lg py-3 px-6 rounded-xl transition-all shadow-[0_0_20px_rgba(230,32,32,0.4)] text-center cursor-pointer">
                                        ⬇ Descargar Imagen Lista para Imprimir (PNG)
                                    </button>
                                    <button type="button" onclick="printCredential()" class="w-full bg-white/10 hover:bg-white/20 border border-white/20 text-white font-racing uppercase tracking-wider text-lg py-2.5 px-6 rounded-xl transition-all text-center cursor-pointer">
                                        🖨 Imprimir Credencial Ahora
                                    </button>
                                    @if(!empty($credential['pptx_url']))
                                        <a href="{{ $credential['pptx_url'] }}" download="Credencial-Club-Elite-{{ $credMemberNumber }}.pptx" class="w-full bg-transparent hover:bg-white/5 border border-white/15 text-gray-300 font-racing uppercase tracking-wider text-base py-2.5 px-6 rounded-xl transition-all text-center block">
                                            ⬇ Descargar Documento Editable (.PPTX)
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <script>
                        function downloadCredentialPng(memberNumber) {
                            const img = document.getElementById('elite-credential-img');
                            if (!img) return;
                            const canvas = document.createElement('canvas');
                            canvas.width = 1400;
                            canvas.height = 800;
                            const ctx = canvas.getContext('2d');
                            const tempImg = new Image();
                            tempImg.crossOrigin = 'anonymous';
                            tempImg.onload = function () {
                                ctx.drawImage(tempImg, 0, 0, 1400, 800);
                                const link = document.createElement('a');
                                link.download = 'Credencial-Club-Elite-' + memberNumber + '.png';
                                link.href = canvas.toDataURL('image/png');
                                link.click();
                            };
                            tempImg.src = img.src;
                        }

                        function printCredential() {
                            const img = document.getElementById('elite-credential-img');
                            if (!img) return;
                            const win = window.open('', '_blank');
                            win.document.write('<html><head><title>Imprimir Credencial Club Elite</title><style>body{margin:0;display:flex;justify-content:center;align-items:center;min-height:100vh;background:#000;}img{max-width:100%;height:auto;}</style></head><body><img src="' + img.src + '" onload="window.print();"/></body></html>');
                            win.document.close();
                        }
                    </script>
                @endif

                @if(isset($mediaItems) && $mediaItems->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach($mediaItems as $media)
                            <div class="glass-panel overflow-hidden flex flex-col justify-between border border-white/10 hover:border-brand-red/50 transition-all duration-300">
                                <div>
                                    <!-- Media Render -->
                                    @if($media->media_type === 'video')
                                        @if($media->youtube_embed_url)
                                            <div class="aspect-video w-full bg-black">
                                                <iframe src="{{ $media->youtube_embed_url }}" class="w-full h-full" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                            </div>
                                        @elseif($media->file_path)
                                            <div class="aspect-video w-full bg-black">
                                                <video controls class="w-full h-full object-cover" @if($media->thumbnail_path) poster="{{ asset('storage/' . $media->thumbnail_path) }}" @endif>
                                                    <source src="{{ asset('storage/' . $media->file_path) }}">
                                                    Tu navegador no soporta la reproducción de video.
                                                </video>
                                            </div>
                                        @elseif($media->thumbnail_path)
                                            <img src="{{ asset('storage/' . $media->thumbnail_path) }}" alt="{{ $media->title }}" class="w-full h-48 object-cover">
                                        @endif
                                    @elseif($media->media_type === 'image')
                                        @if($media->file_path)
                                            <a href="{{ asset('storage/' . $media->file_path) }}" target="_blank" class="block overflow-hidden">
                                                <img src="{{ asset('storage/' . $media->file_path) }}" alt="{{ $media->title }}" class="w-full h-56 object-cover hover:scale-105 transition-transform duration-500">
                                            </a>
                                        @elseif($media->thumbnail_path)
                                            <img src="{{ asset('storage/' . $media->thumbnail_path) }}" alt="{{ $media->title }}" class="w-full h-56 object-cover">
                                        @endif
                                    @else
                                        @if($media->thumbnail_path)
                                            <img src="{{ asset('storage/' . $media->thumbnail_path) }}" alt="{{ $media->title }}" class="w-full h-48 object-cover">
                                        @endif
                                    @endif

                                    <div class="p-6">
                                        <div class="flex flex-wrap items-center gap-2 mb-3">
                                            <span class="px-2.5 py-1 bg-brand-red text-white text-xs font-bold uppercase tracking-wider rounded">
                                                @if($media->media_type === 'video') 🎬 Video
                                                @elseif($media->media_type === 'image') 📸 Foto
                                                @elseif($media->media_type === 'document') 📄 Descargable
                                                @else 📰 Noticia
                                                @endif
                                            </span>
                                            @if(empty($media->allowed_plans))
                                                <span class="px-2.5 py-1 bg-white/10 text-gray-300 text-xs rounded">Conejo Club</span>
                                            @else
                                                @foreach($media->allowed_plans as $pKey)
                                                    <span class="px-2.5 py-1 bg-yellow-500/20 text-yellow-400 text-xs font-semibold rounded">{{ $pKey }}</span>
                                                @endforeach
                                            @endif
                                        </div>

                                        <h4 class="text-2xl font-racing text-white uppercase tracking-wide mb-2">{{ $media->title }}</h4>
                                        @if($media->description)
                                            <p class="text-sm text-gray-300 whitespace-pre-line leading-relaxed">{{ $media->description }}</p>
                                        @endif
                                    </div>
                                </div>

                                @if($media->file_path && in_array($media->media_type, ['document', 'image']))
                                    <div class="px-6 pb-6 pt-2">
                                        <a href="{{ asset('storage/' . $media->file_path) }}" download class="block text-center w-full bg-brand-red hover:bg-red-700 text-white font-racing uppercase tracking-wider text-lg py-2.5 rounded-lg transition-colors">
                                            Descargar Archivo
                                        </a>
                                    </div>
                                @elseif($media->external_url && !$media->youtube_embed_url)
                                    <div class="px-6 pb-6 pt-2">
                                        <a href="{{ $media->external_url }}" target="_blank" rel="noopener" class="block text-center w-full bg-brand-red hover:bg-red-700 text-white font-racing uppercase tracking-wider text-lg py-2.5 rounded-lg transition-colors">
                                            Abrir Contenido
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="glass-panel p-10 text-center">
                        <p class="text-gray-400">Próximamente encontrarás nuevo contenido multimedia exclusivo para tu membresía.</p>
                    </div>
                @endif
            @endif
            
        </div>
    </div>
</x-app-layout>
