<?php

namespace App\Http\Controllers;

use App\Exceptions\CommerceUnavailable;
use App\Services\Shop;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function home(Shop $shop)
    {
        $products = [];
        try {
            $products = array_slice($shop->catalog()['products'], 0, 3);
        } catch (CommerceUnavailable) {
            // Institutional content remains available when the commercial service fails.
        }
        return view('pages.home', compact('products'));
    }

    public function catalog(Request $request, Shop $shop)
    {
        $input = $request->validate(['q' => 'nullable|string|max:100', 'category' => 'nullable|string|max:100']);
        $catalog = $shop->catalog();
        $q = trim($input['q'] ?? '');
        $category = $input['category'] ?? '';
        $products = array_values(array_filter($catalog['products'], fn ($p) =>
            (! $category || $p['category_id'] === $category) &&
            (! $q || Shop::matches($p['name'].' '.$p['description'], $q))));
        return view('shop.catalog', ['products' => $products, 'categories' => $catalog['categories'], 'q' => $q, 'category' => $category]);
    }

    public function product(Request $request, string $id, Shop $shop)
    {
        $request->validate(['q' => 'nullable|string|max:100', 'category' => 'nullable|string|max:100']);
        $product = $shop->product($id);
        $reservedInCart = $request->session()->get('cart', [])[$product['id']] ?? 0;
        $availableToAdd = min(9999, max(0, $product['stock'] - $reservedInCart));

        return view('shop.product', compact('product', 'availableToAdd'));
    }
}
