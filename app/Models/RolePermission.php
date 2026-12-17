<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class RolePermission extends Model
{
    protected $guarded = [];

    /**
     * @var array<int, string>
     */
    public const ROLES = [
        User::ROLE_ADMIN,
        User::ROLE_SECRETARIAT,
        User::ROLE_COUNCIL,
    ];

    /**
     * Capabilities strictly governed by System Administrator route middleware.
     *
     * @var array<int, string>
     */
    public const ADMIN_ONLY_CAPABILITIES = [
        'audit_trail',
        'rbac_manage',
        'backup_diagnostics',
    ];

    /**
     * Default RBAC capability matrix across the 3 canonical roles.
     *
     * @var array<int, array{key: string, module: string, admin: bool, secretariat: bool, council: bool}>
     */
    public const DEFAULT_MATRIX = [
        [
            'key' => 'dashboard',
            'module' => 'Dashboard Metrics & Recent Records',
            'admin' => true,
            'secretariat' => true,
            'council' => true,
        ],
        [
            'key' => 'archive_view',
            'module' => 'Search, Archive & Document Viewing',
            'admin' => true,
            'secretariat' => true,
            'council' => true,
        ],
        [
            'key' => 'reports_print',
            'module' => 'Monthly Reports & Print Summaries',
            'admin' => true,
            'secretariat' => true,
            'council' => true,
        ],
        [
            'key' => 'encode_upload',
            'module' => 'Encode & Upload Scanned Documents',
            'admin' => true,
            'secretariat' => true,
            'council' => false,
        ],
        [
            'key' => 'split_verify',
            'module' => 'Split-Screen Verify & AI/OCR Simulator',
            'admin' => true,
            'secretariat' => true,
            'council' => false,
        ],
        [
            'key' => 'erratum_duplicates',
            'module' => 'Duplicate Review & Erratum Holds',
            'admin' => true,
            'secretariat' => true,
            'council' => false,
        ],
        [
            'key' => 'delete_records',
            'module' => 'Delete Legislative Records',
            'admin' => true,
            'secretariat' => false,
            'council' => false,
        ],
        [
            'key' => 'audit_trail',
            'module' => 'System Audit Trail',
            'admin' => true,
            'secretariat' => false,
            'council' => false,
        ],
        [
            'key' => 'rbac_manage',
            'module' => 'Users & Roles (RBAC) Management',
            'admin' => true,
            'secretariat' => false,
            'council' => false,
        ],
        [
            'key' => 'backup_diagnostics',
            'module' => 'Settings & SQLite Backup Export',
            'admin' => true,
            'secretariat' => false,
            'council' => false,
        ],
    ];

    protected function casts(): array
    {
        return [
            'allowed' => 'boolean',
        ];
    }

    /**
     * Return the current permissions matrix merged with SQLite overrides.
     *
     * @return array<int, array{key: string, module: string, admin: bool, secretariat: bool, council: bool}>
     */
    public static function matrix(): array
    {
        $overrides = [];

        if (Schema::hasTable('role_permissions')) {
            foreach (static::query()->get(['role', 'capability', 'allowed']) as $row) {
                $overrides[$row->capability][$row->role] = (bool) $row->allowed;
            }
        }

        return array_map(static function (array $row) use ($overrides): array {
            $key = $row['key'];

            // Enforce hard role boundaries so admin never loses core access and
            // admin-only system modules cannot be delegated via matrix tampering.
            $row[User::ROLE_ADMIN] = true;

            foreach ([User::ROLE_SECRETARIAT, User::ROLE_COUNCIL] as $role) {
                if (in_array($key, self::ADMIN_ONLY_CAPABILITIES, true)) {
                    $row[$role] = false;
                    continue;
                }

                if ($role === User::ROLE_COUNCIL && in_array($key, ['encode_upload', 'split_verify', 'erratum_duplicates', 'delete_records'], true)) {
                    $row[$role] = false;
                    continue;
                }

                if (isset($overrides[$key][$role])) {
                    $row[$role] = $overrides[$key][$role];
                }
            }

            return $row;
        }, self::DEFAULT_MATRIX);
    }

    /**
     * Check whether a role is currently allowed a given capability key.
     */
    public static function allows(string $role, string $capability): bool
    {
        foreach (self::matrix() as $row) {
            if ($row['key'] === $capability) {
                return (bool) ($row[$role] ?? false);
            }
        }

        return false;
    }

    /**
     * Check whether a role has at least one write-level capability enabled.
     */
    public static function canWrite(string $role): bool
    {
        $matrix = collect(self::matrix())->keyBy('key');

        foreach (['encode_upload', 'split_verify', 'erratum_duplicates', 'delete_records'] as $cap) {
            if ((bool) ($matrix[$cap][$role] ?? false)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Persist updated permissions matrix from the Administrator RBAC form.
     *
     * @param  array<string, array<string, mixed>>  $submitted
     */
    public static function saveMatrix(array $submitted): void
    {
        foreach (self::DEFAULT_MATRIX as $row) {
            $capability = $row['key'];

            if (in_array($capability, self::ADMIN_ONLY_CAPABILITIES, true)) {
                continue;
            }

            foreach ([User::ROLE_SECRETARIAT, User::ROLE_COUNCIL] as $role) {
                if ($role === User::ROLE_COUNCIL && in_array($capability, ['encode_upload', 'split_verify', 'erratum_duplicates', 'delete_records'], true)) {
                    continue;
                }

                $allowed = ! empty($submitted[$capability][$role]);

                static::query()->updateOrCreate(
                    ['role' => $role, 'capability' => $capability],
                    ['allowed' => $allowed]
                );
            }
        }
    }

    /**
     * Clear stored overrides and restore the default matrix.
     */
    public static function resetToDefaults(): void
    {
        if (Schema::hasTable('role_permissions')) {
            static::query()->delete();
        }
    }
}
