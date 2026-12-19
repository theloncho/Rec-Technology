<?php

namespace App\Services;

use App\Contracts\CommerceGateway;
use App\Exceptions\CommerceUnavailable;
use App\Models\DemoOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DemoCommerceGateway implements CommerceGateway
{
    public function catalog(): array
    {
        try {
            if (! is_readable(config('commerce.demo_catalog'))) {
                throw new \RuntimeException('Catálogo local no disponible.');
            }
            return json_decode(file_get_contents(config('commerce.demo_catalog')), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable $e) {
            throw new CommerceUnavailable('No se pudo consultar el catálogo de demostración.', previous: $e);
        }
    }

    public function submit(array $payload): array
    {
        $company = (string) config('commerce.company_id');
        $hash = hash('sha256', json_encode($payload));
        return DB::transaction(function () use ($payload, $company, $hash) {
            $existing = DemoOrder::where('company_id', $company)->where('operation_id', $payload['operation_id'])->first();
            if ($existing) {
                if (! hash_equals($existing->payload_hash, $hash)) {
                    throw ValidationException::withMessages(['order' => 'Este intento ya fue recibido con otros datos.']);
                }
                return $existing->receipt;
            }
            $cart = collect($payload['lines'])->mapWithKeys(fn ($line) => [$line['product_id'] => $line['quantity']])->all();
            $quote = (new Shop($this))->quote($cart);
            if (! $quote['valid'] || ! hash_equals($quote['fingerprint'], $payload['quote_fingerprint'])) {
                throw ValidationException::withMessages(['order' => 'Cambió el precio o la disponibilidad. Revisa la selección antes de confirmar.']);
            }
            $receipt = ['reference' => 'DEMO-'.Str::upper(Str::random(10)), 'origin' => 'web',
                'company_id' => $company, 'operation_id' => $payload['operation_id'],
                'customer' => $payload['customer'], 'lines' => $quote['lines'],
                'total_cents' => $quote['total_cents'], 'received_at' => now()->toIso8601String()];
            DemoOrder::create(['company_id' => $company, 'operation_id' => $payload['operation_id'],
                'reference' => $receipt['reference'], 'payload_hash' => $hash, 'receipt' => $receipt]);
            return $receipt;
        });
    }

    public function orderStatus(string $reference): ?array
    {
        $order = DemoOrder::where('company_id', (string) config('commerce.company_id'))
            ->where('reference', $reference)
            ->first(['reference', 'created_at']);

        if (! $order) {
            return null;
        }

        return [
            'reference' => $order->reference,
            'status' => 'received',
            'updated_at' => $order->created_at->toIso8601String(),
            'demo' => true,
        ];
    }
}
