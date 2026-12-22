<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StandarSpmi extends Model
{
    protected $table = 'standar_spmi';

    protected $fillable = [
        'kode',
        'urutan',
        'darma',
        'kelompok',
        'nama',
        'pasal_rujukan',
        'deskripsi',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function dokumenBukti(): BelongsToMany
    {
        return $this->belongsToMany(DokumenBukti::class, 'dokumen_bukti_standar_spmi', 'standar_spmi_id', 'dokumen_bukti_id')
            ->withTimestamps();
    }
}
