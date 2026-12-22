<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SkorButir extends Model
{
    protected $table = 'skor_butir';

    protected $fillable = [
        'sesi_penilaian_id',
        'butir_instrumen_id',
        'skor_mandiri',
        'skor_auditor',
        'skor_asesor_1',
        'skor_asesor_2',
        'skor_otomatis',
        'is_na',
        'alasan_na',
        'catatan_prodi',
        'catatan_auditor',
        'catatan_asesor_1',
        'catatan_asesor_2',
        'catatan_rekonsiliasi',
        'daftar_tilik',
        'dinilai_oleh',
    ];

    protected function casts(): array
    {
        return [
            'skor_mandiri' => 'decimal:2',
            'skor_auditor' => 'decimal:2',
            'skor_asesor_1' => 'decimal:2',
            'skor_asesor_2' => 'decimal:2',
            'skor_otomatis' => 'decimal:2',
            'is_na' => 'boolean',
        ];
    }

    public function sesiPenilaian(): BelongsTo
    {
        return $this->belongsTo(SesiPenilaian::class, 'sesi_penilaian_id');
    }

    public function butir(): BelongsTo
    {
        return $this->belongsTo(ButirInstrumen::class, 'butir_instrumen_id');
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dinilai_oleh');
    }

    public function dokumenBukti(): BelongsToMany
    {
        return $this->belongsToMany(DokumenBukti::class, 'skor_butir_dokumen_bukti', 'skor_butir_id', 'dokumen_bukti_id')
            ->withTimestamps();
    }

    /**
     * Selisih absolut skor antara Asesor 1 dan Asesor 2 pada Simulasi Asesmen Kecukupan (AK).
     */
    public function selisihAsesor(): ?float
    {
        if ($this->skor_asesor_1 === null || $this->skor_asesor_2 === null) {
            return null;
        }

        return round(abs((float) $this->skor_asesor_1 - (float) $this->skor_asesor_2), 2);
    }

    /**
     * Penanda deviasi tinggi (>= 1.00) yang wajib direkonsiliasi oleh kedua asesor internal.
     */
    public function perluRekonsiliasi(): bool
    {
        $selisih = $this->selisihAsesor();

        return $selisih !== null && $selisih >= 1.0;
    }

    /**
     * Menetapkan skor hasil rekonsiliasi 2 asesor (default rerata) ke skor_auditor.
     */
    public function rekonsiliasi(?float $skorFinal = null, ?string $catatan = null, ?int $userId = null): float
    {
        if ($skorFinal === null) {
            if ($this->skor_asesor_1 !== null && $this->skor_asesor_2 !== null) {
                $skorFinal = round(((float) $this->skor_asesor_1 + (float) $this->skor_asesor_2) / 2, 2);
            } else {
                $skorFinal = (float) ($this->skor_asesor_1 ?? $this->skor_asesor_2 ?? $this->skor_auditor ?? 0);
            }
        }

        $skorFinal = max(0.0, min(4.0, round($skorFinal, 2)));

        $this->update([
            'skor_auditor' => $skorFinal,
            'catatan_rekonsiliasi' => $catatan ?: ($this->catatan_rekonsiliasi ?: 'Hasil rekonsiliasi rerata Asesor 1 & Asesor 2.'),
            'dinilai_oleh' => $userId ?? auth()->id(),
        ]);

        return $skorFinal;
    }

    /**
     * Skor efektif yang dipakai kalkulasi:
     * prioritas skor_auditor -> rerata Asesor 1 & 2 (Simulasi AK) -> skor_otomatis -> skor_mandiri.
     */
    public function skorEfektif(): ?float
    {
        if ($this->is_na) {
            return null;
        }

        if ($this->skor_auditor !== null) {
            return (float) $this->skor_auditor;
        }

        if ($this->skor_asesor_1 !== null && $this->skor_asesor_2 !== null) {
            return round(((float) $this->skor_asesor_1 + (float) $this->skor_asesor_2) / 2, 2);
        }

        if ($this->skor_otomatis !== null) {
            return (float) $this->skor_otomatis;
        }

        if ($this->skor_mandiri !== null) {
            return (float) $this->skor_mandiri;
        }

        return null;
    }
}
