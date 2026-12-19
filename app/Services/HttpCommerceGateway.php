<?php

namespace App\Services;

use App\Contracts\CommerceGateway;
use App\Exceptions\CommerceUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Proposed contract. Requires agreement and testing with the team's receiver. */
class HttpCommerceGateway implements CommerceGateway
{
    private function request(string $method, string $path, array $data = [], bool $notFoundIsNull = false): ?array
    {
        $url = (string) config('commerce.url');
        if (! $url || ! config('commerce.token') || ! config('commerce.company_id') ||
            (! app()->environment('local', 'testing') && ! str_starts_with($url, 'https://'))) {
            throw new CommerceUnavailable('La conexión comercial no está configurada.');
        }
        try {
            $response = Http::baseUrl(rtrim($url, '/'))->withToken(config('commerce.token'))
                ->withHeaders(['X-Company-ID' => config('commerce.company_id')])
                ->acceptJson()->connectTimeout(3)->timeout(10)
                ->send($method, $path, $data ? ['json' => $data] : []);
            if ($notFoundIsNull && $response->status() === 404) {
                return null;
            }
            if ($response->status() === 409) {
                throw ValidationException::withMessages(['order' => 'El receptor solicita revisar el precio, la disponibilidad o los datos del pedido.']);
            }
            if (! $response->successful() || ! is_array($response->json('data'))) {
                throw new CommerceUnavailable('El servicio comercial no respondió correctamente.');
            }
            $result = $response->json('data');
            if (($result['company_id'] ?? null) !== config('commerce.company_id')) {
                throw new CommerceUnavailable('El contexto de la respuesta no coincide.');
            }
            return $result;
        } catch (ConnectionException $e) {
            throw new CommerceUnavailable('No fue posible confirmar la respuesta del servicio.', previous: $e);
        }
    }

    public function catalog(): array
    {
        $data = $this->request('GET', '/catalog');
        $validator = Validator::make($data, [
            'products' => 'required|array|max:5000', 'categories' => 'required|array|max:200',
            'categories.*.id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{1,100}$/'], 'categories.*.name' => 'required|string|max:150',
            'products.*.id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{1,100}$/'], 'products.*.name' => 'required|string|max:200',
            'products.*.description' => 'required|string|max:5000', 'products.*.category_id' => 'required|string|max:100',
            'products.*.price_cents' => 'required|integer|min:0|max:100000000',
            'products.*.stock' => 'required|integer|min:0|max:9999', 'products.*.published' => 'required|boolean',
        ]);
        if ($validator->fails()) {
            throw new CommerceUnavailable('Formato de catálogo no compatible.');
        }
        return ['categories' => array_map(fn ($c) => array_intersect_key($c, array_flip(['id', 'name'])), $data['categories']),
            'products' => array_map(function ($p) {
                // External images need a separate authorized media contract; do not expose internal URLs.
                return array_intersect_key($p, array_flip(['id', 'name', 'description', 'category_id']))
                    + ['price_cents' => (int) $p['price_cents'], 'stock' => (int) $p['stock'],
                        'published' => (bool) $p['published'], 'image' => '/assets/product-placeholder.svg'];
            }, $data['products'])];
    }

    public function submit(array $payload): array
    {
        $data = $this->request('POST', '/orders', $payload);
        if (Validator::make($data, [
            'reference' => 'required|string|regex:/^[A-Za-z0-9_-]{1,80}$/',
            'operation_id' => 'required|uuid', 'total_cents' => 'required|integer|min:0',
            'lines' => 'required|array', 'received_at' => 'required|date',
        ])->fails() || ($data['operation_id'] ?? null) !== $payload['operation_id']) {
            throw new CommerceUnavailable('El receptor no devolvió una confirmación válida.');
        }
        // Only expose known receipt fields. The session retains the reviewed public quote.
        return ['reference' => $data['reference'], 'operation_id' => $data['operation_id'],
            'total_cents' => (int) $data['total_cents'], 'received_at' => $data['received_at'], 'origin' => 'web'];
    }

    public function orderStatus(string $reference): ?array
    {
        $data = $this->request('GET', '/orders/'.rawurlencode($reference), notFoundIsNull: true);
        if ($data === null) {
            return null;
        }

        if (Validator::make($data, [
            'reference' => 'required|string|regex:/^[A-Za-z0-9_-]{1,80}$/',
            'status' => 'required|string|in:received,processing,completed,cancelled',
            'updated_at' => 'required|date',
        ])->fails() || $data['reference'] !== $reference) {
            throw new CommerceUnavailable('El servicio devolvió un estado de pedido no compatible.');
        }

        return [
            'reference' => $data['reference'],
            'status' => $data['status'],
            'updated_at' => $data['updated_at'],
            'demo' => false,
        ];
    }
}
