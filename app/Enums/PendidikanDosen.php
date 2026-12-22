<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PendidikanDosen: string implements HasLabel
{
    case S1 = 'S1';
    case S2 = 'S2';
    case S3 = 'S3';
    case Profesi = 'Profesi';
    case Sp1 = 'Sp1';
    case Sp2 = 'Sp2';

    public function getLabel(): string
    {
        return match ($this) {
            self::S1 => 'Sarjana (S1)',
            self::S2 => 'Magister (S2)',
            self::S3 => 'Doktor (S3)',
            self::Profesi => 'Profesi',
            self::Sp1 => 'Spesialis 1',
            self::Sp2 => 'Spesialis 2',
        };
    }
}
