<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['commerce.driver' => 'demo', 'commerce.company_id' => 'rec-demo']);
    }

    public function test_customer_can_register_and_continue_shopping_without_admin_access(): void
    {
        $this->get('/')->assertSee(route('customer.login'));
        $this->get(route('customer.login'))->assertSee(route('customer.register'));
        $this->post('/carrito/mouse-inalambrico', ['quantity' => 1, 'action' => 'add'])->assertRedirect('/carrito');

        $password = 'Prueba de cuenta 2026';
        $this->post(route('customer.register.store'), [
            'name' => 'Cliente de prueba',
            'email' => 'CLIENTE@example.test',
            'password' => $password,
            'password_confirmation' => $password,
            'is_admin' => true,
        ])->assertRedirect(route('customer.account'))->assertSessionHas('cart.mouse-inalambrico', 1);

        $customer = User::where('email', 'cliente@example.test')->sole();
        $this->assertAuthenticatedAs($customer);
        $this->assertFalse($customer->is_admin);
        $this->assertTrue(Hash::check($password, $customer->password));

        $account = $this->get(route('customer.account'))->assertOk()->assertSee('Cliente de prueba')->assertSee('Volver a mi carrito');
        self::assertStringContainsString('no-store', $account->headers->get('Cache-Control'));
        $this->get('/confirmar')->assertOk()->assertSee('value="cliente@example.test"', false)->assertSee('value="Cliente de prueba"', false);
        $this->get('/admin/contenidos')->assertForbidden();

        $this->post(route('customer.logout'))->assertRedirect(route('customer.login'));
        $this->assertGuest();
        $this->get(route('customer.account'))->assertRedirect(route('customer.login'));

        $this->post(route('customer.login.store'), [
            'email' => 'CLIENTE@EXAMPLE.TEST',
            'password' => $password,
        ])->assertRedirect(route('customer.account'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_duplicate_account_and_wrong_password_are_rejected(): void
    {
        $admin = User::factory()->create(['email' => 'Admin@example.test']);
        $admin->forceFill(['is_admin' => true])->save();
        User::factory()->create(['email' => 'cliente@example.test']);

        $this->from(route('customer.register'))->post(route('customer.register.store'), [
            'name' => 'Cliente de prueba',
            'email' => 'admin@example.test',
            'password' => 'Prueba de cuenta 2026',
            'password_confirmation' => 'Prueba de cuenta 2026',
        ])->assertRedirect(route('customer.register'))->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 2);

        $this->from(route('customer.login'))->post(route('customer.login.store'), [
            'email' => 'cliente@example.test',
            'password' => 'Contraseña incorrecta',
        ])->assertRedirect(route('customer.login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
