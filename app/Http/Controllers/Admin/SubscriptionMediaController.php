<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionMedia;
use Illuminate\Http\Request;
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

        return redirect()->route('admin.subscription-media.index')
            ->with('success', 'Contenido multimedia creado exitosamente.');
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
}
