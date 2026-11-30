<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditService
{
    public function record(Request $request, string $action, bool $success, ?string $targetType = null, ?string $targetId = null, ?string $summary = null, ?string $correlationId = null): void
    {
        AuditLog::create([
            'user_id' => $request->user()?->id,
            'operator_id' => $request->user()?->operator_id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'success' => $success,
            'summary' => $summary,
            'correlation_id' => $correlationId,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ]);
    }
}
