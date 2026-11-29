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
        // Excluir siempre los intentos no pagados ('pending'); mostrar 'active' y 'cancelled'
        $query = Subscription::with('user')
            ->whereIn('status', ['active', 'cancelled'])
            ->orderBy('created_at', 'desc');

        // Filtro por estado (active | cancelled | todos los pagados/cancelados)
        if ($request->filled('status') && in_array($request->status, ['active', 'cancelled'])) {
            $query->where('status', $request->status);
        }

        // Filtro por vinculación de cuenta (registered | unclaimed)
        if ($request->filled('account')) {
            if ($request->account === 'registered') {
                $query->whereNotNull('user_id');
            } elseif ($request->account === 'unclaimed') {
                $query->whereNull('user_id');
            }
        }

        // Filtro por tipo de plan
        if ($request->filled('plan')) {
            $query->where('plan_name', $request->plan);
        }

        // Búsqueda por texto
        if ($request->filled('search')) {
            $search = trim($request->search);
            $numericSearch = ltrim($search, '#0');
            $query->where(function ($q) use ($search, $numericSearch) {
                $q->where('plan_name', 'like', "%{$search}%")
                  ->orWhere('payer_email', 'like', "%{$search}%")
                  ->orWhere('mercadopago_id', 'like', "%{$search}%")
                  ->when($numericSearch !== '' && is_numeric($numericSearch), fn ($nq) => $nq->orWhere('member_number', (int) $numericSearch))
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $subscriptions = $query->paginate(20)->withQueryString();

        // Planes disponibles (solo de suscripciones activas o canceladas)
        $availablePlans = Subscription::whereIn('status', ['active', 'cancelled'])
            ->select('plan_name')
            ->distinct()
            ->pluck('plan_name');

        // Usuarios registrados con filtro opcional
        $usersQuery = User::with(['subscription' => function ($q) {
                $q->whereIn('status', ['active', 'cancelled']);
            }])
            ->where('is_admin', false)
            ->orderBy('created_at', 'desc');

        if ($request->filled('user_filter')) {
            if ($request->user_filter === 'active') {
                $usersQuery->whereHas('subscription', fn ($q) => $q->where('status', 'active'));
            } elseif ($request->user_filter === 'cancelled') {
                $usersQuery->whereHas('subscription', fn ($q) => $q->where('status', 'cancelled'));
            } elseif ($request->user_filter === 'no_sub') {
                $usersQuery->whereDoesntHave('subscription', fn ($q) => $q->whereIn('status', ['active', 'cancelled']));
            }
        }

        $users = $usersQuery->get();

        $stats = [
            'active_count' => Subscription::where('status', 'active')->count(),
            'cancelled_count' => Subscription::where('status', 'cancelled')->count(),
            'total_amount' => Subscription::where('status', 'active')->sum('amount'),
            'unclaimed_count' => Subscription::where('status', 'active')->whereNull('user_id')->count(),
            'registered_users' => User::where('is_admin', false)->count(),
        ];

        return view('admin.subscribers.index', compact('subscriptions', 'users', 'stats', 'availablePlans'));
    }

    public function updateStatus(Request $request, Subscription $subscription)
    {
        $request->validate([
            'status' => 'required|in:active,cancelled',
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

    public function downloadCredential(Subscription $subscription)
    {
        $service = new \App\Services\CredentialGeneratorService();
        $cred = $service->generateForSubscription($subscription);

        if (!empty($cred['pptx_path']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($cred['pptx_path'])) {
            $num = $subscription->formatted_member_number ?? '0006';
            return \Illuminate\Support\Facades\Storage::disk('public')->download(
                $cred['pptx_path'],
                "Credencial-Club-Elite-{$num}.pptx"
            );
        }

        return back()->with('error', 'No se pudo generar la credencial.');
    }

    public function downloadDiploma(Subscription $subscription)
    {
        $service = new \App\Services\DiplomaGeneratorService();
        $diploma = $service->generateForSubscription($subscription);

        if (!empty($diploma['pptx_path']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($diploma['pptx_path'])) {
            $num = $subscription->formatted_member_number ?? '0006';
            return \Illuminate\Support\Facades\Storage::disk('public')->download(
                $diploma['pptx_path'],
                "Diploma-Conejo-Club-{$num}.pptx"
            );
        }

        return back()->with('error', 'No se pudo generar el diploma.');
    }
}
