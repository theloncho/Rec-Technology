<?php

namespace App\Services;

use App\Contracts\CommerceGateway;
use App\Exceptions\CommerceUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Adapter for the REC Technology CORE /api/v1/storefront API. */
class CoreStorefrontGateway implements CommerceGateway
{
    private function request(string $method, string $path, array $query = [], ?array $body = null, bool $missingIsNull = false): ?array
    {
        $url = rtrim((string) config('commerce.url'), '/');
        $token = (string) config('commerce.token');

        if ($url === '' || $token === '' ||
            (! app()->environment('local', 'testing') && ! str_starts_with($url, 'https://'))) {
            throw new CommerceUnavailable('La conexión con el sistema comercial no está configurada.');
        }

        try {
            $client = Http::withToken($token)->acceptJson()->connectTimeout(3)->timeout(10);
            $endpoint = $url.'/'.ltrim($path, '/');
            $response = match (strtoupper($method)) {
                'GET' => $client->get($endpoint, $query),
                'POST' => $client->post($endpoint, $body ?? []),
                default => throw new \LogicException('Método HTTP no soportado.'),
            };

            if ($missingIsNull && $response->status() === 404) {
                return null;
            }

            if ($response->status() === 422) {
                $errors = $response->json('errors');
                $message = is_array($errors) ? collect($errors)->flatten()->first() : null;
                throw ValidationException::withMessages([
                    'order' => is_string($message) ? $message : 'El sistema comercial rechazó los datos del pedido.',
                ]);
            }

            $payload = $response->json();
            if (! $response->successful() || ! is_array($payload) || ! is_array($payload['data'] ?? null)) {
                throw new CommerceUnavailable('El sistema comercial no respondió con un resultado compatible.');
            }

            return $payload;
        } catch (ConnectionException $exception) {
            throw new CommerceUnavailable('No fue posible comunicarse con el sistema comercial.', previous: $exception);
        }
    }

    public function catalog(): array
    {
        $categoriesResponse = $this->request('GET', '/categories');
        $categories = [];
        $this->flattenCategories($categoriesResponse['data'], $categories);

        $products = [];
        $page = 1;
        $lastPage = 1;

        do {
            $response = $this->request('GET', '/products', ['per_page' => 100, 'page' => $page]);
            $rows = $response['data'] ?? null;
            if (! is_array($rows)) {
                throw new CommerceUnavailable('El catálogo del sistema comercial tiene un formato no compatible.');
            }

            foreach ($rows as $row) {
                if (! is_array($row) || Validator::make($row, [
                    'sku' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
                    'name' => 'required|string|max:200',
                    'effective_price' => 'required|numeric|min:0|max:1000000',
                    'available_stock' => 'required|numeric|min:0|max:999999',
                    'currency_code' => 'required|string|size:3',
                    'tax_classification' => 'nullable|string|max:40',
                    'price_includes_tax' => 'required|boolean',
                ])->fails()) {
                    throw new CommerceUnavailable('Un producto del catálogo no tiene precio o datos compatibles.');
                }

                if ($row['currency_code'] !== 'PEN') {
                    throw new CommerceUnavailable('La tienda está configurada para soles y el catálogo usa otra moneda.');
                }

                $displayPrice = (float) $row['effective_price'];
                if (! $row['price_includes_tax'] && ($row['tax_classification'] ?? 'taxable_18') === 'taxable_18') {
                    $displayPrice *= 1.18;
                }

                $categoryId = $row['category']['id'] ?? null;
                $image = $this->safeImage($row['primary_image_url'] ?? null);
                $products[] = [
                    'id' => (string) $row['sku'],
                    'name' => $row['name'],
                    'description' => is_string($row['description'] ?? null) ? $row['description'] : '',
                    'category_id' => $categoryId === null ? '' : (string) $categoryId,
                    'price_cents' => (int) round($displayPrice * 100),
                    'stock' => (int) floor((float) $row['available_stock']),
                    'published' => true,
                    'image' => $image ?? '/assets/product-placeholder.svg',
                ];
            }

            $reportedLastPage = max(1, (int) ($response['meta']['last_page'] ?? 1));
            if ($reportedLastPage > 50) {
                throw new CommerceUnavailable('El catálogo excede el límite de sincronización acordado.');
            }
            $lastPage = $reportedLastPage;
            $page++;
        } while ($page <= $lastPage);

        return ['categories' => $categories, 'products' => $products];
    }

    /** @param array<mixed> $tree @param array<int, array{id:string,name:string}> $flat */
    private function flattenCategories(array $tree, array &$flat): void
    {
        foreach ($tree as $category) {
            if (! is_array($category) || ! isset($category['id'], $category['name'])) {
                throw new CommerceUnavailable('Las categorías del sistema comercial tienen un formato no compatible.');
            }

            $flat[] = ['id' => (string) $category['id'], 'name' => (string) $category['name']];
            if (isset($category['children']) && is_array($category['children'])) {
                $this->flattenCategories($category['children'], $flat);
            }
        }
    }

    private function safeImage(mixed $image): ?string
    {
        if (! is_string($image) || $image === '') {
            return null;
        }

        $imageHost = parse_url($image, PHP_URL_HOST);
        $apiHost = parse_url((string) config('commerce.url'), PHP_URL_HOST);
        if ($imageHost !== null && $imageHost !== $apiHost) {
            return null;
        }
        if ($imageHost !== null && parse_url($image, PHP_URL_SCHEME) !== 'https' && app()->environment() !== 'local') {
            return null;
        }

        return $imageHost === null && ! str_starts_with($image, '/') ? null : $image;
    }

    public function submit(array $payload): array
    {
        if (! config('commerce.orders_enabled')) {
            throw new CommerceUnavailable('El envío de pedidos reales está deshabilitado hasta validar con el equipo el efecto sobre ventas y existencias.');
        }

        $customer = $payload['customer'] ?? [];
        $lines = $payload['lines'] ?? [];
        if (! is_array($customer) || ! is_array($lines) || $lines === []) {
            throw ValidationException::withMessages(['order' => 'Revisa los datos y productos del pedido.']);
        }

        $externalReference = (string) ($payload['operation_id'] ?? '');
        if (! Validator::make(['reference' => $externalReference], ['reference' => 'required|uuid'])->passes()) {
            throw new CommerceUnavailable('La referencia del pedido no tiene un formato válido.');
        }

        $items = [];
        foreach ($lines as $line) {
            $items[] = ['sku' => (string) ($line['product_id'] ?? ''), 'quantity' => (int) ($line['quantity'] ?? 0)];
        }

        $response = $this->request('POST', '/orders', [], [
            'external_reference' => $externalReference,
            'customer' => [
                'name' => (string) ($customer['name'] ?? ''),
                'email' => (string) ($customer['email'] ?? ''),
                'phone' => (string) ($customer['phone'] ?? ''),
            ],
            'items' => $items,
        ]);

        $data = $response['data'];
        if (($data['external_reference'] ?? null) !== $externalReference ||
            ! isset($data['total_amount']) || ! is_numeric($data['total_amount'])) {
            throw new CommerceUnavailable('El sistema comercial no devolvió una confirmación válida.');
        }

        return [
            'reference' => $externalReference,
            'order_number' => is_string($data['order_number'] ?? null) && strlen($data['order_number']) <= 80
                ? $data['order_number']
                : null,
            'operation_id' => $externalReference,
            'total_cents' => (int) round((float) $data['total_amount'] * 100),
            'received_at' => is_string($data['created_at'] ?? null) ? $data['created_at'] : now()->toIso8601String(),
            'origin' => 'web',
        ];
    }

    /** Customer-facing details of the electronic document and its associated sale. */
    public function issuedDocument(string $reference): ?array
    {
        $response = $this->request('GET', '/orders/'.rawurlencode($reference), missingIsNull: true);
        $order = $response['data'] ?? [];
        if (($order['external_reference'] ?? null) !== $reference ||
            ($order['source_channel'] ?? null) !== 'storefront_api' ||
            ! array_key_exists('electronic_document', $order)) {
            throw new CommerceUnavailable('No se pudo verificar el comprobante de este pedido.');
        }

        $document = $order['electronic_document'];
        if ($document === null || (is_array($document) && array_key_exists('issued_at', $document) && $document['issued_at'] === null)) {
            return null;
        }

        $types = ['01' => 'Factura electrónica', '03' => 'Boleta de venta electrónica',
            '07' => 'Nota de crédito electrónica', '08' => 'Nota de débito electrónica'];
        $statuses = ['pending' => 'Pendiente de envío', 'sent' => 'Enviado', 'accepted' => 'Aceptado',
            'observed' => 'Aceptado con observaciones', 'rejected' => 'Rechazado', 'voided' => 'Comunicado de baja'];

        if (! is_array($document) || Validator::make($document, [
            'document_type' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys($types))],
            'status' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys($statuses))],
            'full_number' => 'required|string|max:80',
            'issued_at' => ['required', 'date_format:Y-m-d\TH:i:sP'],
        ])->fails()) {
            throw new CommerceUnavailable('Los datos del comprobante están incompletos.');
        }

        return [
            'type' => $types[$document['document_type']],
            'number' => $document['full_number'],
            'status' => $statuses[$document['status']],
            'issued' => \Illuminate\Support\Carbon::parse($document['issued_at'])->tz('America/Lima')->format('d/m/Y H:i'),
            'sale' => $this->saleDetails($order),
        ];
    }

    private function saleDetails(array $order): ?array
    {
        $amount = 'required|numeric|min:0|max:999999999';
        if (Validator::make($order, [
            'order_number' => 'required|string|max:80',
            'currency_code' => 'required|in:PEN',
            'subtotal' => $amount,
            'tax_amount' => $amount,
            'total_amount' => $amount,
            'items' => 'required|array',
            'items.*' => 'required|array',
            'items.*.sku' => 'required|string|max:100',
            'items.*.name' => 'required|string|max:255',
            'items.*.quantity' => 'required|numeric|gt:0|max:999999',
            'items.*.unit_price' => $amount,
            'items.*.total_amount' => $amount,
        ])->fails()) {
            return null;
        }

        $buyer = data_get($order, 'customer.name');

        return [
            'number' => $order['order_number'],
            'buyer' => is_string($buyer) && mb_strlen($buyer) <= 255 ? $buyer : null,
            'subtotal_cents' => (int) round((float) $order['subtotal'] * 100),
            'tax_cents' => (int) round((float) $order['tax_amount'] * 100),
            'total_cents' => (int) round((float) $order['total_amount'] * 100),
            'items' => array_map(fn (array $item): array => [
                'sku' => $item['sku'],
                'name' => $item['name'],
                'quantity' => rtrim(rtrim(number_format((float) $item['quantity'], 4, ',', ''), '0'), ','),
                'price_cents' => (int) round((float) $item['unit_price'] * 100),
                'total_cents' => (int) round((float) $item['total_amount'] * 100),
            ], $order['items']),
        ];
    }

    public function orderStatus(string $reference): ?array
    {
        $response = $this->request('GET', '/orders/'.rawurlencode($reference), missingIsNull: true);
        if ($response === null) {
            return null;
        }
        $data = $response['data'];

        if (($data['external_reference'] ?? null) !== $reference || ! is_string($data['status'] ?? null)) {
            throw new CommerceUnavailable('El estado devuelto por el sistema comercial no es compatible.');
        }

        $status = match ($data['status']) {
            'confirmed' => 'received',
            'completed' => 'completed',
            'cancelled' => 'cancelled',
            default => throw new CommerceUnavailable('El estado devuelto por el sistema comercial no es compatible.'),
        };

        return [
            'reference' => $reference,
            'status' => $status,
            'updated_at' => (string) ($data['created_at'] ?? now()->toIso8601String()),
            'demo' => false,
        ];
    }
}
