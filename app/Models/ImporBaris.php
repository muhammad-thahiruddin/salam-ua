<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImporBaris extends Model
{
    protected $table = 'impor_baris';

    protected $fillable = [
        'impor_batch_id',
        'nomor_baris',
        'payload_json',
        'status',
        'pesan_error',
    ];

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImporBatch::class, 'impor_batch_id');
    }
}
