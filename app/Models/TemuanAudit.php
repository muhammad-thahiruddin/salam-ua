<?php

namespace App\Models;

use App\Enums\KategoriTemuan;
use App\Enums\StatusTemuan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class TemuanAudit extends Model
{
    use LogsActivity;

    protected $table = 'temuan_audit';

    protected $fillable = [
        'sesi_penilaian_id',
        'butir_instrumen_id',
        'standar_spmi_id',
        'kode_temuan',
        'kategori',
        'uraian_temuan',
        'referensi_standar',
        'akar_masalah',
        'rencana_perbaikan',
        'rencana_pencegahan',
        'penanggung_jawab',
        'tenggat_perbaikan',
        'status',
        'bukti_penyelesaian_id',
        'catatan_verifikasi',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'kategori' => KategoriTemuan::class,
            'status' => StatusTemuan::class,
            'tenggat_perbaikan' => 'date',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $temuan): void {
            if (blank($temuan->kode_temuan)) {
                $sesi = SesiPenilaian::with('prodi')->find($temuan->sesi_penilaian_id);
                $kodeProdi = $sesi?->prodi?->kode ?? 'UA';
                $tahun = $sesi?->siklusAmi?->tahun_ts ?? now()->year;
                $prefix = "TMN-{$kodeProdi}-{$tahun}-";
                $urut = static::where('kode_temuan', 'like', "{$prefix}%")->count() + 1;
                $temuan->kode_temuan = $prefix . str_pad((string) $urut, 2, '0', STR_PAD_LEFT);
            }

            if (blank($temuan->dibuat_oleh) && auth()->check()) {
                $temuan->dibuat_oleh = auth()->id();
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['kode_temuan', 'kategori', 'status', 'tenggat_perbaikan', 'diverifikasi_oleh'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function sesiPenilaian(): BelongsTo
    {
        return $this->belongsTo(SesiPenilaian::class, 'sesi_penilaian_id');
    }

    public function butir(): BelongsTo
    {
        return $this->belongsTo(ButirInstrumen::class, 'butir_instrumen_id');
    }

    public function standarSpmi(): BelongsTo
    {
        return $this->belongsTo(StandarSpmi::class, 'standar_spmi_id');
    }

    public function buktiPenyelesaian(): BelongsTo
    {
        return $this->belongsTo(DokumenBukti::class, 'bukti_penyelesaian_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function konfirmasi(): void
    {
        $this->update(['status' => StatusTemuan::Dikonfirmasi]);
    }

    public function simpanPtk(string $akarMasalah, string $rencanaPerbaikan, ?string $rencanaPencegahan, ?string $pj, ?string $tenggat): void
    {
        $this->update([
            'akar_masalah' => $akarMasalah,
            'rencana_perbaikan' => $rencanaPerbaikan,
            'rencana_pencegahan' => $rencanaPencegahan,
            'penanggung_jawab' => $pj,
            'tenggat_perbaikan' => $tenggat,
            'status' => StatusTemuan::PtkDisusun,
        ]);
    }

    public function ajukanVerifikasi(?int $buktiId = null): void
    {
        $this->update([
            'bukti_penyelesaian_id' => $buktiId ?? $this->bukti_penyelesaian_id,
            'status' => StatusTemuan::MenungguVerifikasi,
        ]);
    }

    public function verifikasiSelesai(User $verifikator, ?string $catatan = null): void
    {
        $this->update([
            'status' => StatusTemuan::Selesai,
            'diverifikasi_oleh' => $verifikator->id,
            'diverifikasi_pada' => now(),
            'catatan_verifikasi' => $catatan,
        ]);
    }

    public function kembalikanPerbaikan(User $verifikator, string $catatan): void
    {
        $this->update([
            'status' => StatusTemuan::DalamPerbaikan,
            'diverifikasi_oleh' => $verifikator->id,
            'diverifikasi_pada' => now(),
            'catatan_verifikasi' => $catatan,
        ]);
    }
}
