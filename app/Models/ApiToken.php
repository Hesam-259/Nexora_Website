<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiToken extends Model
{
    protected $fillable = ['user_id', 'name', 'token_hash', 'abilities', 'last_used_at', 'expires_at', 'revoked_at'];

    protected function casts(): array
    {
        return ['abilities' => 'array', 'last_used_at' => 'datetime', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isUsable(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }
        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return $this->user !== null && $this->user->status === 'active';
    }

    /** Empty or null abilities never mean unrestricted access. */
    public function hasAbility(string $ability): bool
    {
        $abilities = $this->abilities;
        if (! is_array($abilities) || $abilities === []) {
            return false;
        }

        return in_array('*', $abilities, true) || in_array($ability, $abilities, true);
    }
}
