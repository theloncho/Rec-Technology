<?php

namespace App\Http\Controllers;

use App\Exceptions\CommerceUnavailable;
use App\Models\CustomerOrder;
use App\Services\Shop;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function index(Request $request, Shop $shop)
    {
        $pending = $request->session()->get('pending_order');
        if ($pending) {
            return view('shop.checkout', ['quote' => $pending['quote'], 'operation' => $pending['payload']['operation_id'], 'pending' => $pending]);
        }
        $cart = $request->session()->get('cart', []);
        if (! $cart) {
            return redirect()->route('cart');
        }
        $quote = $shop->quote($cart);
        if (! $quote['valid']) {
            return redirect()->route('cart')->with('warning', 'Hay productos sin disponibilidad suficiente. Revisa las cantidades.');
        }
        $checkout = $request->session()->get('checkout');
        if (! $checkout || $checkout['fingerprint'] !== $quote['fingerprint']) {
            $checkout = ['operation' => (string) Str::uuid(), 'fingerprint' => $quote['fingerprint']];
            $request->session()->put('checkout', $checkout);
        }
        return view('shop.checkout', ['quote' => $quote, 'operation' => $checkout['operation'], 'pending' => null]);
    }

    public function store(Request $request, Shop $shop)
    {
        $request->validate(['operation_id' => 'required|uuid']);
        $completed = $request->session()->get('completed_operations', []);
        if (isset($completed[$request->input('operation_id')])) {
            return redirect()->route('order.receipt', $completed[$request->input('operation_id')]);
        }
        $pending = $request->session()->get('pending_order');
        if ($pending && $pending['payload']['operation_id'] !== $request->input('operation_id')) {
            return redirect()->route('checkout')->with('warning', 'Hay una confirmación en curso. Recupera su respuesta.');
        }
        if (! $pending) {
            if (config('commerce.driver') === 'core' && ! config('commerce.orders_enabled')) {
                return redirect()->route('checkout')->with('warning', 'El envío al sistema comercial aún no está habilitado. Tu selección permanece en el carrito.');
            }
            $data = $request->validate([
                'name' => 'required|string|min:2|max:120', 'email' => 'required|email:rfc|max:150',
                'phone' => ['required', 'string', 'regex:/\A(?=(?:[^0-9]*[0-9]){6})[0-9+() -]{6,25}\z/'], 'privacy' => 'accepted',
            ], [
                'name.required' => 'Escribe tu nombre de contacto.', 'name.min' => 'Escribe al menos dos caracteres.',
                'email.required' => 'Escribe un correo de contacto.', 'email.email' => 'Revisa el formato de tu correo.',
                'phone.required' => 'Escribe un teléfono de contacto.', 'phone.regex' => 'Revisa el teléfono de contacto.',
                'privacy.accepted' => 'Confirma el uso de tus datos para atender esta solicitud.',
            ]);
            $checkout = $request->session()->get('checkout');
            if (! $checkout || $checkout['operation'] !== $request->input('operation_id')) {
                return redirect()->route('checkout')->with('warning', 'Revisa el resumen actualizado antes de confirmar.');
            }
            $quote = $shop->quote($request->session()->get('cart', []));
            if (! $quote['valid'] || $quote['fingerprint'] !== $checkout['fingerprint']) {
                $request->session()->forget('checkout');
                return redirect()->route('checkout')->withInput()->with('warning', 'Cambió el precio o la disponibilidad. Revisa el resumen actualizado y confirma nuevamente.');
            }
            $payload = ['operation_id' => $checkout['operation'], 'origin' => 'web',
                'customer' => ['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone']],
                'lines' => array_map(fn ($line) => ['product_id' => $line['id'], 'quantity' => $line['quantity']], $quote['lines']),
                'quote_fingerprint' => $quote['fingerprint']];
            $customer = $request->user();
            $pending = [
                'payload' => $payload,
                'quote' => $quote,
                'customer_user_id' => $customer && ! $customer->is_admin ? $customer->id : null,
            ];
            $request->session()->put('pending_order', $pending);
        }
        try {
            $receipt = $shop->gateway->submit($pending['payload']);
        } catch (CommerceUnavailable) {
            Log::warning('No se obtuvo respuesta del receptor de pedidos.', ['operation' => $pending['payload']['operation_id']]);
            return redirect()->route('checkout')->with('warning', 'No pudimos confirmar la respuesta. Tu selección está guardada. Reintenta con el botón de recuperación para evitar duplicados.');
        } catch (ValidationException $e) {
            $request->session()->forget(['pending_order', 'checkout']);
            return redirect()->route('checkout')->withErrors($e->errors())->withInput();
        }
        // A confirmed order already exists upstream. Preserve its reference even if
        // the price changed between the last quote and the Core transaction.
        $receipt['total_changed'] = $receipt['total_cents'] !== $pending['quote']['total_cents'];
        if ($receipt['total_changed']) {
            Log::warning('El total confirmado difiere del resumen revisado.', ['operation' => $pending['payload']['operation_id']]);
        }
        $receipt['lines'] = $pending['quote']['lines'];
        $receipt['customer'] = $pending['payload']['customer'];
        $receipt['driver'] = config('commerce.driver');
        $receipt['company_id'] = config('commerce.company_id');
        $receipt['customer_user_id'] = $pending['customer_user_id'] ?? null;

        if ($receipt['customer_user_id'] !== null) {
            try {
                CustomerOrder::remember($receipt['customer_user_id'], $receipt);
            } catch (QueryException $exception) {
                Log::error('No se pudo guardar el pedido confirmado en la cuenta.', [
                    'operation' => $pending['payload']['operation_id'],
                    'code' => $exception->getCode(),
                ]);

                return redirect()->route('checkout')->with('warning', 'El sistema comercial recibió tu pedido. Recupera la respuesta para guardarlo en tu cuenta sin duplicarlo.');
            }
        }

        $orders = $request->session()->get('receipts', []);
        $orders[$receipt['reference']] = $receipt;
        $completed[$pending['payload']['operation_id']] = $receipt['reference'];
        $request->session()->put('receipts', array_slice($orders, -10, null, true));
        $request->session()->put('completed_operations', array_slice($completed, -10, null, true));
        $request->session()->forget(['cart', 'checkout', 'pending_order']);
        return redirect()->route('order.receipt', $receipt['reference']);
    }

    public function receipt(Request $request, string $reference)
    {
        $receipt = $request->session()->get('receipts.'.$reference) ?? abort(404);
        return view('shop.receipt', compact('receipt'));
    }
}
