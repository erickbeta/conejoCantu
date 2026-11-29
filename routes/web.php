<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\BiographyController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Admin\BirthdayController;
use App\Http\Controllers\Admin\FeaturedRaceController;
use App\Http\Controllers\ProfileController;

use App\Models\Biography;
use App\Models\Content;
use App\Models\Partner;

// Vista Pública (Landing Page)
Route::get('/', function (\Illuminate\Http\Request $request) {
    $biography = Biography::where('is_active', true)->first();
    $sections = \App\Models\Content::orderBy('sort_order', 'asc')->get();
    $partners = \App\Models\Partner::where('is_active', true)->orderBy('sort_order')->get();
    $settings = \App\Models\Setting::all()->keyBy('key');
    $merches = \App\Models\Merch::where('is_active', true)->orderBy('sort_order')->get();
    $featuredRace = \App\Models\FeaturedRace::first();

    $unclaimedSubscription = null;
    if (! auth()->check()) {
        $claimToken = session('claim_subscription_token')
            ?? $request->cookie('claim_subscription_token')
            ?? session('pending_subscription_token');
        if ($claimToken) {
            $unclaimedSubscription = \App\Models\Subscription::where('claim_token', $claimToken)
                ->whereNull('user_id')
                ->where('status', 'active')
                ->first();
        }
    }

    return view('welcome', compact('biography', 'sections', 'partners', 'settings', 'merches', 'featuredRace', 'unclaimedSubscription'));
});

// Checkout de Carrito y Retorno de Pago de Merch (Mercado Pago)
Route::post('/merch/cart/checkout', [\App\Http\Controllers\MerchCheckoutController::class, 'checkoutCart'])->name('merch.cart.checkout');
Route::post('/merch/{merch}/checkout', [\App\Http\Controllers\MerchCheckoutController::class, 'checkout'])->name('merch.checkout');
Route::get('/merch/payment/callback', [\App\Http\Controllers\MerchCheckoutController::class, 'handleCallback'])->name('merch.callback');

// Rutas de Ayuda/Técnicas
Route::get('/crear-symlink', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('storage:link');
        return "¡Enlace simbólico creado con éxito! Ya deberían verse las imágenes.";
    } catch (\Exception $e) {
        return "Error al crear el enlace: " . $e->getMessage();
    }
});

// Rutas Legales
Route::view('/aviso-de-privacidad', 'legal.aviso-privacidad')->name('legal.privacidad');
Route::view('/terminos-y-condiciones', 'legal.terminos')->name('legal.terminos');

// Rutas de Administración
Route::prefix('admin')->name('admin.')->group(function () {
    // Autenticación
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware('guest');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

    // Panel de Control (Protegido)
    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        
        // Biografía
        Route::get('/biography', [BiographyController::class, 'edit'])->name('biography.edit');
        Route::post('/biography', [BiographyController::class, 'update'])->name('biography.update');

        // Carrera Destacada
        Route::get('/featured-race', [FeaturedRaceController::class, 'edit'])->name('featured-race.edit');
        Route::post('/featured-race', [FeaturedRaceController::class, 'update'])->name('featured-race.update');

        // Contenido (Noticias/Posts)
        Route::resource('/content', ContentController::class)->except(['show']);

        // Aliados / Socios
        Route::resource('/partners', PartnerController::class)->except(['show']);
        
        // Cumpleaños
        Route::get('/birthdays', [BirthdayController::class, 'index'])->name('birthdays.index');

        // Suscriptores
        Route::get('/subscribers', [\App\Http\Controllers\Admin\SubscriberController::class, 'index'])->name('subscribers.index');
        Route::get('/subscribers/{subscription}/credential', [\App\Http\Controllers\Admin\SubscriberController::class, 'downloadCredential'])->name('subscribers.credential');
        Route::get('/subscribers/{subscription}/diploma', [\App\Http\Controllers\Admin\SubscriberController::class, 'downloadDiploma'])->name('subscribers.diploma');
        Route::patch('/subscribers/{subscription}/status', [\App\Http\Controllers\Admin\SubscriberController::class, 'updateStatus'])->name('subscribers.update-status');
        Route::delete('/subscribers/{subscription}', [\App\Http\Controllers\Admin\SubscriberController::class, 'destroy'])->name('subscribers.destroy');

        // Contenido Multimedia por Suscripción
        Route::post('/subscription-media/{subscription_medium}/send-email', [\App\Http\Controllers\Admin\SubscriptionMediaController::class, 'sendEmail'])->name('subscription-media.send-email');
        Route::resource('/subscription-media', \App\Http\Controllers\Admin\SubscriptionMediaController::class)->except(['show']);
        
        // Rutas de Configuración del Sistema
        Route::get('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');

        // Rutas de Merch y Pedidos/Envíos de Merch
        Route::patch('/merch/{merch}/toggle-sold-out', [\App\Http\Controllers\Admin\MerchController::class, 'toggleSoldOut'])->name('merch.toggle-sold-out');
        Route::resource('/merch', \App\Http\Controllers\Admin\MerchController::class)->except(['show']);
        Route::get('/merch-orders', [\App\Http\Controllers\Admin\MerchOrderController::class, 'index'])->name('merch-orders.index');
        Route::patch('/merch-orders/{order}/shipping', [\App\Http\Controllers\Admin\MerchOrderController::class, 'updateShipping'])->name('merch-orders.update-shipping');
        Route::delete('/merch-orders/{order}', [\App\Http\Controllers\Admin\MerchOrderController::class, 'destroy'])->name('merch-orders.destroy');

        // Rutas de Contacto
        Route::resource('/contacts', \App\Http\Controllers\Admin\ContactMessageController::class)->only(['index', 'show', 'destroy']);
        
        // Botón de Test de Email (simula envío con beneficios, multimedia y la Credencial Elite personalizada)
        Route::post('/test-email', function () {
            try {
                \Illuminate\Support\Facades\Mail::to('contacto@conejocantu.com')->send(new \App\Mail\ThankYouMail([
                    'name' => 'Piloto de Pruebas',
                    'plan' => 'Club Oro',
                    'member_number' => '0006',
                    'is_subscription' => true,
                    'include_credential' => true,
                ]));
                return back()->with('success', '¡Correo de prueba (con beneficios, multimedia y Credencial Elite personalizada #0006) enviado con éxito a contacto@conejocantu.com!');
            } catch (\Exception $e) {
                return back()->with('error', 'Error al enviar: ' . $e->getMessage());
            }
        })->name('test.email');

        // Limpiar caché de configuración (útil tras editar .env en producción)
        Route::post('/clear-cache', function () {
            try {
                \Illuminate\Support\Facades\Artisan::call('config:clear');
                \Illuminate\Support\Facades\Artisan::call('cache:clear');
                return back()->with('success', '¡Caché de configuración y sistema limpiada correctamente!');
            } catch (\Exception $e) {
                return back()->with('error', 'Error al limpiar caché: ' . $e->getMessage());
            }
        })->name('clear.cache');
    });
});

Route::post('/contacto', [\App\Http\Controllers\ContactController::class, 'store'])->name('contacto.store');

// --- BREEZE USER ROUTES ---

Route::get('/dashboard', function () {
    $user = auth()->user();
    $mediaItems = collect();
    $credential = null;
    $diploma = null;

    if ($user && $user->hasActiveSubscription()) {
        $planName = $user->subscription?->plan_name;
        $isAdmin = $user->isAdmin();
        $memberNum = $user->formatted_member_number ?? ($isAdmin ? '0088' : '0006');

        $mediaItems = \App\Models\SubscriptionMedia::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('created_at', 'desc')
            ->get()
            ->filter(fn (\App\Models\SubscriptionMedia $item) => $item->isVisibleForPlan($planName, $isAdmin));

        $diploma = (new \App\Services\DiplomaGeneratorService())->generate($user->name, $memberNum);

        if ($isAdmin || \App\Services\CredentialGeneratorService::isElitePlan($planName)) {
            $credential = (new \App\Services\CredentialGeneratorService())->generate(
                $user->name,
                $memberNum,
                'CLUB  ELITE'
            );
        }
    }

    return view('dashboard', compact('mediaItems', 'credential', 'diploma'));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Suscripciones y Retorno de Pago (Públicas para permitir pagar y luego crear cuenta)
Route::get('/subscribe/{plan}', [\App\Http\Controllers\SubscriptionController::class, 'subscribe'])->name('subscribe');
Route::get('/payment/callback', [\App\Http\Controllers\SubscriptionController::class, 'handleCallback'])->name('payment.callback');
Route::post('/payment/claim', [\App\Http\Controllers\SubscriptionController::class, 'claimPayment'])->middleware('auth')->name('payment.claim');

// Webhook de Mercado Pago
Route::post('/webhooks/mercadopago', [\App\Http\Controllers\WebhookController::class, 'handleWebhook'])->name('webhook.mp');

// Aportación a la medida (Pública)
Route::post('/donate', [\App\Http\Controllers\SubscriptionController::class, 'donate'])->name('donate');
Route::post('/donate/recurring', [\App\Http\Controllers\SubscriptionController::class, 'donateRecurring'])->name('donate.recurring');

require __DIR__.'/auth.php';
