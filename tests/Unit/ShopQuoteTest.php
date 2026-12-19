<?php

namespace Tests\Unit;

use App\Contracts\CommerceGateway;
use App\Services\Shop;
use PHPUnit\Framework\TestCase;

class ShopQuoteTest extends TestCase
{
    public function test_quote_recalculates_total_and_detects_insufficient_stock(): void
    {
        $gateway = $this->createStub(CommerceGateway::class);
        $gateway->method('catalog')->willReturn(['categories' => [], 'products' => [[
            'id' => 'REC.01', 'name' => 'Mouse', 'price_cents' => 4990,
            'published' => true, 'stock' => 2, 'image' => null,
        ]]]);
        $shop = new Shop($gateway);

        $available = $shop->quote(['REC.01' => 2]);
        $excess = $shop->quote(['REC.01' => 3]);

        self::assertTrue($available['valid']);
        self::assertSame(9980, $available['total_cents']);
        self::assertFalse($excess['valid']);
        self::assertNotSame($available['fingerprint'], $excess['fingerprint']);
    }
}
