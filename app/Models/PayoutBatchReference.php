<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayoutBatchReference extends Model
{
    protected $fillable = ['batch_id', 'period', 'created_by', 'last_status', 'correlation_id', 'last_refreshed_at'];

    protected function casts(): array
    {
        return ['last_refreshed_at' => 'datetime'];
    }
}
