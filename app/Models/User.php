<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Username;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'username', 'password'])]
#[Hidden(['password', 'remember_token', 'session_version'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    public const string ADMIN_FACTOR_SESSION_KEY = 'admin_two_factor_revision';

    /** @use HasFactory<UserFactory> */
    use HasFactory, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, Notifiable;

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
            'kader_id' => 'integer',
            'status_aktif' => 'boolean',
            'wajib_ganti_password' => 'boolean',
        ];
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->username;
    }

    public function adminFactorRevision(): ?string
    {
        $storedSecret = $this->getRawOriginal('app_authentication_secret');

        return is_string($storedSecret) && $storedSecret !== '' ? hash('sha256', $storedSecret) : null;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->exists || $this->isDirty($this->getKeyName())) {
            return false;
        }

        $panelId = $panel->getId();
        if (! in_array($panelId, ['admin', 'kader'], true)) {
            return false;
        }

        if ($panelId === 'kader' && config('balai.kader_panel_enabled') !== true) {
            return false;
        }

        $accountQuery = $this->newQuery()
            ->whereKey($this->getRawOriginal($this->getKeyName()))
            ->where('status_aktif', true);

        if ($panelId === 'admin') {
            return $accountQuery->where('role', 'admin')->whereNull('kader_id')->exists();
        }

        return $accountQuery->where('role', 'kader')
            ->whereNotNull('kader_id')
            ->whereHas('kader')
            ->exists();
    }

    /** @return Attribute<string, mixed> */
    protected function username(): Attribute
    {
        return Attribute::make(set: fn (mixed $value): string => Username::validated($value));
    }

    /** @return BelongsTo<Kader, $this> */
    public function kader(): BelongsTo
    {
        return $this->belongsTo(Kader::class);
    }

    /** @return HasMany<AuditLog, $this> */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
