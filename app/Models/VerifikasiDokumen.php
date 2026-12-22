<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VerifikasiDokumen extends Model
{
    protected $table = 'verifikasi_dokumen';

    protected $fillable = [
        'token',
        'jenis_dokumen',
        'nomor_dokumen',
        'judul',
        'penandatangan',
        'metadata_json',
        'hash_konten',
        'diterbitkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'metadata_json' => 'array',
            'diterbitkan_pada' => 'datetime',
        ];
    }
}
