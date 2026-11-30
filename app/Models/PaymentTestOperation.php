<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentTestOperation extends Model
{
    protected $fillable = [
        'operation_id', 'user_id', 'operation', 'unique_id', 'http_status',
        'correlation_id', 'success', 'request_payload', 'response_payload',
    ];

    protected function casts(): array
    {
        return [
            'request_payload' => 'encrypted:array',
            'response_payload' => 'encrypted:array',
            'success' => 'boolean',
        ];
    }
}
