<?php

namespace Database\Seeders;

use App\Enums\DomainImpor;
use App\Models\KonfigurasiKonektor;
use Illuminate\Database\Seeder;

class KonfigurasiKonektorSeeder extends Seeder
{
    public function run(): void
    {
        $konfigurasi = [
            [
                'domain' => DomainImpor::Dosen,
                'nama_tampilan' => 'Data Dosen (DTPS/DTPR)',
                'unit_pemilik' => 'Bagian Kepegawaian / SDM',
                'sumber_aktif' => 'excel',
                'catatan' => 'Konektor SISTER belum aktif; gunakan template Excel atau input manual.',
            ],
            [
                'domain' => DomainImpor::RekapMahasiswa,
                'nama_tampilan' => 'Rekap Mahasiswa & Lulusan (TS)',
                'unit_pemilik' => 'BAAK / Pusat Karir',
                'sumber_aktif' => 'excel',
                'catatan' => 'Konektor SIAKAD / Neo Feeder belum aktif; gunakan fallback Excel atau input manual.',
            ],
            [
                'domain' => DomainImpor::Publikasi,
                'nama_tampilan' => 'Publikasi, Sitasi & HKI',
                'unit_pemilik' => 'LPPM',
                'sumber_aktif' => 'excel',
                'catatan' => 'Konektor SINTA / Google Scholar dapat diaktifkan pada Fase 2.',
            ],
            [
                'domain' => DomainImpor::PenelitianPkm,
                'nama_tampilan' => 'Penelitian & PkM',
                'unit_pemilik' => 'LPPM',
                'sumber_aktif' => 'excel',
                'catatan' => 'Impor Excel dari rekap LPPM atau input manual.',
            ],
            [
                'domain' => DomainImpor::KerjaSama,
                'nama_tampilan' => 'Kerja Sama (MoU/MoA/IA)',
                'unit_pemilik' => 'Bagian Kerja Sama',
                'sumber_aktif' => 'manual',
                'catatan' => 'Input manual atau impor Excel rekap kerja sama.',
            ],
            [
                'domain' => DomainImpor::PrestasiMahasiswa,
                'nama_tampilan' => 'Prestasi Mahasiswa',
                'unit_pemilik' => 'Bagian Kemahasiswaan',
                'sumber_aktif' => 'manual',
                'catatan' => 'Input manual atau impor Excel rekap prestasi.',
            ],
            [
                'domain' => DomainImpor::KeuanganProdi,
                'nama_tampilan' => 'Keuangan Program Studi',
                'unit_pemilik' => 'Bagian Keuangan',
                'sumber_aktif' => 'excel',
                'catatan' => 'Impor Excel realisasi anggaran tahunan per prodi.',
            ],
        ];

        foreach ($konfigurasi as $item) {
            KonfigurasiKonektor::updateOrCreate(
                ['domain' => $item['domain']->value],
                [
                    'nama_tampilan' => $item['nama_tampilan'],
                    'unit_pemilik' => $item['unit_pemilik'],
                    'sumber_aktif' => $item['sumber_aktif'],
                    'fallback_otomatis' => true,
                    'catatan' => $item['catatan'],
                ]
            );
        }
    }
}
