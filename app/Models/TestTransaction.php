<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestTransaction extends Model
{
    protected $fillable = [
        'transaction_id', 'client_id', 'service', 'amount', 'transaction_fee',
        'total_paid', 'status', 'payment_date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transaction_fee' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'payment_date' => 'datetime',
        ];
    }
}
