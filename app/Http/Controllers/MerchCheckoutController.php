<?php

namespace App\Http\Controllers;

use App\Models\Merch;
use App\Models\MerchOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MerchCheckoutController extends Controller
{
    public const MEXICAN_STATES = [
        'Aguascalientes', 'Baja California', 'Baja California Sur', 'Campeche', 'Chiapas',
        'Chihuahua', 'Ciudad de México', 'Coahuila', 'Colima', 'Durango',
        'Estado de México', 'Guanajuato', 'Guerrero', 'Hidalgo', 'Jalisco',
        'Michoacán', 'Morelos', 'Nayarit', 'Nuevo León', 'Oaxaca',
        'Puebla', 'Querétaro', 'Quintana Roo', 'San Luis Potosí', 'Sinaloa',
        'Sonora', 'Tabasco', 'Tamaulipas', 'Tlaxcala', 'Veracruz',
        'Yucatán', 'Zacatecas',
    ];

    /**
     * Checkout del Carrito de Merch (cobra 1 solo envío para toda la partida de artículos).
     */
    public function checkoutCart(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|exists:merches,id',
            'items.*.quantity' => 'required|integer|min:1|max:20',
            'recipient_name' => 'required|string|max:255',
            'recipient_email' => 'required|email|max:255',
            'phone' => 'required|string|max:35',
            'street_address' => 'required|string|max:255',
            'neighborhood' => 'required|string|max:180',
            'postal_code' => ['required', 'regex:/^[0-9]{5}$/'],
            'city' => 'required|string|max:150',
            'state' => ['required', 'string', Rule::in(self::MEXICAN_STATES)],
            'references' => 'nullable|string|max:500',
        ]);

        $token = env('MERCADOPAGO_ACCESS_TOKEN');
        if (!$token) {
            return redirect('/#merch')->with('error', 'Error de configuración: Faltan credenciales de pago.');
        }

        $merchIds = collect($validated['items'])->pluck('id')->unique()->all();
        $merchesById = Merch::whereIn('id', $merchIds)->get()->keyBy('id');

        $orderItems = [];
        $mpItems = [];
        $summaryParts = [];
        $subtotal = 0.0;
        $totalQuantity = 0;
        $firstMerchId = null;

        foreach ($validated['items'] as $cartRow) {
            $merch = $merchesById->get((int) $cartRow['id']);
            if (!$merch || !$merch->is_active) {
                return redirect('/#merch')->with('error', 'Uno de los artículos seleccionados ya no está disponible.');
            }
            if ($merch->is_sold_out) {
                return redirect('/#merch')->with('error', "Lo sentimos, el artículo '{$merch->title}' se encuentra agotado.");
            }

            $qty = (int) $cartRow['quantity'];
            $unitPrice = (float) $merch->price;
            $lineTotal = $unitPrice * $qty;

            if (!$firstMerchId) {
                $firstMerchId = $merch->id;
            }

            $subtotal += $lineTotal;
            $totalQuantity += $qty;
            $summaryParts[] = "{$qty}x {$merch->title}";

            $orderItems[] = [
                'merch_id' => $merch->id,
                'title' => $merch->title,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];

            $mpItems[] = [
                'title' => 'Merch: ' . $merch->title,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'currency_id' => 'MXN',
            ];
        }

        // Cobrar UN SOLO envío para toda la partida
        $shippingCost = (float) (\App\Models\Setting::where('key', 'merch_shipping_cost')->value('value') ?? 150);
        if ($shippingCost > 0) {
            $mpItems[] = [
                'title' => 'Costo de Envío a Domicilio (1 sola partida en México)',
                'quantity' => 1,
                'unit_price' => $shippingCost,
                'currency_id' => 'MXN',
            ];
        }

        $totalAmount = $subtotal + $shippingCost;
        $orderToken = (string) Str::uuid();
        $user = Auth::user();

        $order = MerchOrder::create([
            'merch_id' => $firstMerchId,
            'user_id' => $user?->id,
            'order_token' => $orderToken,
            'product_title' => Str::limit(implode(' + ', $summaryParts), 250),
            'items_json' => $orderItems,
            'quantity' => $totalQuantity,
            'unit_price' => count($orderItems) === 1 ? $orderItems[0]['unit_price'] : $subtotal,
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

        $preferenceData = [
            'items' => $mpItems,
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
        Log::error('MercadoPago Error (Merch Cart): ' . $errorDetail);

        return redirect('/#merch')->with('error', 'Hubo un error al iniciar la compra segura. Intenta más tarde.');
    }

    /**
     * Compatibilidad con compra individual redirigiendo al flujo de carrito.
     */
    public function checkout(Request $request, Merch $merch)
    {
        if (!$request->has('items')) {
            $request->merge([
                'items' => [
                    [
                        'id' => $merch->id,
                        'quantity' => (int) ($request->input('quantity', 1)),
                    ],
                ],
            ]);
        }

        return $this->checkoutCart($request);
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
            return redirect('/#merch')->with('error', 'El pago del pedido no fue completado o fue rechazado.');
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
            "¡Compra confirmada! Tu partida ({$order->product_title}) será enviada en un solo paquete a {$order->street_address}, Col. {$order->neighborhood}, {$order->city}, {$order->state} (C.P. {$order->postal_code})."
        );
    }
}
