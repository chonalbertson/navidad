<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Draw;
use App\Models\DrawAuditLog;
use App\Models\Event;
use App\Models\Family;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    /**
     * Record a general system or domain audit log entry.
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function log(
        string $action,
        ?Model $auditable = null,
        array $oldValues = [],
        array $newValues = [],
        ?int $familyId = null,
        ?int $userId = null,
        ?int $familyMemberId = null,
    ): AuditLog {
        $resolvedFamilyId = $familyId
            ?? ($auditable !== null && isset($auditable->family_id) ? (int) $auditable->family_id : null)
            ?? ($auditable instanceof Family ? (int) $auditable->id : null)
            ?? Auth::user()?->current_family_id;

        $resolvedUserId = $userId ?? Auth::id();

        $request = app()->bound('request') ? request() : null;

        return AuditLog::create([
            'family_id' => $resolvedFamilyId,
            'user_id' => $resolvedUserId,
            'family_member_id' => $familyMemberId,
            'action' => $action,
            'auditable_type' => $auditable !== null ? $auditable->getMorphClass() : null,
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 500) : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Record a specialized audit log entry for Secret Santa draw operations.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function logDrawAction(
        Event $event,
        string $action,
        ?Draw $draw = null,
        array $metadata = [],
        ?int $userId = null,
        string $algorithmVersion = 'v1.0-csprng-backtrack-mrv',
    ): DrawAuditLog {
        $request = app()->bound('request') ? request() : null;

        return DrawAuditLog::create([
            'family_id' => $event->family_id,
            'event_id' => $event->id,
            'draw_id' => $draw?->id,
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'algorithm_version' => $draw?->algorithm_version ?? $algorithmVersion,
            'metadata' => $metadata ?: null,
            'ip_address' => $request?->ip(),
            'created_at' => now(),
        ]);
    }
}
