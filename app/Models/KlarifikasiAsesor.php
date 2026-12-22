<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KlarifikasiAsesor extends Model
{
    protected $table = 'klarifikasi_asesor';

    protected $fillable = [
        'pengajuan_akreditasi_id',
        'akses_asesor_id',
        'butir_instrumen_id',
        'kode_butir',
        'pertanyaan_asesor',
        'jawaban_prodi',
        'dokumen_bukti_id',
        'dijawab_oleh',
        'dijawab_pada',
    ];

    protected function casts(): array
    {
        return [
            'dijawab_pada' => 'datetime',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanAkreditasi::class, 'pengajuan_akreditasi_id');
    }

    public function aksesAsesor(): BelongsTo
    {
        return $this->belongsTo(AksesAsesor::class, 'akses_asesor_id');
    }

    public function butir(): BelongsTo
    {
        return $this->belongsTo(ButirInstrumen::class, 'butir_instrumen_id');
    }

    public function dokumenBukti(): BelongsTo
    {
        return $this->belongsTo(DokumenBukti::class, 'dokumen_bukti_id');
    }

    public function penjawab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dijawab_oleh');
    }
}
