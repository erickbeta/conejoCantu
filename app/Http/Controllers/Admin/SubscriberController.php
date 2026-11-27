<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;

class SubscriberController extends Controller
{
    public function index(Request $request)
    {
        // Solo mostrar suscripciones/aportaciones con pago confirmado (active)
        $query = Subscription::with('user')
            ->where('status', 'active')
            ->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('plan_name', 'like', "%{$search}%")
                  ->orWhere('payer_email', 'like', "%{$search}%")
                  ->orWhere('mercadopago_id', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $subscriptions = $query->paginate(20)->withQueryString();

        $users = User::with('subscription')
            ->where('is_admin', false)
            ->whereHas('subscription', function ($q) {
                $q->where('status', 'active');
            })
            ->orderBy('created_at', 'desc')
            ->get();

        $stats = [
            'active_count' => Subscription::where('status', 'active')->count(),
            'total_amount' => Subscription::where('status', 'active')->sum('amount'),
            'unclaimed_count' => Subscription::where('status', 'active')->whereNull('user_id')->count(),
            'registered_users' => $users->count(),
        ];

        return view('admin.subscribers.index', compact('subscriptions', 'users', 'stats'));
    }

    public function updateStatus(Request $request, Subscription $subscription)
    {
        $request->validate([
            'status' => 'required|in:active,pending,cancelled',
        ]);

        $updateData = ['status' => $request->status];
        if ($request->status === 'active' && !$subscription->expires_at) {
            $updateData['expires_at'] = now()->addMonth();
        }

        $subscription->update($updateData);

        return back()->with('success', 'Estado de la suscripción actualizado correctamente.');
    }

    public function destroy(Subscription $subscription)
    {
        $subscription->delete();

        return back()->with('success', 'Registro de suscripción eliminado correctamente.');
    }
}
