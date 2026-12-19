<?php

namespace App\Services;

use App\Contracts\CommerceGateway;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Shop
{
    public function __construct(public CommerceGateway $gateway) {}

    public function catalog(): array
    {
        $catalog = $this->gateway->catalog();
        $catalog['products'] = array_values(array_filter($catalog['products'], fn ($p) => $p['published']));
        return $catalog;
    }

    public function product(string $id): array
    {
        return collect($this->catalog()['products'])->firstWhere('id', $id) ?? abort(404);
    }

    public function quote(array $cart): array
    {
        $products = $cart ? collect($this->catalog()['products'])->keyBy('id') : collect();
        $lines = [];
        $valid = count($cart) > 0;
        foreach ($cart as $id => $quantity) {
            $p = $products->get($id);
            $available = $p !== null && $p['stock'] >= $quantity;
            $valid = $valid && $available;
            $lines[] = [
                'id' => (string) $id, 'name' => $p['name'] ?? 'Producto no disponible',
                'image' => $p['image'] ?? '/assets/product-placeholder.svg',
                'quantity' => $quantity, 'price_cents' => $p['price_cents'] ?? 0,
                'subtotal_cents' => ($p['price_cents'] ?? 0) * $quantity,
                'stock' => $p['stock'] ?? 0, 'available' => $available,
            ];
        }
        $total = array_sum(array_column($lines, 'subtotal_cents'));
        $signature = array_map(fn ($l) => [$l['id'], $l['quantity'], $l['price_cents']], $lines);
        usort($signature, fn ($a, $b) => strcmp($a[0], $b[0]));
        return ['lines' => $lines, 'total_cents' => $total, 'valid' => $valid,
            'fingerprint' => hash('sha256', json_encode($signature))];
    }

    public function validateCartChange(array $cart, string $id, int $quantity): void
    {
        $product = $this->product($id);
        if ($quantity > $product['stock']) {
            throw ValidationException::withMessages(['quantity' => 'La cantidad supera la disponibilidad actual del producto.']);
        }
    }

    public static function money(int $cents): string
    {
        return 'S/ '.number_format($cents / 100, 2, ',', ' ');
    }

    public static function matches(string $text, string $query): bool
    {
        return str_contains(Str::lower(Str::ascii($text)), Str::lower(Str::ascii($query)));
    }
}
