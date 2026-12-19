<?php

namespace Tests\Feature;

use App\Contracts\CommerceGateway;
use App\Exceptions\CommerceUnavailable;
use App\Models\DemoOrder;
use App\Models\SiteContent;
use App\Models\User;
use App\Services\DemoCommerceGateway;
use App\Services\HttpCommerceGateway;
use App\Services\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['commerce.driver' => 'demo', 'commerce.company_id' => 'rec-demo']);
    }

    private function customer(string $operation): array
    {
        return ['operation_id' => $operation, 'name' => 'Comprador de prueba',
            'email' => 'comprador@example.test', 'phone' => '999000111', 'privacy' => '1'];
    }

    private function prepareCheckout(): string
    {
        $this->post('/carrito/mouse-inalambrico', ['quantity' => 2, 'action' => 'add'])->assertRedirect('/carrito');
        $this->get('/confirmar')->assertOk()->assertSee('S/ 160,00');
        return session('checkout.operation');
    }

    public function test_institutional_pages_and_content_are_available(): void
    {
        foreach (['/', '/servicios', '/nosotros', '/contacto', '/privacidad'] as $url) {
            $this->get($url)->assertOk()->assertSee('REC TECHNOLOGY');
        }
        $this->get('/')->assertSee('Tecnología que impulsa tus ideas.')->assertSee('Demostración local');
    }

    public function test_catalog_shows_only_public_products_and_filters_categories(): void
    {
        $this->get('/tienda')->assertOk()->assertSee('Mouse inalámbrico')->assertDontSee('Producto interno');
        $this->get('/tienda?category=almacenamiento')->assertOk()->assertSee('Memoria USB')->assertDontSee('Teclado USB');
        $this->get('/tienda?category=inexistente')->assertSee('No encontramos productos.');
    }

    public function test_product_detail_preserves_query_and_rejects_unpublished_products(): void
    {
        $this->get('/tienda/mouse-inalambrico?q=mouse&category=perifericos')->assertOk()
            ->assertSee('S/ 80,00')->assertSee('q=mouse&amp;category=perifericos', false);
        $this->get('/tienda/producto-interno')->assertNotFound()->assertDontSee('No debe publicarse.');
        $this->get('/tienda/inexistente')->assertNotFound();
    }

    public function test_out_of_stock_is_visible_and_cannot_be_added(): void
    {
        $this->get('/tienda/memoria-usb')->assertOk()->assertSee('Sin disponibilidad');
        $this->post('/carrito/memoria-usb', ['quantity' => 1, 'action' => 'add'])
            ->assertSessionHasErrors('quantity')->assertSessionMissing('cart');
    }

    public function test_search_supports_accents_no_results_and_category_combination(): void
    {
        $this->get('/tienda?q=inalambrico')->assertOk()->assertSee('Mouse inalámbrico')->assertDontSee('Teclado USB');
        $this->get('/tienda?q=mouse&category=almacenamiento')->assertSee('No encontramos productos.');
        $this->get('/tienda?q=zzzinexistente')->assertSee('No encontramos productos.')->assertSee('Limpiar búsqueda');
    }

    public function test_bad_search_input_is_validated_and_output_is_escaped(): void
    {
        $this->get('/tienda?q[]=mouse')->assertRedirect()->assertSessionHasErrors('q');
        $this->get('/tienda?q='.urlencode('<script>alert(1)</script>'))
            ->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_cart_accumulates_one_line_and_uses_server_prices(): void
    {
        $this->post('/carrito/mouse-inalambrico', ['quantity' => 1, 'action' => 'add', 'price_cents' => 1]);
        $this->post('/carrito/mouse-inalambrico', ['quantity' => 1, 'action' => 'add']);
        $this->assertSame(['mouse-inalambrico' => 2], session('cart'));
        $this->get('/carrito')->assertOk()->assertSee('S/ 160,00');
    }

    public function test_cart_rejects_invalid_and_excess_quantities(): void
    {
        foreach ([0, -1, 'texto', 1.5, 13, 10000] as $quantity) {
            $this->post('/carrito/mouse-inalambrico', ['quantity' => $quantity, 'action' => 'add'])
                ->assertSessionHasErrors('quantity');
        }
        $this->assertEmpty(session('cart', []));
    }

    public function test_cart_updates_removes_and_returns_to_empty_state(): void
    {
        $this->post('/carrito/mouse-inalambrico', ['quantity' => 1, 'action' => 'add']);
        $this->post('/carrito/mouse-inalambrico', ['quantity' => 2, 'action' => 'set']);
        $this->post('/carrito/teclado-usb', ['quantity' => 1, 'action' => 'add']);
        $this->get('/carrito')->assertSee('S/ 280,00');
        $this->delete('/carrito/teclado-usb');
        $this->get('/carrito')->assertSee('S/ 160,00')->assertDontSee('Teclado USB');
        $this->delete('/carrito/mouse-inalambrico');
        $this->get('/carrito')->assertSee('Tu carrito está vacío.')->assertSee('S/ 0,00');
        $this->get('/confirmar')->assertRedirect('/carrito');
    }

    public function test_invalid_customer_data_does_not_create_an_order(): void
    {
        $operation = $this->prepareCheckout();
        $this->post('/confirmar', ['operation_id' => $operation, 'name' => '', 'email' => 'incorrecto'])
            ->assertSessionHasErrors(['name', 'email', 'phone', 'privacy']);
        $this->post('/confirmar', array_replace($this->customer($operation), ['phone' => '------']))
            ->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('demo_orders', 0);
    }

    public function test_product_limits_additional_quantity_to_stock_outside_the_cart(): void
    {
        $product = collect((new DemoCommerceGateway)->catalog()['products'])->firstWhere('id', 'mouse-inalambrico');
        $stock = $product['stock'];
        $this->post('/carrito/mouse-inalambrico', ['quantity' => $stock - 1, 'action' => 'add'])->assertRedirect('/carrito');
        $this->get('/tienda/mouse-inalambrico')->assertOk()->assertSee('max="1"', false);
        $this->post('/carrito/mouse-inalambrico', ['quantity' => 1, 'action' => 'add'])->assertRedirect('/carrito');
        $this->get('/tienda/mouse-inalambrico')->assertOk()->assertSee('Ya tienes todas las unidades disponibles')->assertSee('Ver mi carrito');
    }

    public function test_confirmed_order_is_received_and_repeat_submission_is_idempotent(): void
    {
        $operation = $this->prepareCheckout();
        $response = $this->post('/confirmar', $this->customer($operation) + ['total_cents' => 1]);
        $order = DemoOrder::firstOrFail();
        $response->assertRedirect('/pedido/'.$order->reference)->assertSessionMissing('cart');
        $this->assertSame('web', $order->receipt['origin']);
        $this->assertSame(16000, $order->receipt['total_cents']);
        $this->get('/pedido/'.$order->reference)->assertOk()->assertSee('Tu pedido fue recibido.')->assertSee('S/ 160,00');
        $this->post('/confirmar', $this->customer($operation))->assertRedirect('/pedido/'.$order->reference);
        $this->assertDatabaseCount('demo_orders', 1);
        $this->assertStringNotContainsString('comprador@example.test', DB::table('demo_orders')->value('receipt'));
    }

    public function test_another_browser_session_cannot_read_a_receipt(): void
    {
        $operation = $this->prepareCheckout();
        $this->post('/confirmar', $this->customer($operation));
        $reference = DemoOrder::firstOrFail()->reference;
        $this->flushSession();
        $this->get('/pedido/'.$reference)->assertNotFound();
        $this->get('/admin/pedidos-demo')->assertRedirect('/admin/ingresar');
    }

    public function test_an_expired_confirmation_cannot_create_an_order(): void
    {
        $this->post('/confirmar', $this->customer((string) Str::uuid()))->assertRedirect('/confirmar');
        $this->assertDatabaseCount('demo_orders', 0);
    }

    public function test_price_and_stock_changes_require_a_new_review(): void
    {
        $gateway = new class extends DemoCommerceGateway {
            public array $data;
            public function catalog(): array { return $this->data; }
        };
        $gateway->data = (new DemoCommerceGateway)->catalog();
        $this->app->instance(CommerceGateway::class, $gateway);
        $operation = $this->prepareCheckout();
        $gateway->data['products'][0]['price_cents'] = 9000;
        $this->post('/confirmar', $this->customer($operation))->assertRedirect('/confirmar')->assertSessionHas('warning');
        $this->assertDatabaseCount('demo_orders', 0);
        $this->get('/confirmar')->assertSee('S/ 180,00');
        $operation = session('checkout.operation');
        $gateway->data['products'][0]['stock'] = 0;
        $this->post('/confirmar', $this->customer($operation))->assertRedirect('/confirmar');
        $this->get('/confirmar')->assertRedirect('/carrito');
        $this->assertDatabaseCount('demo_orders', 0);
    }

    public function test_lost_response_after_receipt_recovers_same_order_without_revalidation(): void
    {
        $gateway = new class extends DemoCommerceGateway {
            public bool $loseResponse = true;
            public bool $catalogAvailable = true;

            public function catalog(): array
            {
                if (! $this->catalogAvailable) {
                    throw new CommerceUnavailable('Catálogo temporalmente no disponible');
                }

                return parent::catalog();
            }
            public function submit(array $payload): array {
                $receipt = parent::submit($payload);
                if ($this->loseResponse) { $this->loseResponse = false; throw new CommerceUnavailable('Timeout simulado'); }
                return $receipt;
            }
        };
        $this->app->instance(CommerceGateway::class, $gateway);
        $operation = $this->prepareCheckout();
        $this->post('/confirmar', $this->customer($operation))->assertRedirect('/confirmar')->assertSessionHas('pending_order');
        $this->assertDatabaseCount('demo_orders', 1);
        $reference = DemoOrder::firstOrFail()->reference;
        $gateway->catalogAvailable = false;
        $this->get('/carrito')->assertRedirect('/confirmar');
        $this->get('/confirmar')->assertOk()->assertSee('Recuperar respuesta del pedido');
        $this->post('/carrito/teclado-usb', ['quantity' => 1, 'action' => 'add'])->assertRedirect('/confirmar');
        $this->post('/confirmar', ['operation_id' => $operation])->assertRedirect('/pedido/'.$reference)->assertSessionMissing('pending_order');
        $this->assertDatabaseCount('demo_orders', 1);
    }

    public function test_receiver_separates_company_context_and_rejects_changed_payload_for_same_operation(): void
    {
        $gateway = new DemoCommerceGateway;
        $quote = (new Shop($gateway))->quote(['mouse-inalambrico' => 1]);
        $payload = ['operation_id' => (string) Str::uuid(), 'origin' => 'web',
            'customer' => ['name' => 'Prueba', 'email' => 'prueba@example.test', 'phone' => '999000111'],
            'lines' => [['product_id' => 'mouse-inalambrico', 'quantity' => 1]], 'quote_fingerprint' => $quote['fingerprint']];
        $first = $gateway->submit($payload);
        $this->assertSame($first['reference'], $gateway->submit($payload)['reference']);
        config(['commerce.company_id' => 'otra-empresa-demo']);
        $this->assertNotSame($first['reference'], $gateway->submit($payload)['reference']);
        $this->assertDatabaseCount('demo_orders', 2);
        $payload['customer']['name'] = 'Modificado';
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $gateway->submit($payload);
    }

    public function test_unavailable_catalog_has_safe_message_and_institutional_pages_still_work(): void
    {
        $gateway = new class extends DemoCommerceGateway {
            public function catalog(): array { throw new CommerceUnavailable('Secret SQL host token'); }
        };
        $this->app->instance(CommerceGateway::class, $gateway);
        $this->get('/tienda')->assertStatus(503)->assertSee('No pudimos consultar la información.')->assertDontSee('Secret SQL');
        $this->get('/carrito')->assertOk()->assertSee('Tu carrito está vacío.');
        $this->get('/')->assertOk()->assertSee('Tecnología que impulsa tus ideas.');
    }

    public function test_content_admin_requires_admin_role_and_persists_escaped_content(): void
    {
        $this->get('/admin/contenidos')->assertRedirect('/admin/ingresar');
        $this->put('/admin/contenidos', [])->assertRedirect('/admin/ingresar');
        $reader = User::factory()->create();
        $this->actingAs($reader)->get('/admin/contenidos')->assertForbidden();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->put('/admin/contenidos', SiteContent::defaults() + [])
            ->assertRedirect('/admin/contenidos');
        $content = SiteContent::defaults();
        $content['hero_title'] = '<script>Texto de prueba</script>';
        $this->actingAs($admin)->put('/admin/contenidos', $content)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('&lt;script&gt;Texto de prueba&lt;/script&gt;', false)->assertDontSee('<script>Texto de prueba</script>', false);
    }

    public function test_content_validation_banner_upload_and_media_path_restriction(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->put('/admin/contenidos', ['contact_email' => 'incorrecto'])->assertSessionHasErrors();
        // Small real PNG; does not require the optional GD PHP extension.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l9sAAAAASUVORK5CYII=');
        $file = UploadedFile::fake()->createWithContent('banner.png', $png);
        $this->actingAs($admin)->put('/admin/contenidos', array_merge(SiteContent::defaults(), ['banner' => $file]))->assertSessionHasNoErrors();
        $path = SiteContent::current()['hero_image'];
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $this->get('/media/'.basename($path))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/media/ACCESO_ADMIN.txt')->assertNotFound();
        $this->actingAs($admin)->put('/admin/contenidos', array_merge(SiteContent::defaults(), ['remove_banner' => '1']))->assertSessionHasNoErrors();
        $this->assertNull(SiteContent::current()['hero_image']);
    }

    public function test_login_rejects_regular_user_and_logs_in_admin(): void
    {
        $user = User::factory()->create(['password' => 'PasswordDePrueba123']);
        $this->post('/admin/ingresar', ['email' => $user->email, 'password' => 'PasswordDePrueba123'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $admin = User::factory()->create(['is_admin' => true, 'password' => 'PasswordDePrueba123']);
        $this->post('/admin/ingresar', ['email' => $admin->email, 'password' => 'PasswordDePrueba123'])->assertRedirect('/admin/contenidos');
        $this->assertAuthenticatedAs($admin);
        $this->post('/admin/salir')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_http_adapter_filters_private_data_and_uses_server_company(): void
    {
        config(['commerce.url' => 'https://gestion.example.test', 'commerce.token' => 'test-only-token']);
        $catalog = (new DemoCommerceGateway)->catalog();
        $catalog['products'][0]['cost_price'] = 2000;
        Http::fake(['*/catalog' => Http::response(['data' => $catalog + ['company_id' => 'rec-demo']])]);
        $result = (new HttpCommerceGateway)->catalog();
        $this->assertArrayNotHasKey('cost_price', $result['products'][0]);
        Http::assertSent(fn ($request) => $request->hasHeader('X-Company-ID', 'rec-demo') && $request->hasHeader('Authorization', 'Bearer test-only-token'));
    }

    public function test_http_adapter_rejects_different_company_and_malformed_catalog(): void
    {
        config(['commerce.url' => 'https://gestion.example.test', 'commerce.token' => 'test-only-token']);
        Http::fake(['*' => Http::response(['data' => ['company_id' => 'otra-empresa']])]);
        $this->expectException(CommerceUnavailable::class);
        (new HttpCommerceGateway)->catalog();
    }

    public function test_receipt_has_no_public_cache_and_private_order_list_is_company_scoped(): void
    {
        $operation = $this->prepareCheckout();
        $this->post('/confirmar', $this->customer($operation));
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/pedidos-demo')->assertOk()->assertSee('Comprador de prueba')->assertHeader('Cache-Control', 'no-store, private');
        config(['commerce.company_id' => 'otra-empresa-demo']);
        $this->get('/admin/pedidos-demo')->assertOk()->assertDontSee('Comprador de prueba');
    }

    public function test_http_adapter_receipt_contract_and_timeout_are_handled(): void
    {
        config(['commerce.url' => 'https://gestion.example.test', 'commerce.token' => 'test-only-token']);
        $operation = (string) Str::uuid();
        Http::fake(['*/orders' => Http::response(['data' => [
            'company_id' => 'rec-demo', 'reference' => 'PED-PRUEBA-001', 'operation_id' => $operation,
            'total_cents' => 8000, 'received_at' => now()->toIso8601String(), 'lines' => [['product_id' => 'mouse-inalambrico', 'quantity' => 1]],
            'internal_cost' => 2500,
        ]])]);
        $receipt = (new HttpCommerceGateway)->submit(['operation_id' => $operation]);
        $this->assertSame('PED-PRUEBA-001', $receipt['reference']);
        $this->assertArrayNotHasKey('internal_cost', $receipt);
        Http::fake(['*' => Http::failedConnection()]);
        $this->expectException(CommerceUnavailable::class);
        (new HttpCommerceGateway)->catalog();
    }

    public function test_http_adapter_does_not_accept_malformed_catalog(): void
    {
        config(['commerce.url' => 'https://gestion.example.test', 'commerce.token' => 'test-only-token']);
        Http::fake(['*' => Http::response(['data' => ['company_id' => 'rec-demo', 'products' => [['id' => 'internal/path']], 'categories' => []]])]);
        $this->expectException(CommerceUnavailable::class);
        (new HttpCommerceGateway)->catalog();
    }

    public function test_login_attempts_are_limited(): void
    {
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->post('/admin/ingresar', ['email' => 'desconocido@example.test', 'password' => 'incorrecta'])->assertRedirect();
        }
        $this->post('/admin/ingresar', ['email' => 'desconocido@example.test', 'password' => 'incorrecta'])->assertStatus(429);
    }

    public function test_real_mode_form_requests_require_csrf_token(): void
    {
        $this->app['env'] = 'local';
        $this->post('/carrito/mouse-inalambrico', ['quantity' => 1, 'action' => 'add'])->assertStatus(419);
        $this->assertDatabaseCount('demo_orders', 0);
    }
}
