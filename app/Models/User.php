<?php

namespace App\Models;

use App\Enums\SystemRole;
use BezhanSalleh\FilamentShield\Traits\HasPanelShield;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Traits\HasRoles;
use Tapp\FilamentInvite\Notifications\SetPassword;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    use HasFactory, HasPanelShield, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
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

    public function client(): HasOne
    {
        return $this->hasOne(Client::class, 'user_id', 'id');
    }

    public function calonJf(): HasOne
    {
        return $this->hasOne(CalonJf::class, 'user_id', 'id');
    }

    public function ukomApplications(): HasMany
    {
        return $this->hasMany(UkomApplication::class);
    }

    public function isActiveClient(): bool
    {
        return $this->hasSystemRole(SystemRole::Client) && ! is_null($this->client);
    }

    public function isActiveCalonJf(): bool
    {
        return $this->hasSystemRole(SystemRole::CalonJf) && ! is_null($this->calonJf);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasSystemRole(SystemRole::SuperAdmin);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasAnySystemRole(
            SystemRole::SuperAdmin,
            SystemRole::Admin,
            SystemRole::AdminRegional,
            SystemRole::AdminPusat,
            SystemRole::AdminSdmBphn,
            SystemRole::AdminInstansi,
            SystemRole::Verifier,
        ) || $this->isActiveClient() || $this->isActiveCalonJf();
    }

    public function hasSystemRole(SystemRole $role): bool
    {
        return $this->hasRole($role->value);
    }

    public function hasAnySystemRole(SystemRole ...$roles): bool
    {
        return $this->hasRole(array_map(fn ($r) => $r->value, $roles));
    }

    public function getResetPasswordUrl(string $token, array $parameters = []): string
    {
        return URL::signedRoute(
            'filament.admin.auth.password-reset.reset',
            [
                'email' => $this->email,
                'token' => $token,
                ...$parameters,
            ],
        );
    }

    public function sendPasswordSetNotification($token): void
    {
        Notification::send($this, new SetPassword($token));
    }

    public function adminAccesses(): HasMany
    {
        return $this->hasMany(AdminAccess::class, 'user_id', 'id');
    }

    public function verifierAccesses(): HasMany
    {
        return $this->hasMany(VerifierAccess::class, 'user_id', 'id');
    }
}
