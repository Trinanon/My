<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'username',
        'password_hash',
        'role',
    ];

    protected $hidden = ['password_hash', 'recovery_code_hash', 'remember_token'];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function loginLogs(): HasMany
    {
        return $this->hasMany(LoginLog::class);
    }

    public function riotAccounts(): HasMany
    {
        return $this->hasMany(RiotAccount::class);
    }

    public function savedCredentials(): HasMany
    {
        return $this->hasMany(SavedCredential::class);
    }

    public function issueRecoveryCode(): string
    {
        $recoveryCode = strtoupper(bin2hex(random_bytes(16)));
        $this->forceFill([
            'recovery_code_hash' => Hash::make($recoveryCode),
        ])->save();

        return $recoveryCode;
    }

    public function hasValidRecoveryCode(string $recoveryCode): bool
    {
        return is_string($this->recovery_code_hash)
            && Hash::check($recoveryCode, $this->recovery_code_hash);
    }
}
