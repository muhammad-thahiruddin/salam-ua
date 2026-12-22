<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TagButirBukti extends Model
{
    protected $table = 'tag_butir_bukti';

    protected $fillable = [
        'dokumen_bukti_id',
        'lembaga_akreditasi_id',
        'kode_butir',
        'keterangan',
    ];

    public function dokumenBukti(): BelongsTo
    {
        return $this->belongsTo(DokumenBukti::class, 'dokumen_bukti_id');
    }

    public function lembagaAkreditasi(): BelongsTo
    {
        return $this->belongsTo(LembagaAkreditasi::class, 'lembaga_akreditasi_id');
    }
}
