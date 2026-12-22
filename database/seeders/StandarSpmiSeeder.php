<?php

namespace Database\Seeders;

use App\Models\StandarSpmi;
use Illuminate\Database\Seeder;

class StandarSpmiSeeder extends Seeder
{
    public function run(): void
    {
        $standar = [
            // I. Pendidikan
            ['kode' => 'STD-01', 'urutan' => 1, 'darma' => 'Pendidikan', 'kelompok' => 'Luaran', 'nama' => 'Standar Kompetensi Lulusan (SKL)', 'pasal_rujukan' => 'Pasal 6–10 Permen 39/2025'],
            ['kode' => 'STD-02', 'urutan' => 2, 'darma' => 'Pendidikan', 'kelompok' => 'Proses', 'nama' => 'Standar Proses Pembelajaran', 'pasal_rujukan' => 'Pasal 12–25 Permen 39/2025'],
            ['kode' => 'STD-03', 'urutan' => 3, 'darma' => 'Pendidikan', 'kelompok' => 'Proses', 'nama' => 'Standar Penilaian Pembelajaran', 'pasal_rujukan' => 'Pasal 26–29 Permen 39/2025'],
            ['kode' => 'STD-04', 'urutan' => 4, 'darma' => 'Pendidikan', 'kelompok' => 'Proses', 'nama' => 'Standar Pengelolaan (termasuk SPMI)', 'pasal_rujukan' => 'Pasal 31–39 & BAB IV Permen 39/2025'],
            ['kode' => 'STD-05', 'urutan' => 5, 'darma' => 'Pendidikan', 'kelompok' => 'Masukan', 'nama' => 'Standar Isi (Kurikulum)', 'pasal_rujukan' => 'Pasal 40–45 Permen 39/2025'],
            ['kode' => 'STD-06', 'urutan' => 6, 'darma' => 'Pendidikan', 'kelompok' => 'Masukan', 'nama' => 'Standar Dosen dan Tenaga Kependidikan', 'pasal_rujukan' => 'Pasal 46–47 Permen 39/2025'],
            ['kode' => 'STD-07', 'urutan' => 7, 'darma' => 'Pendidikan', 'kelompok' => 'Masukan', 'nama' => 'Standar Sarana dan Prasarana Pendidikan', 'pasal_rujukan' => 'Pasal 48–50 Permen 39/2025'],
            ['kode' => 'STD-08', 'urutan' => 8, 'darma' => 'Pendidikan', 'kelompok' => 'Masukan', 'nama' => 'Standar Pembiayaan Pendidikan', 'pasal_rujukan' => 'Pasal 51 Permen 39/2025'],

            // II. Penelitian
            ['kode' => 'STD-09', 'urutan' => 9, 'darma' => 'Penelitian', 'kelompok' => 'Luaran', 'nama' => 'Standar Luaran Penelitian', 'pasal_rujukan' => 'Pasal 53 Permen 39/2025'],
            ['kode' => 'STD-10', 'urutan' => 10, 'darma' => 'Penelitian', 'kelompok' => 'Proses', 'nama' => 'Standar Proses Penelitian', 'pasal_rujukan' => 'Pasal 54–56 Permen 39/2025'],
            ['kode' => 'STD-11', 'urutan' => 11, 'darma' => 'Penelitian', 'kelompok' => 'Masukan', 'nama' => 'Standar Masukan Penelitian', 'pasal_rujukan' => 'Pasal 57 Permen 39/2025'],

            // III. Pengabdian kepada Masyarakat (PkM)
            ['kode' => 'STD-12', 'urutan' => 12, 'darma' => 'PkM', 'kelompok' => 'Luaran', 'nama' => 'Standar Luaran PkM', 'pasal_rujukan' => 'Pasal 59 Permen 39/2025'],
            ['kode' => 'STD-13', 'urutan' => 13, 'darma' => 'PkM', 'kelompok' => 'Proses', 'nama' => 'Standar Proses PkM', 'pasal_rujukan' => 'Pasal 60–62 Permen 39/2025'],
            ['kode' => 'STD-14', 'urutan' => 14, 'darma' => 'PkM', 'kelompok' => 'Masukan', 'nama' => 'Standar Masukan PkM', 'pasal_rujukan' => 'Pasal 63 Permen 39/2025'],

            // IV. Standar Tambahan (Pelampauan & Kekhasan PT / Prodi)
            ['kode' => 'STD-15', 'urutan' => 15, 'darma' => 'Tambahan', 'kelompok' => 'Diferensiasi', 'nama' => 'Standar Diferensiasi Misi, Penciri Universitas & Non-Akademik', 'pasal_rujukan' => 'BAB III Permen 39/2025'],
            ['kode' => 'STD-16', 'urutan' => 16, 'darma' => 'Tambahan', 'kelompok' => 'Suplemen', 'nama' => 'Standar Suplemen / Kekhasan Rumpun Keilmuan Prodi', 'pasal_rujukan' => 'BAB III Permen 39/2025'],
        ];

        foreach ($standar as $item) {
            StandarSpmi::updateOrCreate(
                ['kode' => $item['kode']],
                array_merge($item, ['aktif' => true])
            );
        }
    }
}
