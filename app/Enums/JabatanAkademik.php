<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum JabatanAkademik: string implements HasColor, HasLabel
{
    case TenagaPengajar = 'tenaga_pengajar';
    case AsistenAhli = 'asisten_ahli';
    case Lektor = 'lektor';
    case LektorKepala = 'lektor_kepala';
    case GuruBesar = 'guru_besar';

    public function getLabel(): string
    {
        return match ($this) {
            self::TenagaPengajar => 'Tenaga Pengajar',
            self::AsistenAhli => 'Asisten Ahli',
            self::Lektor => 'Lektor',
            self::LektorKepala => 'Lektor Kepala',
            self::GuruBesar => 'Guru Besar',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::TenagaPengajar => 'gray',
            self::AsistenAhli => 'warning',
            self::Lektor => 'info',
            self::LektorKepala => 'primary',
            self::GuruBesar => 'success',
        };
    }

    public function isMinimalLektor(): bool
    {
        return in_array($this, [self::Lektor, self::LektorKepala, self::GuruBesar], true);
    }
}
