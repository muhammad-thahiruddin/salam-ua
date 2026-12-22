<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogAksesAsesor extends Model
{
    protected $table = 'log_akses_asesor';

    protected $fillable = [
        'akses_asesor_id',
        'aksi',
        'dokumen_bukti_id',
        'kode_butir',
        'ip_address',
        'user_agent',
        'diakses_pada',
    ];

    protected function casts(): array
    {
        return [
            'diakses_pada' => 'datetime',
        ];
    }

    public function aksesAsesor(): BelongsTo
    {
        return $this->belongsTo(AksesAsesor::class, 'akses_asesor_id');
    }

    public function dokumenBukti(): BelongsTo
    {
        return $this->belongsTo(DokumenBukti::class, 'dokumen_bukti_id');
    }
}
