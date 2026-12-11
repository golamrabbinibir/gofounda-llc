<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    // role/status are deliberately NOT mass-assignable.
    protected $fillable = ['name', 'email', 'password', 'phone', 'country'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'permissions' => 'array',
            'password' => 'hashed',
        ];
    }

    /** Client self top-up: per-client switch (set by admin) overrides the site-wide CLIENT_TOPUP setting. */
    public function canTopup(): bool
    {
        return $this->topup_enabled === null ? (bool) config('app.self_topup') : (bool) $this->topup_enabled;
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin'], true);
    }

    /** Admins can open everything. Staff only what the owner ticked for them. */
    public function hasPermission(string $key): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->role === 'staff' && in_array($key, $this->permissions ?? \App\Support\Permissions::DEFAULT_STAFF, true);
    }

    /** First admin page this person may open. */
    public function adminHome(): string
    {
        if ($this->isAdmin()) {
            return route('admin.dashboard');
        }
        foreach (\App\Support\Permissions::HOME as $key => $route) {
            if ($this->hasPermission($key)) {
                return route($route);
            }
        }

        return route('home');
    }

    public function isStaffOrAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin', 'staff'], true);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function unreadNotificationCount(): int
    {
        return $this->appNotifications()->whereNull('read_at')->count();
    }
}
