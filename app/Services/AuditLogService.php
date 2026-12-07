<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Contracts\Auth\Authenticatable;

class AuditLogService
{
    public function log(
        string $module,
        string $action,
        ?Authenticatable $actor = null,
        ?int $businessId = null,
        ?string $actorLabel = null,
    ): AuditLog {
        $actor ??= auth()->user() ?? auth('superadmin')->user();

        if ($actorLabel === null && $actor) {
            $actorLabel = $actor->name ?? $actor->email ?? 'System';
        }

        return AuditLog::query()->create([
            'actor_type' => $actor ? $actor::class : 'system',
            'actor_id' => $actor?->getAuthIdentifier(),
            'actor_label' => $actorLabel ?? 'System',
            'business_id' => $businessId,
            'module' => $module,
            'action' => $action,
        ]);
    }
}