<?php

namespace Database\Seeders;

use App\Models\LembagaAkreditasi;
use Illuminate\Database\Seeder;

class LembagaAkreditasiSeeder extends Seeder
{
    public function run(): void
    {
        $lembaga = [
            [
                'kode' => 'BANPT',
                'singkatan' => 'BAN-PT',
                'nama' => 'Badan Akreditasi Nasional Perguruan Tinggi',
                'website' => 'https://www.banpt.or.id',
            ],
            [
                'kode' => 'LAMDIK',
                'singkatan' => 'LAMDIK',
                'nama' => 'Lembaga Akreditasi Mandiri Kependidikan',
                'website' => 'https://lamdik.or.id',
            ],
            [
                'kode' => 'LAMEMBA',
                'singkatan' => 'LAMEMBA',
                'nama' => 'Lembaga Akreditasi Mandiri Ekonomi Manajemen Bisnis dan Akuntansi',
                'website' => 'https://lamemba.or.id',
            ],
            [
                'kode' => 'LAMINFOKOM',
                'singkatan' => 'LAM INFOKOM',
                'nama' => 'Lembaga Akreditasi Mandiri Informatika dan Komputer',
                'website' => 'https://laminfokom.or.id',
            ],
            [
                'kode' => 'LAMSAMA',
                'singkatan' => 'LAMSAMA',
                'nama' => 'Lembaga Akreditasi Mandiri Sains Alam dan Ilmu Formal',
                'website' => 'https://lamsama.or.id',
            ],
            [
                'kode' => 'LAMTEKNIK',
                'singkatan' => 'LAM Teknik',
                'nama' => 'Lembaga Akreditasi Mandiri Program Studi Keteknikan',
                'website' => 'https://lamteknik.or.id',
            ],
            [
                'kode' => 'LAMSPAK',
                'singkatan' => 'LAMSPAK',
                'nama' => 'Lembaga Akreditasi Mandiri Sosial, Politik, Administrasi, dan Komunikasi',
                'website' => 'https://lamspak.id',
            ],
            [
                'kode' => 'LAMPTPI',
                'singkatan' => 'LAM-PTPI',
                'nama' => 'Lembaga Akreditasi Mandiri Pendidikan Tinggi Pertanian Indonesia',
                'website' => null,
            ],
            [
                'kode' => 'LAMGAMA',
                'singkatan' => 'LAMGAMA',
                'nama' => 'Lembaga Akreditasi Mandiri Keagamaan',
                'website' => null,
            ],
        ];

        foreach ($lembaga as $item) {
            LembagaAkreditasi::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'singkatan' => $item['singkatan'],
                    'nama' => $item['nama'],
                    'website' => $item['website'],
                ]
            );
        }
    }
}
