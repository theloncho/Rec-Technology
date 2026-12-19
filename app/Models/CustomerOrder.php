<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

#[Fillable(['driver', 'company_id', 'user_id', 'reference', 'order_number', 'total_cents', 'received_at'])]
class CustomerOrder extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['received_at' => 'datetime', 'total_cents' => 'integer'];
    }

    public function scopeForStore(Builder $query): Builder
    {
        return $query->where('driver', config('commerce.driver'))
            ->where('company_id', config('commerce.company_id'));
    }

    public static function remember(int $userId, array $receipt): void
    {
        static::firstOrCreate([
            'driver' => config('commerce.driver'),
            'company_id' => config('commerce.company_id'),
            'reference' => $receipt['reference'],
        ], [
            'user_id' => $userId,
            'order_number' => $receipt['order_number'] ?? null,
            'total_cents' => $receipt['total_cents'],
            'received_at' => Carbon::parse($receipt['received_at'])->utc(),
        ]);
    }
}
