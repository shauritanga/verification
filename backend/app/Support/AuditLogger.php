<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public function log(string $action, string|Model $entity, ?array $old = null, ?array $new = null, ?int $companyId = null): void
    {
        $model = $entity instanceof Model ? $entity : null;

        AuditLog::create([
            'actor_id' => Auth::id(),
            'actor_role' => request()->user()?->companyUsers()->value('role'),
            'company_id' => $companyId,
            'action' => $action,
            'entity_type' => $model ? $model::class : (string) $entity,
            'entity_id' => $model?->getKey(),
            'old_value' => $old,
            'new_value' => $new,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'request_id' => request()->attributes->get('request_id'),
        ]);
    }
}
