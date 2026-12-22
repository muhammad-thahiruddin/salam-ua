<?php

namespace App\Models;

use App\Enums\DomainImpor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImporBatch extends Model
{
    protected $table = 'impor_batch';

    protected $fillable = [
        'domain',
        'nama_file',
        'path_file',
        'status',
        'total_baris',
        'baris_valid',
        'baris_error',
        'diunggah_oleh',
        'dipromosikan_pada',
        'ringkasan_error',
    ];

    protected function casts(): array
    {
        return [
            'domain' => DomainImpor::class,
            'dipromosikan_pada' => 'datetime',
        ];
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    public function baris(): HasMany
    {
        return $this->hasMany(ImporBaris::class, 'impor_batch_id');
    }
}
