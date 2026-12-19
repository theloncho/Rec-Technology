<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Isolated demonstration receiver, not the team's commercial management system. */
class DemoOrder extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['receipt' => 'encrypted:array'];
    }
}
