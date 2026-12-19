<?php

namespace App\Http\Controllers;

use App\Services\Shop;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request, Shop $shop)
    {
        if ($request->session()->has('pending_order')) {
            return redirect()->route('checkout');
        }

        $quote = $shop->quote($request->session()->get('cart', []));
        return view('shop.cart', compact('quote'));
    }

    public function update(Request $request, string $id, Shop $shop)
    {
        if ($request->session()->has('pending_order')) {
            return redirect()->route('checkout')->with('warning', 'Primero recupera la respuesta del pedido que estás confirmando.');
        }
        $data = $request->validate(['quantity' => 'required|integer|min:1|max:9999', 'action' => 'required|in:add,set']);
        $cart = $request->session()->get('cart', []);
        $quantity = (int) $data['quantity'] + ($data['action'] === 'add' ? ($cart[$id] ?? 0) : 0);
        if (! isset($cart[$id]) && count($cart) >= 50) {
            throw ValidationException::withMessages(['quantity' => 'Puedes seleccionar hasta 50 productos distintos.']);
        }
        $shop->validateCartChange($cart, $id, $quantity);
        $cart[$id] = $quantity;
        $request->session()->put('cart', $cart);
        $request->session()->forget('checkout');
        return redirect()->route('cart')->with('success', 'Tu selección se actualizó.');
    }

    public function remove(Request $request, string $id)
    {
        if ($request->session()->has('pending_order')) {
            return redirect()->route('checkout')->with('warning', 'Recupera primero la respuesta de tu pedido.');
        }
        $cart = $request->session()->get('cart', []);
        unset($cart[$id]);
        $request->session()->put('cart', $cart);
        $request->session()->forget('checkout');
        return redirect()->route('cart')->with('success', 'Producto retirado del carrito.');
    }
}
