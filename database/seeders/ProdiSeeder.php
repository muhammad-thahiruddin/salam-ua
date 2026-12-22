<?php

namespace Database\Seeders;

use App\Enums\Jenjang;
use App\Enums\StatusProdi;
use App\Models\LembagaAkreditasi;
use App\Models\Prodi;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class ProdiSeeder extends Seeder
{
    public function run(): void
    {
        $units = Unit::pluck('id', 'kode');
        $lembaga = LembagaAkreditasi::pluck('id', 'kode');

        $daftarProdi = [
            // Fakultas Sains dan Teknologi (FST)
            ['unit' => 'FST', 'kode' => 'MAT', 'nama' => 'Matematika', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMSAMA', 'status' => StatusProdi::Aktif],
            ['unit' => 'FST', 'kode' => 'KIM', 'nama' => 'Kimia', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMSAMA', 'status' => StatusProdi::Aktif],
            ['unit' => 'FST', 'kode' => 'BIO', 'nama' => 'Biologi', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMSAMA', 'status' => StatusProdi::Aktif],
            ['unit' => 'FST', 'kode' => 'SL', 'nama' => 'Sains Lingkungan', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMSAMA', 'status' => StatusProdi::Aktif],
            ['unit' => 'FST', 'kode' => 'THP', 'nama' => 'Teknologi Hasil Pertanian', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMPTPI', 'status' => StatusProdi::Aktif],

            // Fakultas Teknik dan Transformasi Digital (FTTD)
            ['unit' => 'FTTD', 'kode' => 'TI', 'nama' => 'Teknologi Informasi', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMINFOKOM', 'status' => StatusProdi::Aktif],
            ['unit' => 'FTTD', 'kode' => 'KB', 'nama' => 'Kecerdasan Buatan', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMINFOKOM', 'status' => StatusProdi::Aktif],
            ['unit' => 'FTTD', 'kode' => 'TS', 'nama' => 'Teknik Sipil', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMTEKNIK', 'status' => StatusProdi::Aktif],

            // Fakultas Ushuluddin (FU)
            ['unit' => 'FU', 'kode' => 'TP', 'nama' => 'Tasawuf dan Psikoterapi', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMGAMA', 'status' => StatusProdi::Aktif],
            ['unit' => 'FU', 'kode' => 'IAT', 'nama' => "Ilmu Al-Qur'an dan Tafsir", 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMGAMA', 'status' => StatusProdi::Aktif],

            // Fakultas Sosial dan Humaniora (FSH)
            ['unit' => 'FSH', 'kode' => 'IKOM', 'nama' => 'Ilmu Komunikasi', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMSPAK', 'status' => StatusProdi::Aktif],
            ['unit' => 'FSH', 'kode' => 'SASINDO', 'nama' => 'Sastra Indonesia', 'jenjang' => Jenjang::S1, 'lembaga' => 'BANPT', 'status' => StatusProdi::Aktif],

            // Fakultas Ekonomi dan Bisnis (FEB)
            ['unit' => 'FEB', 'kode' => 'ES', 'nama' => 'Ekonomi Syariah', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMEMBA', 'status' => StatusProdi::Aktif],
            ['unit' => 'FEB', 'kode' => 'PS', 'nama' => 'Perbankan Syariah', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMEMBA', 'status' => StatusProdi::Aktif],
            ['unit' => 'FEB', 'kode' => 'BD', 'nama' => 'Bisnis Digital', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMEMBA', 'status' => StatusProdi::Aktif],

            // Fakultas Hukum (FH)
            ['unit' => 'FH', 'kode' => 'HES', 'nama' => 'Hukum Ekonomi Syariah', 'jenjang' => Jenjang::S1, 'lembaga' => 'BANPT', 'status' => StatusProdi::Aktif],
            ['unit' => 'FH', 'kode' => 'HKI', 'nama' => 'Hukum Keluarga Islam', 'jenjang' => Jenjang::S1, 'lembaga' => 'BANPT', 'status' => StatusProdi::Aktif],
            ['unit' => 'FH', 'kode' => 'HB', 'nama' => 'Hukum Bisnis', 'jenjang' => Jenjang::S1, 'lembaga' => 'BANPT', 'status' => StatusProdi::Baru],

            // Fakultas Tarbiyah dan Keguruan (FTK)
            ['unit' => 'FTK', 'kode' => 'PAI', 'nama' => 'Pendidikan Agama Islam', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMDIK', 'status' => StatusProdi::Aktif],
            ['unit' => 'FTK', 'kode' => 'PBA', 'nama' => 'Pendidikan Bahasa Arab', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMDIK', 'status' => StatusProdi::Aktif],
            ['unit' => 'FTK', 'kode' => 'PIAUD', 'nama' => 'Pendidikan Islam Anak Usia Dini', 'jenjang' => Jenjang::S1, 'lembaga' => 'LAMDIK', 'status' => StatusProdi::Aktif],

            // Pascasarjana (PASCA)
            ['unit' => 'PASCA', 'kode' => 'MPAI', 'nama' => 'Magister Pendidikan Agama Islam', 'jenjang' => Jenjang::S2, 'lembaga' => 'LAMDIK', 'status' => StatusProdi::Aktif],
            ['unit' => 'PASCA', 'kode' => 'MES', 'nama' => 'Magister Ekonomi Syariah', 'jenjang' => Jenjang::S2, 'lembaga' => 'LAMEMBA', 'status' => StatusProdi::Aktif],
        ];

        foreach ($daftarProdi as $item) {
            Prodi::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'unit_id' => $units[$item['unit']],
                    'nama' => $item['nama'],
                    'jenjang' => $item['jenjang'],
                    'lembaga_akreditasi_id' => $lembaga[$item['lembaga']],
                    'status' => $item['status'],
                ]
            );
        }
    }
}
