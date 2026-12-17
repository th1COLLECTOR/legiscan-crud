<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_SECRETARIAT = 'secretariat';

    public const ROLE_COUNCIL = 'council';

    /**
     * Canonical role definitions and display metadata.
     *
     * @var array<string, array{key: string, label: string, subtitle: string, full: string, badge: string}>
     */
    public const ROLES = [
        self::ROLE_ADMIN => [
            'key' => self::ROLE_ADMIN,
            'label' => 'System Administrator',
            'subtitle' => 'Full Access',
            'full' => 'System Administrator (Full Access)',
            'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        ],
        self::ROLE_SECRETARIAT => [
            'key' => self::ROLE_SECRETARIAT,
            'label' => 'SB Secretary',
            'subtitle' => 'Secretariat',
            'full' => 'SB Secretary / Secretariat',
            'badge' => 'bg-sky-100 text-sky-800 border-sky-200',
        ],
        self::ROLE_COUNCIL => [
            'key' => self::ROLE_COUNCIL,
            'label' => 'Council Member',
            'subtitle' => 'Read-Only',
            'full' => 'Council Member (Read-Only Viewer)',
            'badge' => 'bg-slate-100 text-slate-700 border-slate-200',
        ],
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSecretariat(): bool
    {
        return $this->role === self::ROLE_SECRETARIAT;
    }

    public function isCouncil(): bool
    {
        return $this->role === self::ROLE_COUNCIL;
    }

    /**
     * @return array{key: string, label: string, subtitle: string, full: string, badge: string}
     */
    public function roleMeta(): array
    {
        return self::ROLES[$this->role] ?? self::ROLES[self::ROLE_COUNCIL];
    }

    public function roleLabel(): string
    {
        return $this->roleMeta()['full'];
    }

    public function roleShortLabel(): string
    {
        return $this->roleMeta()['label'];
    }

    public function roleSubtitle(): string
    {
        return $this->roleMeta()['subtitle'];
    }
}
