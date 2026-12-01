<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'permissions', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Modules an account can be limited to, taken from config/admin.php.
     *
     * @return array<string, string>
     */
    public static function modules(): array
    {
        return collect(config('admin.modules'))->map(fn (array $module): string => $module['label'])->all();
    }

    public function isActiveAdmin(): bool
    {
        return $this->is_admin === true && $this->status !== false;
    }

    public function hasFullAccess(): bool
    {
        return $this->permissions === null;
    }

    public function canAccessModule(string $module): bool
    {
        return $this->isActiveAdmin()
            && ($this->hasFullAccess() || in_array($module, $this->permissions, true));
    }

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
            'is_admin' => 'boolean',
            'status' => 'boolean',
            'permissions' => 'array',
        ];
    }
}
