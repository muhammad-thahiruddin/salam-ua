<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TahapAkreditasi: string implements HasColor, HasLabel
{
    case Persiapan = 'persiapan';
    case Simulasi = 'simulasi';
    case SubmitLam = 'submit';
    case AsesmenKecukupan = 'ak';
    case AsesmenLapangan = 'al';
    case Keputusan = 'keputusan';
    case Pemantauan = 'pemantauan';

    public function getLabel(): string
    {
        return match ($this) {
            self::Persiapan => '1. Persiapan & Kelengkapan Bukti',
            self::Simulasi => '2. Simulasi Internal (AK/AL)',
            self::SubmitLam => '3. Pengajuan ke LAM / BAN-PT',
            self::AsesmenKecukupan => '4. Asesmen Kecukupan (AK)',
            self::AsesmenLapangan => '5. Asesmen Lapangan (AL / Visitasi)',
            self::Keputusan => '6. Keputusan & SK Akreditasi',
            self::Pemantauan => '7. Pemantauan Syarat Unggul',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Persiapan => 'gray',
            self::Simulasi => 'warning',
            self::SubmitLam, self::AsesmenKecukupan, self::AsesmenLapangan => 'info',
            self::Keputusan, self::Pemantauan => 'success',
        };
    }
}
