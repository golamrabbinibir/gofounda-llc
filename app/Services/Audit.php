<?php

namespace App\Services;

use App\Models\AuditLog;

class Audit
{
    public static function log(string $action, ?string $entity = null, ?int $entityId = null, array $meta = []): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'meta' => $meta ?: null,
            'ip' => request()?->ip(),
        ]);
    }
}
