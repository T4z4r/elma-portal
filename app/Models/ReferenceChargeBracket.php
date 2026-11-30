<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferenceChargeBracket extends Model
{
    protected $fillable = [
        'service', 'minimum_amount', 'maximum_amount', 'transaction_fee',
        'nmb_share', 'client_share', 'schedule_version', 'effective_from',
        'source_document', 'source_page',
    ];

    protected function casts(): array
    {
        return ['effective_from' => 'date'];
    }
}
