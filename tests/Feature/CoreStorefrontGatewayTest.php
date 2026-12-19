<?php

namespace Tests\Feature;

use App\Exceptions\CommerceUnavailable;
use App\Services\CoreStorefrontGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class CoreStorefrontGatewayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'commerce.url' => 'https://core.example.test/api/v1/storefront',
            'commerce.token' => 'test-token',
            'commerce.orders_enabled' => false,
        ]);
    }

    public function test_catalog_maps_categories_prices_stock_and_pagination(): void
    {
        $product = [
            'sku' => 'REC-01', 'name' => 'Monitor', 'description' => 'Pantalla',
            'category' => ['id' => 2], 'currency_code' => 'PEN',
            'effective_price' => 100, 'price_includes_tax' => false,
            'tax_classification' => 'taxable_18', 'available_stock' => 3.5,
            'primary_image_url' => 'https://untrusted.example/image.jpg',
        ];
        Http::fake([
            '*/categories' => Http::response(['data' => [['id' => 1, 'name' => 'Tecnología', 'children' => [['id' => 2, 'name' => 'Pantallas']]]]]),
            '*/products*' => function ($request) use ($product) {
                $second = str_contains($request->url(), 'page=2');
                return Http::response(['data' => [$second ? array_merge($product, ['sku' => 'REC-02']) : $product], 'meta' => ['last_page' => 2]]);
            },
        ]);
        $catalog = (new CoreStorefrontGateway)->catalog();
        $this->assertCount(2, $catalog['categories']);
        $this->assertCount(2, $catalog['products']);
        $this->assertSame(11800, $catalog['products'][0]['price_cents']);
        $this->assertSame(3, $catalog['products'][0]['stock']);
        $this->assertSame('/assets/product-placeholder.svg', $catalog['products'][0]['image']);
        Http::assertSentCount(3);
    }

    public function test_disabled_order_submission_never_calls_core(): void
    {
        Http::fake();
        $this->expectException(CommerceUnavailable::class);
        try {
            (new CoreStorefrontGateway)->submit([]);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_order_uses_stable_reference_without_client_prices(): void
    {
        config(['commerce.orders_enabled' => true]);
        $id = (string) Str::uuid();
        Http::fake(['*' => Http::response(['data' => ['external_reference' => $id, 'total_amount' => 118, 'created_at' => '2026-12-19T10:00:00Z']], 201)]);
        $payload = ['operation_id' => $id, 'customer' => ['name' => 'Prueba', 'email' => 'qa@example.test', 'phone' => '999000111'],
            'lines' => [['product_id' => 'REC-01', 'quantity' => 1]]];
        $gateway = new CoreStorefrontGateway;
        $first = $gateway->submit($payload);
        $second = $gateway->submit($payload);
        $this->assertSame($first, $second);
        $this->assertSame(11800, $first['total_cents']);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer test-token')
            && $request['external_reference'] === $id && $request['items'] === [['sku' => 'REC-01', 'quantity' => 1]]);
        Http::assertSentCount(2);
    }

    public function test_status_maps_core_states_and_missing_reference(): void
    {
        $id = (string) Str::uuid();
        Http::fake([
            '*/orders/'.$id => Http::response(['data' => ['external_reference' => $id, 'status' => 'confirmed', 'created_at' => '2026-12-19T10:00:00Z']]),
            '*' => Http::response([], 404),
        ]);
        $gateway = new CoreStorefrontGateway;
        $this->assertSame('received', $gateway->orderStatus($id)['status']);
        $this->assertNull($gateway->orderStatus('missing'));
    }

    public function test_incompatible_currency_is_not_silently_converted(): void
    {
        Http::fake([
            '*/categories' => Http::response(['data' => []]),
            '*' => Http::response(['data' => [[
                'sku' => 'USD-01', 'name' => 'Monitor', 'currency_code' => 'USD',
                'effective_price' => 10, 'price_includes_tax' => true, 'available_stock' => 1,
            ]]]),
        ]);
        $this->expectException(CommerceUnavailable::class);
        (new CoreStorefrontGateway)->catalog();
    }
}
