<?php

namespace App;

use App\Models\PushToken;
use App\Models\Role;
use App\Models\UserConfig;
use App\Notifiable as AppNotifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Activitylog\Traits\CausesActivity;

class User extends Authenticatable
{
    use AppNotifiable;
    use CausesActivity;

    protected $fillable = [
        'name', 'email', 'password', 'role_id', 'wilayah_type', 'wilayah_id', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active'         => 'boolean',
    ];

    // ─── Relations ───────────────────────────────────────────────

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function configs()
    {
        return $this->hasMany(UserConfig::class, 'id_user', 'id');
    }

    public function config()
    {
        return $this->hasOne(UserConfig::class, 'id_user', 'id');
    }

    public function pushTokens()
    {
        return $this->hasMany(PushToken::class);
    }

    // ─── Role Helpers ─────────────────────────────────────────────

    public function isSuperAdmin(): bool
    {
        return $this->role && $this->role->slug === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return $this->role && in_array($this->role->slug, ['super_admin', 'admin']);
    }

    public function hasRole(string $slug): bool
    {
        return $this->role && $this->role->slug === $slug;
    }

    public function hasLevel(string $level): bool
    {
        return $this->role && $this->role->level === $level;
    }

    public function getRoleSlug(): ?string
    {
        return $this->role->slug ?? null;
    }

    // ─── Wilayah Helpers ─────────────────────────────────────────

    public function wilayah()
    {
        if (!$this->wilayah_type || !$this->wilayah_id) return null;
        return app($this->wilayah_type)::find($this->wilayah_id);
    }

    // ─── Queries ─────────────────────────────────────────────────

    public static function getUsers(?string $search = null)
    {
        $query = static::with('role')->orderBy('name');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }
        return $query;
    }

    public function receivesBroadcastNotificationsOn()
    {
        return 'App.User.' . $this->id;
    }
}
