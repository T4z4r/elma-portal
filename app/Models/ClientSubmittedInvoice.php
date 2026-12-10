<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientSubmittedInvoice extends Model
{
    protected $fillable = [
        'client_id', 'invoice_number', 'supplier_name', 'issued_at', 'due_at', 'amount', 'currency',
        'description', 'attachment_path', 'attachment_name', 'attachment_mime', 'status', 'paid_at',
        'payment_reference', 'payment_notes', 'submitted_by', 'confirmed_by', 'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'due_at' => 'date',
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }
}
