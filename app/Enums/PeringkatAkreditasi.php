<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PeringkatAkreditasi: string implements HasColor, HasLabel
{
    case Unggul = 'Unggul';
    case BaikSekali = 'Baik Sekali';
    case Baik = 'Baik';
    case Terakreditasi = 'Terakreditasi';
    case TerakreditasiSementara = 'Terakreditasi Sementara';
    case TidakTerakreditasi = 'Tidak Terakreditasi';

    public function getLabel(): string
    {
        return $this->value;
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Unggul => 'success',
            self::BaikSekali => 'info',
            self::Baik, self::Terakreditasi => 'primary',
            self::TerakreditasiSementara => 'warning',
            self::TidakTerakreditasi => 'danger',
        };
    }
}
