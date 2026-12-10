<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CraftNmbInvoice extends Model
{
    protected $fillable = [
        'invoice_number', 'period_type', 'period_key', 'period_label',
        'period_start', 'period_end', 'statement', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'statement' => 'array',
        ];
    }
}
