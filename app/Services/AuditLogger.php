<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public static function log(string $action, ?string $description = null, ?Model $model = null, array $changes = []): void
    {
        $request = app()->runningInConsole() ? null : request();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model_type' => $model ? class_basename($model) : null,
            'model_id' => $model?->getKey(),
            'description' => $description ? mb_substr($description, 0, 490) : null,
            'changes' => $changes ?: null,
            'ip' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 490) : null,
            'created_at' => now(),
        ]);
    }
}
