<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillingRun extends Model
{
    protected $fillable = [
        'client_id', 'period_type', 'period_key', 'period_label', 'statement',
        'transaction_count', 'created_by',
    ];

    protected function casts(): array
    {
        return ['statement' => 'array', 'transaction_count' => 'integer'];
    }
}
