<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'unit_id',
        'prodi_id',
        'nidn',
        'no_wa',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'unit_id', 'prodi_id', 'nidn', 'no_wa'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function bolehAksesPanelId(string $panelId): bool
    {
        return match ($panelId) {
            'admin' => $this->hasAnyRole(['super_admin', 'lpm', 'pimpinan_univ']),
            'unit' => $this->hasAnyRole(['super_admin', 'lpm', 'dekan', 'upm', 'kaprodi', 'gpm', 'unit_data']),
            'audit' => $this->hasAnyRole(['super_admin', 'lpm', 'auditor', 'asesor_internal']),
            default => false,
        };
    }

    public function urlPanelUtama(): ?string
    {
        if ($this->bolehAksesPanelId('admin')) {
            return '/admin';
        }

        if ($this->bolehAksesPanelId('unit')) {
            return '/unit';
        }

        if ($this->bolehAksesPanelId('audit')) {
            return '/audit';
        }

        return null;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->bolehAksesPanelId($panel->getId());
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }
}
