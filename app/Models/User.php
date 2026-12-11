<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_SUPERVISOR = 'supervisor';
    public const ROLE_CONDUCTOR = 'conductor';
    public const ROLE_BASCULA = 'bascula';

    /** @var list<string> */
    public const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_SUPERVISOR,
        self::ROLE_CONDUCTOR,
        self::ROLE_BASCULA,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'placa',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSupervisor(): bool
    {
        return $this->role === self::ROLE_SUPERVISOR;
    }

    public function isConductor(): bool
    {
        return $this->role === self::ROLE_CONDUCTOR;
    }

    public function isBascula(): bool
    {
        return $this->role === self::ROLE_BASCULA;
    }

    /**
     * Ruta de inicio según el rol del usuario.
     */
    public function homeRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'admin.index',
            self::ROLE_SUPERVISOR => 'supervisor.index',
            self::ROLE_CONDUCTOR => 'conductor.index',
            self::ROLE_BASCULA => 'bascula.index',
            default => 'login',
        };
    }

    /**
     * Registros en los que el usuario participó como supervisor.
     */
    public function registrosComoSupervisor(): HasMany
    {
        return $this->hasMany(RegistroCosecha::class, 'supervisor_id');
    }

    /**
     * Registros en los que el usuario participó como conductor.
     */
    public function registrosComoConductor(): HasMany
    {
        return $this->hasMany(RegistroCosecha::class, 'conductor_id');
    }
}
