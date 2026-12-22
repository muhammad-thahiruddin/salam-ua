<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum JenisUnit: string implements HasLabel
{
    case Universitas = 'universitas';
    case Fakultas = 'fakultas';
    case Pascasarjana = 'pascasarjana';
    case Lembaga = 'lembaga';
    case UnitLayanan = 'unit_layanan';

    public function getLabel(): string
    {
        return match ($this) {
            self::Universitas => 'Universitas',
            self::Fakultas => 'Fakultas',
            self::Pascasarjana => 'Pascasarjana',
            self::Lembaga => 'Lembaga',
            self::UnitLayanan => 'Unit Layanan',
        };
    }
}
