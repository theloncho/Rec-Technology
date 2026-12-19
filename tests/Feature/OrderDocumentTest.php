<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderDocumentTest extends TestCase
{
    use RefreshDatabase;

    private string $reference;
    private array $order;

    protected function setUp(): void
    {
        parent::setUp();
        config(['commerce.driver' => 'core', 'commerce.url' => 'https://core.example.test/api/v1/storefront', 'commerce.token' => 'test-key']);
        $this->reference = (string) Str::uuid();
        $this->order = [
            'external_reference' => $this->reference, 'source_channel' => 'storefront_api', 'status' => 'confirmed',
            'order_number' => 'V-000042', 'currency_code' => 'PEN',
            'subtotal' => 327.3305, 'tax_amount' => 58.9195, 'total_amount' => 386.25,
            'customer' => ['name' => 'Cliente de prueba', 'email' => 'private@example.test'],
            'items' => [['sku' => 'AOC-24E1Q', 'name' => 'Monitor AOC', 'quantity' => 1,
                'unit_price' => 386.25, 'total_amount' => 386.25]],
            'electronic_document' => ['full_number' => 'B001-00000042', 'document_type' => '03',
                'status' => 'observed', 'issued_at' => '2026-12-19T02:30:00+00:00'],
        ];
    }

    private function buyerSession(): array
    {
        return ['receipts' => [$this->reference => ['reference' => $this->reference, 'operation_id' => $this->reference]]];
    }

    public function test_buyer_reads_document_and_confirmed_sale_without_private_email(): void
    {
        Http::fake(['*' => Http::response(['data' => $this->order])]);
        $page = $this->withSession($this->buyerSession())->get(route('order.document', $this->reference));
        $page->assertOk()->assertSee('Boleta de venta electrónica')->assertSee('B001-00000042')
            ->assertSee('18/12/2026 21:30')->assertSee('Aceptado con observaciones')
            ->assertSee('V-000042')->assertSee('Monitor AOC')->assertSee('AOC-24E1Q')
            ->assertSee('S/ 327,33')->assertSee('S/ 58,92')->assertSee('S/ 386,25')
            ->assertDontSee('private@example.test');
        self::assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        Http::assertSent(fn ($r) => $r->method() === 'GET' && str_ends_with($r->url(), '/orders/'.$this->reference));
    }

    public function test_reference_alone_or_receipt_for_another_order_is_insufficient(): void
    {
        Http::fake();
        $this->get(route('order.document', $this->reference))->assertNotFound();
        $this->withSession($this->buyerSession())->get(route('order.document', (string) Str::uuid()))->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_public_tracking_does_not_expose_the_document(): void
    {
        Http::fake(['*' => Http::response(['data' => $this->order])]);
        $this->get(route('order.status', ['referencia' => $this->reference]))
            ->assertOk()->assertSee('Recibido')->assertDontSee('B001-00000042')->assertDontSee('Ver comprobante electrónico')
            ->assertDontSee('Monitor AOC')->assertDontSee('Cliente de prueba');
    }

    public function test_pending_and_unverifiable_responses_are_distinct(): void
    {
        $otherOrder = array_merge($this->order, ['external_reference' => (string) Str::uuid()]);
        Http::fake(['*' => Http::sequence()
            ->push(['data' => array_merge($this->order, ['electronic_document' => null])])
            ->push(['data' => $otherOrder])->pushStatus(503)]);
        $url = route('order.document', $this->reference);
        $this->withSession($this->buyerSession())->get($url)->assertOk()->assertSee('Comprobante pendiente');
        $this->get($url)->assertStatus(503)->assertDontSee('B001-00000042');
        $this->get($url)->assertStatus(503)->assertDontSee('Comprobante pendiente');
    }
}
