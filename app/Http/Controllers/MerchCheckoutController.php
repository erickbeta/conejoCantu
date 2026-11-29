<?php

namespace App\Http\Controllers;

use App\Models\Merch;
use App\Models\MerchOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MerchCheckoutController extends Controller
{
    public function checkout(Request $request, Merch $merch)
    {
        if ($merch->is_sold_out) {
            return redirect('/#merch')->with('error', 'Lo sentimos, este artículo se encuentra agotado temporalmente.');
        }

        $validated = $request->validate([
            'recipient_name' => 'required|string|max:255',
            'recipient_email' => 'required|email|max:255',
            'phone' => 'required|string|max:35',
            'street_address' => 'required|string|max:255',
            'neighborhood' => 'required|string|max:180',
            'postal_code' => 'required|string|max:20',
            'city' => 'required|string|max:150',
            'state' => 'required|string|max:150',
            'quantity' => 'nullable|integer|min:1|max:20',
            'references' => 'nullable|string|max:500',
        ]);

        $user = Auth::user();
        $token = env('MERCADOPAGO_ACCESS_TOKEN');

        if (!$token) {
            return redirect('/#merch')->with('error', 'Error de configuración: Faltan credenciales de pago.');
        }

        $quantity = (int) ($validated['quantity'] ?? 1);
        $unitPrice = (float) $merch->price;
        $shippingCost = (float) (\App\Models\Setting::where('key', 'merch_shipping_cost')->value('value') ?? 150);
        $totalAmount = ($unitPrice * $quantity) + $shippingCost;
        $orderToken = (string) Str::uuid();

        $order = MerchOrder::create([
            'merch_id' => $merch->id,
            'user_id' => $user?->id,
            'order_token' => $orderToken,
            'product_title' => $merch->title,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'shipping_cost' => $shippingCost,
            'total_amount' => $totalAmount,
            'recipient_name' => $validated['recipient_name'],
            'recipient_email' => $validated['recipient_email'],
            'phone' => $validated['phone'],
            'street_address' => $validated['street_address'],
            'neighborhood' => $validated['neighborhood'],
            'postal_code' => $validated['postal_code'],
            'city' => $validated['city'],
            'state' => $validated['state'],
            'country' => 'México',
            'references' => $validated['references'] ?? null,
            'payment_status' => 'pending',
            'shipping_status' => 'pending',
        ]);

        $callbackUrl = route('merch.callback', ['order_token' => $order->order_token]);
        if (str_contains($callbackUrl, 'localhost') || str_contains($callbackUrl, '192.168')) {
            $callbackUrl = 'https://conejocantu.com/merch/payment/callback?order_token=' . urlencode($order->order_token);
        }

        $itemTitle = 'Merch: ' . $merch->title;

        $items = [
            [
                'title' => $itemTitle,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'currency_id' => 'MXN',
            ],
        ];

        if ($shippingCost > 0) {
            $items[] = [
                'title' => 'Costo de Envío a Domicilio (Paquetería)',
                'quantity' => 1,
                'unit_price' => $shippingCost,
                'currency_id' => 'MXN',
            ];
        }

        $preferenceData = [
            'items' => $items,
            'payer' => [
                'name' => $order->recipient_name,
                'email' => $order->recipient_email,
                'phone' => [
                    'number' => $order->phone,
                ],
                'address' => [
                    'zip_code' => $order->postal_code,
                    'street_name' => $order->street_address . ', Col. ' . $order->neighborhood . ', ' . $order->city . ', ' . $order->state,
                ],
            ],
            'shipments' => [
                'receiver_address' => [
                    'zip_code' => $order->postal_code,
                    'street_name' => $order->street_address . ', Col. ' . $order->neighborhood,
                    'city_name' => $order->city,
                    'state_name' => $order->state,
                ],
            ],
            'external_reference' => 'MERCH_ORDER_' . $order->order_token,
            'back_urls' => [
                'success' => $callbackUrl,
                'failure' => $callbackUrl,
                'pending' => $callbackUrl,
            ],
            'auto_return' => 'approved',
        ];

        $response = Http::withToken($token)->post('https://api.mercadopago.com/checkout/preferences', $preferenceData);

        if ($response->successful()) {
            $data = $response->json();
            return redirect()->away($data['init_point']);
        }

        $errorDetail = $response->body();
        Log::error('MercadoPago Error (Merch): ' . $errorDetail);

        return redirect('/#merch')->with('error', 'Hubo un error al iniciar la compra segura. Intenta más tarde.');
    }

    public function handleCallback(Request $request)
    {
        $orderToken = $request->query('order_token');
        $mpStatus = $request->query('status') ?? $request->query('collection_status');
        $paymentId = $request->query('payment_id') ?? $request->query('collection_id');

        $order = $orderToken ? MerchOrder::where('order_token', $orderToken)->first() : null;

        if (!$order) {
            return redirect('/#merch')->with('error', 'No se encontró la información del pedido.');
        }

        if (in_array($mpStatus, ['rejected', 'cancelled', 'failure', 'null'], true)) {
            $order->update(['payment_status' => 'cancelled']);
            return redirect('/#merch')->with('error', 'El pago del artículo no fue completado o fue rechazado.');
        }

        $token = env('MERCADOPAGO_ACCESS_TOKEN');
        if ($token && $paymentId) {
            try {
                $res = Http::withToken($token)->get("https://api.mercadopago.com/v1/payments/{$paymentId}");
                if ($res->successful()) {
                    $paymentData = $res->json();
                    $mpStatus = $paymentData['status'] ?? $mpStatus;
                }
            } catch (\Throwable $e) {
                Log::warning('Error consultando pago de merch: ' . $e->getMessage());
            }
        }

        if (!in_array($mpStatus, ['approved', 'authorized'], true) && $order->payment_status !== 'paid') {
            $order->update(['payment_status' => 'cancelled']);
            return redirect('/#merch')->with('error', 'El pago de tu pedido no fue completado en Mercado Pago.');
        }

        $order->update([
            'payment_status' => 'paid',
            'mercadopago_id' => $paymentId ? (string) $paymentId : $order->mercadopago_id,
        ]);

        return redirect('/#merch')->with(
            'merch_success',
            "¡Compra confirmada! Tu pedido de {$order->product_title} será enviado a {$order->street_address}, Col. {$order->neighborhood}, {$order->city}, {$order->state} (C.P. {$order->postal_code})."
        );
    }
}
