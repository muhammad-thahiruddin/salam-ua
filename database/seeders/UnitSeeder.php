<?php

namespace Database\Seeders;

use App\Enums\JenisUnit;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $ua = Unit::updateOrCreate(
            ['kode' => 'UA'],
            [
                'nama' => 'Universitas Annuqayah',
                'jenis' => JenisUnit::Universitas,
                'parent_id' => null,
            ]
        );

        $units = [
            ['kode' => 'LPM', 'nama' => 'Lembaga Penjaminan Mutu', 'jenis' => JenisUnit::Lembaga],
            ['kode' => 'FST', 'nama' => 'Fakultas Sains dan Teknologi', 'jenis' => JenisUnit::Fakultas],
            ['kode' => 'FTTD', 'nama' => 'Fakultas Teknik dan Transformasi Digital', 'jenis' => JenisUnit::Fakultas],
            ['kode' => 'FU', 'nama' => 'Fakultas Ushuluddin', 'jenis' => JenisUnit::Fakultas],
            ['kode' => 'FSH', 'nama' => 'Fakultas Sosial dan Humaniora', 'jenis' => JenisUnit::Fakultas],
            ['kode' => 'FEB', 'nama' => 'Fakultas Ekonomi dan Bisnis', 'jenis' => JenisUnit::Fakultas],
            ['kode' => 'FH', 'nama' => 'Fakultas Hukum', 'jenis' => JenisUnit::Fakultas],
            ['kode' => 'FTK', 'nama' => 'Fakultas Tarbiyah dan Keguruan', 'jenis' => JenisUnit::Fakultas],
            ['kode' => 'PASCA', 'nama' => 'Pascasarjana', 'jenis' => JenisUnit::Pascasarjana],
        ];

        foreach ($units as $item) {
            Unit::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'nama' => $item['nama'],
                    'jenis' => $item['jenis'],
                    'parent_id' => $ua->id,
                ]
            );
        }
    }
}
