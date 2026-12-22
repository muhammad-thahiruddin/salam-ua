<?php

namespace App\Models;

use App\Enums\JenisAkreditasi;
use App\Enums\PeringkatAkreditasi;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class StatusAkreditasi extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'status_akreditasi';

    protected $fillable = [
        'jenis',
        'prodi_id',
        'lembaga_akreditasi_id',
        'peringkat',
        'nomor_sk',
        'tanggal_sk',
        'berlaku_sampai',
        'file_sk',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => JenisAkreditasi::class,
            'peringkat' => PeringkatAkreditasi::class,
            'tanggal_sk' => 'date',
            'berlaku_sampai' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'jenis',
                'prodi_id',
                'lembaga_akreditasi_id',
                'peringkat',
                'nomor_sk',
                'tanggal_sk',
                'berlaku_sampai',
                'file_sk',
                'catatan',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function lembagaAkreditasi(): BelongsTo
    {
        return $this->belongsTo(LembagaAkreditasi::class, 'lembaga_akreditasi_id');
    }

    /**
     * Sisa masa berlaku dalam satuan bulan (negatif jika sudah kedaluwarsa).
     */
    protected function sisaBulan(): Attribute
    {
        return Attribute::get(function (): ?int {
            if (! $this->berlaku_sampai) {
                return null;
            }

            $hariIni = Carbon::today();
            $akhir = $this->berlaku_sampai->copy()->startOfDay();

            return (int) floor($hariIni->diffInMonths($akhir, false));
        });
    }

    /**
     * Level peringatan masa berlaku SK:
     * - abu    : kedaluwarsa (berlaku_sampai < hari ini)
     * - merah  : kurang dari 12 bulan
     * - kuning : 12 s.d. < 24 bulan
     * - hijau  : >= 24 bulan
     */
    protected function levelPeringatan(): Attribute
    {
        return Attribute::get(function (): string {
            if (! $this->berlaku_sampai) {
                return 'abu';
            }

            $hariIni = Carbon::today();
            $akhir = $this->berlaku_sampai->copy()->startOfDay();

            if ($akhir->lt($hariIni)) {
                return 'abu';
            }

            if ($akhir->lt($hariIni->copy()->addMonths(12))) {
                return 'merah';
            }

            if ($akhir->lt($hariIni->copy()->addMonths(24))) {
                return 'kuning';
            }

            return 'hijau';
        });
    }

    public function warnaPeringatan(): string
    {
        return match ($this->level_peringatan) {
            'merah' => 'danger',
            'kuning' => 'warning',
            'hijau' => 'success',
            default => 'gray',
        };
    }

    public function labelPeringatan(): string
    {
        return match ($this->level_peringatan) {
            'merah' => '< 12 bulan',
            'kuning' => '< 24 bulan',
            'hijau' => 'Aman',
            default => 'Kedaluwarsa',
        };
    }
}
