<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $guarded = [];

    /**
     * Record a legislative audit event in SQLite.
     */
    public static function logEvent(
        string $action,
        string $details,
        ?Record $record = null,
        ?string $actorRole = null,
        ?string $ipAddress = null
    ): self {
        return static::create([
            'record_id' => $record?->id,
            'action' => $action,
            'actor_role' => $actorRole ?? self::currentRoleLabel(),
            'document_label' => $record?->fullCode(),
            'details' => $details,
            'ip_address' => $ipAddress ?? request()?->ip() ?? '127.0.0.1',
        ]);
    }

    /**
     * Resolve the human-readable label for the authenticated user and role.
     */
    public static function currentRoleLabel(): string
    {
        $user = auth()->user();
        if ($user instanceof User) {
            return $user->name.' ('.$user->roleShortLabel().')';
        }

        return 'System';
    }
}
