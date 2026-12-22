<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum JenisPublikasi: string implements HasLabel
{
    case JurnalNasional = 'jurnal_nasional';
    case JurnalSinta12 = 'jurnal_sinta_1_2';
    case JurnalSinta34 = 'jurnal_sinta_3_4';
    case JurnalSinta56 = 'jurnal_sinta_5_6';
    case JurnalInternasional = 'jurnal_internasional';
    case JurnalInternasionalBereputasi = 'jurnal_internasional_bereputasi';
    case ProsidingNasional = 'prosiding_nasional';
    case ProsidingInternasional = 'prosiding_internasional';
    case BukuIsbn = 'buku_isbn';
    case HkiPaten = 'hki_paten';
    case HkiHakCipta = 'hki_hak_cipta';
    case ProdukInovasi = 'produk_inovasi';

    public function getLabel(): string
    {
        return match ($this) {
            self::JurnalNasional => 'Jurnal Nasional Tidak Terakreditasi',
            self::JurnalSinta12 => 'Jurnal Nasional Sinta 1–2',
            self::JurnalSinta34 => 'Jurnal Nasional Sinta 3–4',
            self::JurnalSinta56 => 'Jurnal Nasional Sinta 5–6',
            self::JurnalInternasional => 'Jurnal Internasional',
            self::JurnalInternasionalBereputasi => 'Jurnal Internasional Bereputasi (Scopus/WoS)',
            self::ProsidingNasional => 'Prosiding Seminar Nasional',
            self::ProsidingInternasional => 'Prosiding Seminar Internasional',
            self::BukuIsbn => 'Buku / Book Chapter ber-ISBN',
            self::HkiPaten => 'HKI — Paten / Paten Sederhana',
            self::HkiHakCipta => 'HKI — Hak Cipta / Desain Industri',
            self::ProdukInovasi => 'Produk / TTG / Sistem Diadopsi Masyarakat',
        };
    }

    public function isTerakreditasiMinSinta4AtauInternasional(): bool
    {
        return in_array($this, [
            self::JurnalSinta12,
            self::JurnalSinta34,
            self::JurnalInternasional,
            self::JurnalInternasionalBereputasi,
        ], true);
    }

    public function isHkiAtauBukuAtauProduk(): bool
    {
        return in_array($this, [
            self::BukuIsbn,
            self::HkiPaten,
            self::HkiHakCipta,
            self::ProdukInovasi,
        ], true);
    }
}
