<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusTemuan: string implements HasColor, HasLabel
{
    case Draf = 'draf';
    case Dikonfirmasi = 'dikonfirmasi';
    case PtkDisusun = 'ptk_disusun';
    case DalamPerbaikan = 'dalam_perbaikan';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Selesai = 'selesai';
    case Terlambat = 'terlambat';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draf => 'Draf Temuan',
            self::Dikonfirmasi => 'Dikonfirmasi Auditee',
            self::PtkDisusun => 'PTK Disusun',
            self::DalamPerbaikan => 'Dalam Perbaikan',
            self::MenungguVerifikasi => 'Menunggu Verifikasi Auditor',
            self::Selesai => 'Selesai (Terverifikasi)',
            self::Terlambat => 'Terlambat (Lewat Tenggat)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draf => 'gray',
            self::Dikonfirmasi, self::PtkDisusun => 'info',
            self::DalamPerbaikan, self::MenungguVerifikasi => 'warning',
            self::Selesai => 'success',
            self::Terlambat => 'danger',
        };
    }
}
