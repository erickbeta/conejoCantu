<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MerchOrder;
use Illuminate\Http\Request;

class MerchOrderController extends Controller
{
    public function index(Request $request)
    {
        // Por defecto mostrar pedidos pagados ('paid'); permitir filtrar por estado de envío
        $query = MerchOrder::with(['merch', 'user'])
            ->where('payment_status', 'paid')
            ->orderBy('created_at', 'desc');

        if ($request->filled('shipping_status') && in_array($request->shipping_status, ['pending', 'shipped', 'delivered'], true)) {
            $query->where('shipping_status', $request->shipping_status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('recipient_name', 'like', "%{$search}%")
                  ->orWhere('recipient_email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('product_title', 'like', "%{$search}%")
                  ->orWhere('postal_code', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('state', 'like', "%{$search}%")
                  ->orWhere('mercadopago_id', 'like', "%{$search}%");
            });
        }

        $orders = $query->paginate(20)->withQueryString();

        $stats = [
            'paid_total' => MerchOrder::where('payment_status', 'paid')->count(),
            'pending_shipping' => MerchOrder::where('payment_status', 'paid')->where('shipping_status', 'pending')->count(),
            'shipped_count' => MerchOrder::where('payment_status', 'paid')->where('shipping_status', 'shipped')->count(),
            'delivered_count' => MerchOrder::where('payment_status', 'paid')->where('shipping_status', 'delivered')->count(),
            'total_revenue' => MerchOrder::where('payment_status', 'paid')->sum('total_amount'),
        ];

        return view('admin.merch.orders', compact('orders', 'stats'));
    }

    public function updateShipping(Request $request, MerchOrder $order)
    {
        $request->validate([
            'shipping_status' => 'required|in:pending,shipped,delivered',
            'carrier' => 'nullable|string|max:100',
            'tracking_number' => 'nullable|string|max:120',
        ]);

        $order->update([
            'shipping_status' => $request->shipping_status,
            'carrier' => $request->carrier,
            'tracking_number' => $request->tracking_number,
        ]);

        return back()->with('success', 'Estado de envío y guía actualizados correctamente.');
    }

    public function destroy(MerchOrder $order)
    {
        $order->delete();

        return back()->with('success', 'Pedido de Merch eliminado correctamente.');
    }
}
