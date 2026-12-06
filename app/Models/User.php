<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'username', 'email', 'phone', 'password',
        'state', 'bio', 'occupation', 'gender', 'dob',
        'avatar_url', 'visibility', 'notification_settings',
        'privacy_settings', 'language', 'role', 'is_banned', 'ban_reason', 'is_shadow_banned',
        'two_factor_enabled', 'two_factor_code', 'two_factor_code_expires_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notification_settings' => 'array',
            'privacy_settings' => 'array',
            'is_banned'        => 'boolean',
            'is_shadow_banned' => 'boolean',
            'two_factor_enabled' => 'boolean',
            'two_factor_code_expires_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(PostLike::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PostVote::class);
    }
}
