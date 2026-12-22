<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AksesAsesor extends Model
{
    protected $table = 'akses_asesor';

    protected $fillable = [
        'pengajuan_akreditasi_id',
        'nama_asesor',
        'instansi',
        'email',
        'token',
        'kode_pin',
        'berlaku_mulai',
        'berlaku_sampai',
        'setuju_kerahasiaan_pada',
        'izinkan_unduh',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'berlaku_mulai' => 'datetime',
            'berlaku_sampai' => 'datetime',
            'setuju_kerahasiaan_pada' => 'datetime',
            'izinkan_unduh' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $a): void {
            if (blank($a->token)) {
                $a->token = Str::random(48);
            }
            if (blank($a->kode_pin)) {
                $a->kode_pin = (string) random_int(100000, 999999);
            }
        });
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanAkreditasi::class, 'pengajuan_akreditasi_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(LogAksesAsesor::class, 'akses_asesor_id')->latest('diakses_pada');
    }

    public function klarifikasi(): HasMany
    {
        return $this->hasMany(KlarifikasiAsesor::class, 'akses_asesor_id');
    }

    public function masihBerlaku(): bool
    {
        if (! $this->aktif) {
            return false;
        }
        $now = now();

        return $now->between($this->berlaku_mulai, $this->berlaku_sampai);
    }

    public function urlPortal(): string
    {
        return url("/asesor/{$this->token}");
    }
}
