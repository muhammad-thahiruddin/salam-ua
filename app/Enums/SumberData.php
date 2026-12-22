<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SumberData: string implements HasColor, HasLabel
{
    case Manual = 'manual';
    case Excel = 'excel';
    case Siakad = 'siakad';
    case Feeder = 'feeder';
    case Sister = 'sister';
    case Sinta = 'sinta';

    public function getLabel(): string
    {
        return match ($this) {
            self::Manual => 'Input Manual',
            self::Excel => 'Impor Excel',
            self::Siakad => 'SIAKAD',
            self::Feeder => 'Neo Feeder PDDIKTI',
            self::Sister => 'SISTER',
            self::Sinta => 'SINTA / Scholar',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Manual => 'gray',
            self::Excel => 'info',
            self::Siakad, self::Feeder, self::Sister, self::Sinta => 'success',
        };
    }
}
