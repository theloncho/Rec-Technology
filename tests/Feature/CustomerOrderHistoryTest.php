<?php

namespace Tests\Feature;

use App\Models\CustomerOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerOrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'commerce.driver' => 'core',
            'commerce.company_id' => 'rec-test',
            'commerce.url' => 'https://core.example.test/api/v1/storefront',
            'commerce.token' => 'test-token',
            'commerce.orders_enabled' => true,
        ]);
    }

    public function test_core_checkout_adds_one_order_for_the_signed_in_buyer_and_protects_its_document(): void
    {
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        Http::fake([
            '*/categories' => Http::response(['data' => []]),
            '*/products*' => Http::response(['data' => [[
                'sku' => 'REC-01', 'name' => 'Monitor', 'effective_price' => 118,
                'available_stock' => 5, 'currency_code' => 'PEN', 'price_includes_tax' => true,
            ]]]),
            '*/orders' => fn ($request) => Http::response(['data' => [
                'external_reference' => $request['external_reference'], 'order_number' => 'V-000042', 'total_amount' => 118,
            ]], 201),
            '*/orders/*' => fn ($request) => Http::response(['data' => [
                'external_reference' => basename($request->url()), 'source_channel' => 'storefront_api',
                'electronic_document' => [
                    'full_number' => 'BQA1-00000042', 'document_type' => '03',
                    'status' => 'accepted', 'issued_at' => '2026-12-19T02:30:00+00:00',
                ],
            ]]),
        ]);

        $this->actingAs($buyer)->post('/carrito/REC-01', ['quantity' => 1, 'action' => 'add'])->assertRedirect('/carrito');
        $this->get(route('checkout'))->assertOk();
        $reference = session('checkout.operation');
        $form = [
            'operation_id' => $reference, 'name' => 'Comprador de prueba',
            'email' => 'contacto-entrega@example.test', 'phone' => '999000111', 'privacy' => '1',
        ];
        $this->post(route('checkout.store'), $form)->assertRedirect(route('order.receipt', $reference));
        $this->post(route('checkout.store'), $form)->assertRedirect(route('order.receipt', $reference));
        $this->assertDatabaseCount('customer_orders', 1);
        $this->assertDatabaseHas('customer_orders', ['reference' => $reference, 'user_id' => $buyer->id, 'total_cents' => 11800]);

        $this->post(route('customer.logout'))->assertRedirect(route('customer.login'));
        $this->get(route('order.document', $reference))->assertNotFound();

        $this->actingAs($other)->get(route('customer.account'))->assertOk()->assertDontSee('V-000042');
        $this->get(route('order.document', $reference))->assertNotFound();

        $this->actingAs($buyer)->get(route('customer.account'))->assertOk()
            ->assertSee('V-000042')->assertSee('S/ 118,00')->assertSee(route('order.document', $reference));
        $this->get(route('order.document', $reference))->assertOk()
            ->assertSee('BQA1-00000042')->assertSee('Volver a mis pedidos');
    }

    public function test_an_earlier_purchase_is_recovered_only_from_the_buyer_session(): void
    {
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $reference = (string) Str::uuid();
        $session = ['receipts' => [$reference => [
            'reference' => $reference, 'operation_id' => $reference, 'origin' => 'web',
            'total_cents' => 11800, 'received_at' => now()->toIso8601String(), 'customer' => ['email' => $buyer->email],
        ]]];

        $this->actingAs($buyer)->get(route('customer.account'))->assertOk()->assertDontSee($reference);
        $this->actingAs($other)->withSession($session)->get(route('customer.account'))->assertOk()->assertDontSee($reference);
        $this->assertDatabaseCount('customer_orders', 0);
        $this->actingAs($buyer)->get(route('customer.account'))->assertOk()->assertSee($reference);
        $this->assertSame($buyer->id, CustomerOrder::sole()->user_id);
    }
}
