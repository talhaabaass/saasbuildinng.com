<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** True for any role defined in config/roles.php (these may sign in to the admin panel). */
    public function isStaff(): bool
    {
        return array_key_exists((string) $this->role, config('roles.roles', []));
    }

    public function roleLabel(): string
    {
        return config("roles.roles.{$this->role}.label", ucfirst((string) $this->role));
    }

    /** @return array<int,string> */
    public function permissions(): array
    {
        return config("roles.roles.{$this->role}.permissions", []);
    }

    /** True when the user holds ANY of the given permissions. */
    public function hasPermission(string ...$permissions): bool
    {
        $have = $this->permissions();

        if (in_array('*', $have, true)) {
            return true;
        }

        return (bool) array_intersect($permissions, $have);
    }
}
