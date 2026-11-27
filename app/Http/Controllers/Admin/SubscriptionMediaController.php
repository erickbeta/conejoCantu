<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ThankYouMail;
use App\Models\Subscription;
use App\Models\SubscriptionMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class SubscriptionMediaController extends Controller
{
    public function index(Request $request)
    {
        $query = SubscriptionMedia::orderBy('sort_order', 'asc')->orderBy('created_at', 'desc');

        if ($request->filled('media_type')) {
            $query->where('media_type', $request->media_type);
        }

        $items = $query->get();

        // Filtrar por plan en memoria si se seleccionó un plan específico
        if ($request->filled('plan')) {
            $plan = $request->plan;
            $items = $items->filter(function (SubscriptionMedia $item) use ($plan) {
                return empty($item->allowed_plans) || in_array($plan, $item->allowed_plans, true);
            });
        }

        $plans = SubscriptionMedia::PLANS;

        return view('admin.subscription_media.index', compact('items', 'plans'));
    }

    public function create()
    {
        $plans = SubscriptionMedia::PLANS;
        return view('admin.subscription_media.create', compact('plans'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'media_type' => 'required|in:video,image,document,news',
            'file' => 'nullable|file|max:102400', // Hasta 100 MB para videos/archivos
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
            'external_url' => 'nullable|url|max:500',
            'allowed_plans' => 'nullable|array',
            'sort_order' => 'nullable|integer',
        ]);

        $media = new SubscriptionMedia();
        $media->title = $request->title;
        $media->description = $request->description;
        $media->media_type = $request->media_type;
        $media->external_url = $request->external_url;
        $media->allowed_plans = $request->filled('allowed_plans') ? array_values($request->allowed_plans) : null;
        $media->is_active = $request->has('is_active');
        $media->sort_order = (int) ($request->sort_order ?? 0);

        if ($request->hasFile('file')) {
            $media->file_path = $request->file('file')->store('subscription_media', 'public');
        }

        if ($request->hasFile('thumbnail')) {
            $media->thumbnail_path = $request->file('thumbnail')->store('subscription_media/thumbnails', 'public');
        }

        $media->save();

        $sentCount = 0;
        if ($media->is_active && $request->has('send_email_on_create')) {
            $sentCount = $this->notifySubscribers($media);
        }

        $msg = 'Contenido multimedia creado exitosamente.';
        if ($sentCount > 0) {
            $msg .= " Se envió por correo a {$sentCount} suscriptor(es) activo(s).";
        }

        return redirect()->route('admin.subscription-media.index')
            ->with('success', $msg);
    }

    public function edit(SubscriptionMedia $subscription_medium)
    {
        $media = $subscription_medium;
        $plans = SubscriptionMedia::PLANS;
        return view('admin.subscription_media.edit', compact('media', 'plans'));
    }

    public function update(Request $request, SubscriptionMedia $subscription_medium)
    {
        $media = $subscription_medium;

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'media_type' => 'required|in:video,image,document,news',
            'file' => 'nullable|file|max:102400',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
            'external_url' => 'nullable|url|max:500',
            'allowed_plans' => 'nullable|array',
            'sort_order' => 'nullable|integer',
        ]);

        $media->title = $request->title;
        $media->description = $request->description;
        $media->media_type = $request->media_type;
        $media->external_url = $request->external_url;
        $media->allowed_plans = $request->filled('allowed_plans') ? array_values($request->allowed_plans) : null;
        $media->is_active = $request->has('is_active');
        $media->sort_order = (int) ($request->sort_order ?? 0);

        if ($request->hasFile('file')) {
            if ($media->file_path && Storage::disk('public')->exists($media->file_path)) {
                Storage::disk('public')->delete($media->file_path);
            }
            $media->file_path = $request->file('file')->store('subscription_media', 'public');
        }

        if ($request->hasFile('thumbnail')) {
            if ($media->thumbnail_path && Storage::disk('public')->exists($media->thumbnail_path)) {
                Storage::disk('public')->delete($media->thumbnail_path);
            }
            $media->thumbnail_path = $request->file('thumbnail')->store('subscription_media/thumbnails', 'public');
        }

        $media->save();

        return redirect()->route('admin.subscription-media.index')
            ->with('success', 'Contenido multimedia actualizado exitosamente.');
    }

    public function sendEmail(SubscriptionMedia $subscription_medium)
    {
        $sentCount = $this->notifySubscribers($subscription_medium);

        if ($sentCount === 0) {
            return back()->with('error', 'No se encontraron suscriptores activos con correo registrado para los planes de este contenido.');
        }

        return back()->with('success', "¡Contenido '{$subscription_medium->title}' enviado por correo a {$sentCount} suscriptor(es) activo(s)!");
    }

    public function destroy(SubscriptionMedia $subscription_medium)
    {
        $media = $subscription_medium;

        if ($media->file_path && Storage::disk('public')->exists($media->file_path)) {
            Storage::disk('public')->delete($media->file_path);
        }
        if ($media->thumbnail_path && Storage::disk('public')->exists($media->thumbnail_path)) {
            Storage::disk('public')->delete($media->thumbnail_path);
        }

        $media->delete();

        return redirect()->route('admin.subscription-media.index')
            ->with('success', 'Contenido multimedia eliminado.');
    }

    /**
     * Send this multimedia item by email to all active subscribers of the matching subscription plans.
     */
    protected function notifySubscribers(SubscriptionMedia $media): int
    {
        $activeSubscriptions = Subscription::with('user')
            ->where('status', 'active')
            ->get();

        $sentEmails = [];
        $sentCount = 0;

        foreach ($activeSubscriptions as $sub) {
            if (! $media->isVisibleForPlan($sub->plan_name)) {
                continue;
            }

            $email = $sub->user?->email ?? $sub->payer_email;
            if (! $email || in_array(strtolower($email), $sentEmails, true)) {
                continue;
            }

            $recipientName = $sub->user?->name ?? 'Miembro Conejo Club';
            $memberNumber = $sub->formatted_member_number ?? $sub->user?->formatted_member_number;

            try {
                Mail::to($email)->send(new ThankYouMail([
                    'subject' => '🎬 Nuevo contenido exclusivo en tu ' . $sub->plan_name . ': ' . $media->title,
                    'name' => $recipientName,
                    'plan' => $sub->plan_name,
                    'member_number' => $memberNumber,
                    'is_subscription' => true,
                    'is_new_media_notification' => true,
                    'media_items' => [$media],
                    'claim_url' => ! $sub->user_id && $sub->claim_token
                        ? route('register', ['payment_token' => $sub->claim_token])
                        : null,
                ]));

                $sentEmails[] = strtolower($email);
                $sentCount++;
            } catch (\Throwable $e) {
                Log::error("Error enviando multimedia #{$media->id} a {$email}: " . $e->getMessage());
            }
        }

        return $sentCount;
    }
}
