<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentTestPreset extends Model
{
    protected $fillable = ['user_id', 'operation', 'name', 'fields'];

    protected function casts(): array
    {
        return ['fields' => 'encrypted:array'];
    }
}
