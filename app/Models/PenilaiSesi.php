<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PenilaiSesi extends Model
{
    protected $table = 'penilai_sesi';

    protected $fillable = [
        'sesi_penilaian_id',
        'user_id',
        'peran',
        'nomor_surat_tugas',
        'token_surat_tugas',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $penilai): void {
            if (blank($penilai->token_surat_tugas)) {
                $penilai->token_surat_tugas = Str::random(40);
            }

            $penilai->validasiPenugasan();
        });

        static::updating(function (self $penilai): void {
            $penilai->validasiPenugasan();
        });
    }

    public function sesiPenilaian(): BelongsTo
    {
        return $this->belongsTo(SesiPenilaian::class, 'sesi_penilaian_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Aturan konflik kepentingan & bentrok jadwal AMI:
     * 1. Auditor / asesor tidak boleh bertugas pada prodi atau fakultas homebase-nya sendiri.
     * 2. Auditor yang sama tidak boleh ditugaskan pada dua sesi berbeda di tanggal dan sesi waktu (pagi/siang) yang sama.
     */
    public function validasiPenugasan(): void
    {
        $sesi = SesiPenilaian::with('prodi')->find($this->sesi_penilaian_id);
        $user = User::find($this->user_id);

        if (! $sesi || ! $user) {
            return;
        }

        // 1. Cek konflik kepentingan homebase (prodi atau fakultas sama)
        if ($user->prodi_id && (int) $user->prodi_id === (int) $sesi->prodi_id) {
            throw new \DomainException("Konflik kepentingan: {$user->name} berasal dari prodi homebase yang sama ({$sesi->prodi?->nama}).");
        }

        if ($user->unit_id && $sesi->prodi && (int) $user->unit_id === (int) $sesi->prodi->unit_id) {
            throw new \DomainException("Konflik kepentingan: {$user->name} bertugas pada fakultas/UPPS yang sama dengan prodi yang diaudit ({$sesi->prodi->nama}).");
        }

        // 2. Cek bentrok jadwal visitasi (tanggal + sesi pagi/siang)
        if ($sesi->tanggal_visitasi && $sesi->sesi_waktu) {
            $bentrok = static::query()
                ->where('user_id', $this->user_id)
                ->where('sesi_penilaian_id', '!=', $this->sesi_penilaian_id)
                ->when($this->exists, fn ($q) => $q->where('id', '!=', $this->id))
                ->whereHas('sesiPenilaian', function ($q) use ($sesi): void {
                    $q->whereDate('tanggal_visitasi', $sesi->tanggal_visitasi->toDateString())
                        ->where('sesi_waktu', $sesi->sesi_waktu);
                })
                ->with('sesiPenilaian.prodi')
                ->first();

            if ($bentrok) {
                $prodiLain = $bentrok->sesiPenilaian?->prodi?->nama ?? 'prodi lain';
                throw new \DomainException("Bentrok jadwal: {$user->name} sudah ditugaskan pada {$prodiLain} di tanggal {$sesi->tanggal_visitasi->format('d M Y')} sesi {$sesi->sesi_waktu}.");
            }
        }
    }
}
