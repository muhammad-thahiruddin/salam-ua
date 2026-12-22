<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusValidasiBukti: string implements HasColor, HasLabel
{
    case Draf = 'draf';
    case DiajukanGpm = 'diajukan_gpm';
    case DivalidasiUpm = 'divalidasi_upm';
    case TerverifikasiLpm = 'terverifikasi_lpm';
    case Ditolak = 'ditolak';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::DiajukanGpm => 'Diajukan GPM',
            self::DivalidasiUpm => 'Divalidasi UPM',
            self::TerverifikasiLpm => 'Terverifikasi LPM',
            self::Ditolak => 'Perlu Revisi (Ditolak)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draf => 'gray',
            self::DiajukanGpm => 'warning',
            self::DivalidasiUpm => 'info',
            self::TerverifikasiLpm => 'success',
            self::Ditolak => 'danger',
        };
    }
}
