<?php

namespace App\Http\Controllers;

use App\Models\CustomerOrder;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerAccountController extends Controller
{

    public function show(Request $request): View|RedirectResponse
    {
        $customer = $request->user();
        if ($customer->is_admin) {
            return redirect()->route('admin.content');
        }

        $this->rememberSessionOrders($request);

        return view('customer.account', [
            'orders' => CustomerOrder::forStore()->where('user_id', $customer->id)
                ->orderByDesc('received_at')->orderByDesc('id')->simplePaginate(10),
        ]);
    }

    private function rememberSessionOrders(Request $request): void
    {
        $customer = $request->user();
        $driver = config('commerce.driver');
        $company = config('commerce.company_id');

        foreach ($request->session()->get('receipts', []) as $reference => $receipt) {
            if (isset($receipt['customer_user_id']) ||
                ($receipt['reference'] ?? null) !== $reference ||
                ($receipt['origin'] ?? null) !== 'web' ||
                ! isset($receipt['total_cents'], $receipt['received_at']) ||
                Str::lower($receipt['customer']['email'] ?? '') !== Str::lower($customer->email)) {
                continue;
            }

            // Older checkouts did not record the driver or the signed-in customer.
            $belongsToStore = isset($receipt['driver'], $receipt['company_id'])
                ? $receipt['driver'] === $driver && $receipt['company_id'] === $company
                : match ($driver) {
                    'core' => Str::isUuid($reference) && ($receipt['operation_id'] ?? null) === $reference,
                    'demo' => str_starts_with($reference, 'DEMO-') && ($receipt['company_id'] ?? null) === $company,
                    default => false,
                };

            if ($belongsToStore) {
                CustomerOrder::remember($customer->id, $receipt);
            }
        }
    }

    public function register(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:150'],
            'password' => ['bail', 'required', 'string', Password::min(12), 'confirmed', function ($attribute, $value, $fail) {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('La contraseña supera la longitud admitida o contiene un carácter no válido.');
                }
            }],
        ], [
            'password.min' => 'Usa al menos 12 caracteres.',
        ]);

        if (User::whereRaw('LOWER(email) = ?', [$data['email']])->exists()) {
            throw $this->emailAlreadyRegistered();
        }

        try {
            $customer = User::create($data);
        } catch (UniqueConstraintViolationException) {
            throw $this->emailAlreadyRegistered();
        }

        Auth::login($customer);
        $request->session()->regenerate();

        return redirect()->route('customer.account');
    }

    public function login(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:150'],
            'password' => ['required', 'string', 'max:72'],
        ]);

        if (strlen($data['password']) > 72 || ! Auth::attempt($data + ['is_admin' => false])) {
            throw ValidationException::withMessages(['email' => 'No se pudo iniciar sesión con estos datos.']);
        }

        $request->session()->regenerate();

        return redirect()->route('customer.account');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.login');
    }

    private function normalizeEmail(Request $request): void
    {
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }
    }

    private function emailAlreadyRegistered(): ValidationException
    {
        return ValidationException::withMessages(['email' => 'Ya hay una cuenta con este correo electrónico.']);
    }
}
