<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = ['user_id', 'operator_id', 'action', 'target_type', 'target_id', 'success', 'summary', 'correlation_id', 'ip_address', 'user_agent'];

    protected function casts(): array
    {
        return ['success' => 'boolean'];
    }
}
