<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum KlasterStandar: string implements HasColor, HasLabel
{
    case Input = 'I';
    case Proses = 'P';
    case Output = 'O';

    public function getLabel(): string
    {
        return match ($this) {
            self::Input => 'Masukan (Input)',
            self::Proses => 'Proses',
            self::Output => 'Luaran (Output/Outcome)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Input => 'gray',
            self::Proses => 'warning',
            self::Output => 'success',
        };
    }
}
