<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Jenjang: string implements HasLabel
{
    case D3 = 'D3';
    case S1 = 'S1';
    case S2 = 'S2';
    case S3 = 'S3';

    public function getLabel(): string
    {
        return match ($this) {
            self::D3 => 'Diploma III (D3)',
            self::S1 => 'Sarjana (S1)',
            self::S2 => 'Magister (S2)',
            self::S3 => 'Doktor (S3)',
        };
    }
}
