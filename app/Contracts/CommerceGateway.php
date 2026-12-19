<?php

namespace App\Contracts;

interface CommerceGateway
{
    /** Public, authorized products and categories for the configured company. */
    public function catalog(): array;

    /** Receiver must return the same order for the same operation, even after a timeout. */
    public function submit(array $payload): array;

    /** Read the public status for one reference; return null when it does not exist. */
    public function orderStatus(string $reference): ?array;
}
