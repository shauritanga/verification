<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'phone', 'password', 'status', 'mfa_enabled', 'accepted_terms_at', 'accepted_privacy_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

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
            'mfa_enabled' => 'boolean',
            'accepted_terms_at' => 'datetime',
            'accepted_privacy_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function companyUsers()
    {
        return $this->hasMany(\App\Models\CompanyUser::class);
    }

    public function employee()
    {
        return $this->hasOne(\App\Models\Employee::class);
    }

    public function hasRole(string $role, ?int $companyId = null): bool
    {
        $query = $this->companyUsers()->where('role', $role)->where('status', 'active');

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        return $query->exists();
    }

    public function isPlatformAdmin(): bool
    {
        return $this->hasRole('platform_admin');
    }
}
