<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum StatusDosen: string implements HasLabel
{
    case Dtps = 'dtps';
    case DosenTetapLain = 'dosen_tetap_lain';
    case DosenTidakTetap = 'dosen_tidak_tetap';
    case DosenPraktisi = 'dosen_praktisi';

    public function getLabel(): string
    {
        return match ($this) {
            self::Dtps => 'DTPS / DTPR',
            self::DosenTetapLain => 'Dosen Tetap Non-PS',
            self::DosenTidakTetap => 'Dosen Tidak Tetap',
            self::DosenPraktisi => 'Dosen Praktisi / Industri',
        };
    }
}
