<?php

namespace App\Models;

use App\Enums\TipePenyimpananBukti;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VersiBukti extends Model
{
    protected $table = 'versi_bukti';

    protected $fillable = [
        'dokumen_bukti_id',
        'nomor_versi',
        'tipe_penyimpanan',
        'path_file',
        'url_eksternal',
        'status_tautan',
        'terakhir_dicek_pada',
        'catatan_perubahan',
        'diunggah_oleh',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'tipe_penyimpanan' => TipePenyimpananBukti::class,
            'is_aktif' => 'boolean',
            'terakhir_dicek_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $versi): void {
            if (blank($versi->nomor_versi)) {
                $max = static::where('dokumen_bukti_id', $versi->dokumen_bukti_id)->max('nomor_versi') ?? 0;
                $versi->nomor_versi = $max + 1;
            }

            if (blank($versi->diunggah_oleh) && auth()->check()) {
                $versi->diunggah_oleh = auth()->id();
            }

            if ($versi->is_aktif) {
                static::where('dokumen_bukti_id', $versi->dokumen_bukti_id)
                    ->where('is_aktif', true)
                    ->update(['is_aktif' => false]);
            }
        });
    }

    public function dokumenBukti(): BelongsTo
    {
        return $this->belongsTo(DokumenBukti::class, 'dokumen_bukti_id');
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }
}
