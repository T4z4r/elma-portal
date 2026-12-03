<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillingInvoice extends Model
{
    protected $fillable = ['client_id', 'period', 'invoice_number', 'statement', 'share_token_hash', 'share_expires_at', 'created_by'];

    protected function casts(): array
    {
        return ['statement' => 'array', 'share_expires_at' => 'datetime'];
    }
}
