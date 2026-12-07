<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use OTPHP\TOTP;
use ParagonIE\ConstantTime\Base32;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    public const MAX_LOGIN_ATTEMPTS = 5;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'profile_photo',
        'google_id',
        'mfa_enabled',
        'mfa_secret',
        'login_attempts',
        'locked_until',
        'phone',
        'theme', // Added for theme preference
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'mfa_secret',
    ];

    protected function casts(): array
    {
        return [
            'locked_until' => 'datetime',
            'password' => 'hashed',
            'mfa_enabled' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function homeRoute(): string
    {
        return $this->isAdmin() ? 'admin.plants.index' : 'dashboard';
    }

    /**
     * Generate a new MFA secret and store it.
     */
    public function generateMfaSecret(): string
    {
        $secret = Base32::encodeUpper(random_bytes(10));
        $this->mfa_secret = $secret;
        $this->save();
        return $secret;
    }

    /**
     * Get the TOTP object for this user.
     */
    public function getTotp(): ?TOTP
    {
        if (!$this->mfa_secret) {
            return null;
        }
        return TOTP::create($this->mfa_secret);
    }

    /**
     * Verify a TOTP code.
     */
    public function verifyMfaCode(string $code): bool
    {
        $totp = $this->getTotp();
        if (!$totp) {
            return false;
        }
        return $totp->verify($code);
    }

    /**
     * Enable MFA for the user.
     */
    public function enableMfa(): void
    {
        $this->mfa_enabled = true;
        $this->save();
    }

    /**
     * Disable MFA for the user.
     */
    public function disableMfa(): void
    {
        $this->mfa_enabled = false;
        $this->mfa_secret = null;
        $this->save();
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    /**
     * Get profile photo URL — falls back to generated initials avatar.
     */
    public function getProfilePhotoUrlAttribute(): string
    {
        $privateDisk = config('filesystems.private_disk', 'local');
        if ($this->profile_photo && (Storage::disk($privateDisk)->exists($this->profile_photo) || Storage::disk('public')->exists($this->profile_photo))) {
            return route('profile.photo');
        }

        // Fallback: UI Avatars (no backend needed)
        $name = urlencode($this->name);

        return "https://ui-avatars.com/api/?name={$name}&background=7BBD5E&color=0C0D0A&size=128";
    }

    /*
    |--------------------------------------------------------------------------
    | Account lockout helpers
    |--------------------------------------------------------------------------
    */

    public function isLocked(): bool
    {
        return $this->locked_until && $this->locked_until->isFuture();
    }

    public function incrementLoginAttempts(): void
    {
        $this->increment('login_attempts');

        if ($this->login_attempts >= self::MAX_LOGIN_ATTEMPTS) {
            $this->update(['locked_until' => now()->addMinutes(15)]);
        }
    }

    public function clearLoginAttempts(): void
    {
        $this->update([
            'login_attempts' => 0,
            'locked_until' => null,
        ]);
    }

    /**
     * Get the user's scans
     */
    public function scans(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Scan::class);
    }

    /**
     * Get the user's herbal intakes
     */
    public function intakes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Intake::class);
    }

    /**
     * Get the user's notifications
     */
    public function notifications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
