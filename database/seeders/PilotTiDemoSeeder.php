<?php

namespace Database\Seeders;

use App\Enums\BidangKerjaSama;
use App\Enums\CakupanBukti;
use App\Enums\JabatanAkademik;
use App\Enums\JenisPublikasi;
use App\Enums\KategoriBukti;
use App\Enums\KategoriTridharma;
use App\Enums\KerahasiaanBukti;
use App\Enums\PendidikanDosen;
use App\Enums\StatusDosen;
use App\Enums\StatusValidasiBukti;
use App\Enums\SumberDana;
use App\Enums\SumberData;
use App\Enums\TingkatKegiatan;
use App\Enums\TipePenyimpananBukti;
use App\Models\DokumenBukti;
use App\Models\Dosen;
use App\Models\KerjaSama;
use App\Models\KeuanganProdi;
use App\Models\LembagaAkreditasi;
use App\Models\PenelitianPkm;
use App\Models\PrestasiMahasiswa;
use App\Models\Prodi;
use App\Models\Publikasi;
use App\Models\RekapMahasiswa;
use App\Models\StandarSpmi;
use App\Models\TagButirBukti;
use App\Models\Unit;
use App\Models\User;
use App\Models\VersiBukti;
use App\Services\MetrikProdiCalculator;
use Illuminate\Database\Seeder;

/**
 * Seeder opsional untuk simulasi/demo pilot Prodi Teknologi Informasi (FTTD - LAM INFOKOM).
 * Tidak dipanggil otomatis oleh DatabaseSeeder agar tidak mencampur data simulasi dengan data riil.
 * Jalankan manual: php artisan db:seed --class=PilotTiDemoSeeder
 */
class PilotTiDemoSeeder extends Seeder
{
    public function run(): void
    {
        $ti = Prodi::where('kode', 'TI')->firstOrFail();
        $fttd = Unit::where('kode', 'FTTD')->firstOrFail();
        $ua = Unit::where('kode', 'UA')->firstOrFail();
        $infokom = LembagaAkreditasi::where('kode', 'LAMINFOKOM')->firstOrFail();
        $admin = User::where('email', 'admin@annuqayah.ac.id')->first();
        $gpmTi = User::where('email', 'gpm.ti@annuqayah.ac.id')->first();
        $upmFttd = User::where('email', 'upm.fttd@annuqayah.ac.id')->first();

        // 1. Contoh DTPS Teknologi Informasi (6 DTPS + 1 Dosen Praktisi)
        $daftarDosen = [
            ['nidn' => '0711018501', 'nama' => 'Dr. Ahmad Syarif, M.Kom.', 'pendidikan' => PendidikanDosen::S3, 'jafung' => JabatanAkademik::LektorKepala, 'status' => StatusDosen::Dtps, 'serdos' => true, 'keahlian' => 'Rekayasa Perangkat Lunak', 'ewmp' => 13.5],
            ['nidn' => '0715058802', 'nama' => 'Luluk Suhartini, M.Kom.', 'pendidikan' => PendidikanDosen::S2, 'jafung' => JabatanAkademik::Lektor, 'status' => StatusDosen::Dtps, 'serdos' => true, 'keahlian' => 'Sistem Informasi', 'ewmp' => 12.5],
            ['nidn' => '0722089003', 'nama' => 'M. Zainul Arifin, M.T.', 'pendidikan' => PendidikanDosen::S2, 'jafung' => JabatanAkademik::Lektor, 'status' => StatusDosen::Dtps, 'serdos' => true, 'keahlian' => 'Jaringan & Keamanan Siber', 'ewmp' => 13.0],
            ['nidn' => '0709049204', 'nama' => 'Rina Oktaviani, M.Kom.', 'pendidikan' => PendidikanDosen::S2, 'jafung' => JabatanAkademik::AsistenAhli, 'status' => StatusDosen::Dtps, 'serdos' => false, 'keahlian' => 'Data Mining & AI', 'ewmp' => 12.0],
            ['nidn' => '0718119305', 'nama' => 'Fajar Hidayat, M.Kom.', 'pendidikan' => PendidikanDosen::S2, 'jafung' => JabatanAkademik::AsistenAhli, 'status' => StatusDosen::Dtps, 'serdos' => false, 'keahlian' => 'Pengembangan Aplikasi Mobile', 'ewmp' => 12.0],
            ['nidn' => '0703079406', 'nama' => 'Nurul Hasanah, M.Cs.', 'pendidikan' => PendidikanDosen::S2, 'jafung' => JabatanAkademik::Lektor, 'status' => StatusDosen::Dtps, 'serdos' => true, 'keahlian' => 'Interaksi Manusia & Komputer', 'ewmp' => 12.5],
            ['nidn' => null, 'nama' => 'Ir. Hendra Pratama (Praktisi Industri)', 'pendidikan' => PendidikanDosen::S2, 'jafung' => JabatanAkademik::TenagaPengajar, 'status' => StatusDosen::DosenPraktisi, 'serdos' => false, 'keahlian' => 'Cloud & DevOps', 'ewmp' => 4.0],
        ];

        $dosenModels = [];
        foreach ($daftarDosen as $d) {
            $dosenModels[] = $d['nidn']
                ? Dosen::updateOrCreate(
                    ['nidn' => $d['nidn']],
                    [
                        'prodi_id' => $ti->id,
                        'nama' => $d['nama'],
                        'pendidikan_terakhir' => $d['pendidikan'],
                        'jabatan_akademik' => $d['jafung'],
                        'status_kepegawaian' => $d['status'],
                        'sertifikat_pendidik' => $d['serdos'],
                        'bidang_keahlian' => $d['keahlian'],
                        'ewmp' => $d['ewmp'],
                        'aktif' => true,
                        'sumber_data' => SumberData::Manual,
                    ]
                )
                : Dosen::firstOrCreate(
                    ['prodi_id' => $ti->id, 'nama' => $d['nama']],
                    [
                        'pendidikan_terakhir' => $d['pendidikan'],
                        'jabatan_akademik' => $d['jafung'],
                        'status_kepegawaian' => $d['status'],
                        'sertifikat_pendidik' => false,
                        'bidang_keahlian' => $d['keahlian'],
                        'ewmp' => $d['ewmp'],
                        'aktif' => true,
                        'sumber_data' => SumberData::Manual,
                    ]
                );
        }

        // 2. Rekap Mahasiswa TS-2 (2024), TS-1 (2025), TS (2026)
        $rekap = [
            ['tahun' => 2024, 'daya_tampung' => 60, 'pendaftar' => 88, 'lulus_seleksi' => 52, 'mahasiswa_baru' => 46, 'mahasiswa_aktif' => 142, 'lulusan' => 28, 'ipk_rata_rata' => 3.41, 'masa_studi_rata_rata' => 4.25, 'lulus_tepat_waktu' => 21, 'waktu_tunggu_bulan' => 4.1, 'kesesuaian_bidang_persen' => 78.5],
            ['tahun' => 2025, 'daya_tampung' => 60, 'pendaftar' => 97, 'lulus_seleksi' => 56, 'mahasiswa_baru' => 50, 'mahasiswa_aktif' => 164, 'lulusan' => 34, 'ipk_rata_rata' => 3.46, 'masa_studi_rata_rata' => 4.12, 'lulus_tepat_waktu' => 27, 'waktu_tunggu_bulan' => 3.5, 'kesesuaian_bidang_persen' => 82.0],
            ['tahun' => 2026, 'daya_tampung' => 60, 'pendaftar' => 112, 'lulus_seleksi' => 59, 'mahasiswa_baru' => 54, 'mahasiswa_aktif' => 182, 'lulusan' => 38, 'ipk_rata_rata' => 3.52, 'masa_studi_rata_rata' => 4.05, 'lulus_tepat_waktu' => 32, 'waktu_tunggu_bulan' => 3.0, 'kesesuaian_bidang_persen' => 86.5],
        ];
        foreach ($rekap as $r) {
            RekapMahasiswa::updateOrCreate(['prodi_id' => $ti->id, 'tahun' => $r['tahun']], array_merge($r, ['sumber_data' => SumberData::Manual]));
        }

        // 3. Publikasi & Luaran
        $publikasi = [
            ['dosen' => 0, 'tahun' => 2026, 'judul' => 'Arsitektur Microservices untuk Sistem Penjaminan Mutu Perguruan Tinggi', 'jenis' => JenisPublikasi::JurnalSinta12, 'sitasi' => 6, 'mhs' => true],
            ['dosen' => 1, 'tahun' => 2025, 'judul' => 'Evaluasi Ketercapaian CPL Berbasis Outcome-Based Education pada Prodi TI', 'jenis' => JenisPublikasi::JurnalSinta34, 'sitasi' => 4, 'mhs' => true],
            ['dosen' => 2, 'tahun' => 2026, 'judul' => 'Deteksi Intrusi Jaringan Kampus Menggunakan Machine Learning Ringan', 'jenis' => JenisPublikasi::JurnalInternasionalBereputasi, 'sitasi' => 9, 'mhs' => true],
            ['dosen' => 3, 'tahun' => 2025, 'judul' => 'Hak Cipta Aplikasi Layanan Digital Pesantren', 'jenis' => JenisPublikasi::HkiHakCipta, 'sitasi' => 0, 'mhs' => true],
        ];
        foreach ($publikasi as $p) {
            Publikasi::firstOrCreate(
                ['prodi_id' => $ti->id, 'judul' => $p['judul']],
                [
                    'dosen_id' => $dosenModels[$p['dosen']]->id,
                    'tahun' => $p['tahun'],
                    'penulis' => $dosenModels[$p['dosen']]->nama,
                    'jenis' => $p['jenis'],
                    'jumlah_sitasi' => $p['sitasi'],
                    'melibatkan_mahasiswa' => $p['mhs'],
                    'sumber_data' => SumberData::Manual,
                ]
            );
        }

        // 4. Penelitian & PkM
        $tridharma = [
            ['dosen' => 0, 'kat' => KategoriTridharma::Penelitian, 'tahun' => 2026, 'judul' => 'Hibah Penelitian Terapan Sistem Informasi Mutu Cerdas', 'sumber' => SumberDana::Pemerintah, 'dana' => 85000000, 'mhs' => 4, 'integrasi' => true],
            ['dosen' => 2, 'kat' => KategoriTridharma::Penelitian, 'tahun' => 2025, 'judul' => 'Keamanan Data Akademik Berbasis Zero Trust', 'sumber' => SumberDana::IndustriSwasta, 'dana' => 60000000, 'mhs' => 3, 'integrasi' => true],
            ['dosen' => 1, 'kat' => KategoriTridharma::Penelitian, 'tahun' => 2024, 'judul' => 'Model Evaluasi Kurikulum OBE di Lingkungan PT Madura', 'sumber' => SumberDana::InternalPt, 'dana' => 25000000, 'mhs' => 2, 'integrasi' => true],
            ['dosen' => 3, 'kat' => KategoriTridharma::Pkm, 'tahun' => 2026, 'judul' => 'Digitalisasi UMKM Batik dan Pertanian Sumenep', 'sumber' => SumberDana::Pemerintah, 'dana' => 45000000, 'mhs' => 6, 'integrasi' => true],
            ['dosen' => 4, 'kat' => KategoriTridharma::Pkm, 'tahun' => 2025, 'judul' => 'Pelatihan Literasi Keamanan Siber untuk Madrasah Aliyah', 'sumber' => SumberDana::InternalPt, 'dana' => 18000000, 'mhs' => 5, 'integrasi' => false],
        ];
        foreach ($tridharma as $t) {
            PenelitianPkm::firstOrCreate(
                ['prodi_id' => $ti->id, 'judul' => $t['judul']],
                [
                    'ketua_dosen_id' => $dosenModels[$t['dosen']]->id,
                    'kategori' => $t['kat'],
                    'tahun' => $t['tahun'],
                    'sumber_dana' => $t['sumber'],
                    'jumlah_dana' => $t['dana'],
                    'melibatkan_mahasiswa' => $t['mhs'] > 0,
                    'jumlah_mahasiswa' => $t['mhs'],
                    'diintegrasikan_pembelajaran' => $t['integrasi'],
                    'sumber_data' => SumberData::Manual,
                ]
            );
        }

        // 5. Kerja Sama, Prestasi & Keuangan
        KerjaSama::firstOrCreate(
            ['prodi_id' => $ti->id, 'mitra' => 'PT Telkom Indonesia Regional Jatim'],
            [
                'unit_id' => $fttd->id,
                'tingkat' => TingkatKegiatan::Nasional,
                'bidang' => BidangKerjaSama::Pendidikan,
                'jenis_dokumen' => 'MoA',
                'nomor_dokumen' => '012/FTTD-UA/2025',
                'tanggal_mulai' => '2025-02-01',
                'tanggal_berakhir' => '2028-02-01',
                'manfaat_implementasi' => 'Magang MBKM mahasiswa TI dan kuliah tamu praktisi.',
                'sumber_data' => SumberData::Manual,
            ]
        );

        PrestasiMahasiswa::firstOrCreate(
            ['prodi_id' => $ti->id, 'nama_kegiatan' => 'GEMASTIK Divisi Pengembangan Perangkat Lunak'],
            [
                'tahun' => 2026,
                'nama_mahasiswa' => 'Tim Annuqayah Dev (3 Mahasiswa)',
                'kategori' => 'akademik',
                'tingkat' => TingkatKegiatan::Nasional,
                'capaian' => 'Finalis Nasional',
                'sumber_data' => SumberData::Manual,
            ]
        );

        foreach ([2024 => 540000000, 2025 => 610000000, 2026 => 690000000] as $th => $ops) {
            KeuanganProdi::updateOrCreate(
                ['prodi_id' => $ti->id, 'tahun' => $th],
                [
                    'dana_operasional_pendidikan' => $ops,
                    'dana_penelitian' => 85000000,
                    'dana_pkm' => 35000000,
                    'dana_investasi_sdm' => 45000000,
                    'dana_investasi_sarpras' => 110000000,
                    'sumber_data' => SumberData::Manual,
                ]
            );
        }

        // 6. Bank Bukti contoh (warisan Universitas, Fakultas FTTD, dan Prodi TI)
        $std04 = StandarSpmi::where('kode', 'STD-04')->first();
        $std05 = StandarSpmi::where('kode', 'STD-05')->first();
        $std02 = StandarSpmi::where('kode', 'STD-02')->first();

        $buktiUniv = DokumenBukti::firstOrCreate(
            ['kode_bukti' => 'BKT-2026-0001'],
            [
                'judul' => 'Dokumen Kebijakan & Manual SPMI Universitas Annuqayah 2026',
                'kategori' => KategoriBukti::PedomanSop,
                'cakupan' => CakupanBukti::Universitas,
                'unit_id' => $ua->id,
                'tahun' => 2026,
                'kerahasiaan' => KerahasiaanBukti::Asesor,
                'status_validasi' => StatusValidasiBukti::TerverifikasiLpm,
                'diunggah_oleh' => $admin?->id,
                'divalidasi_oleh' => $upmFttd?->id,
                'divalidasi_pada' => now(),
            ]
        );
        if ($std04) {
            $buktiUniv->standarSpmi()->syncWithoutDetaching([$std04->id]);
        }
        TagButirBukti::firstOrCreate([
            'dokumen_bukti_id' => $buktiUniv->id,
            'lembaga_akreditasi_id' => $infokom->id,
            'kode_butir' => '1.1.B',
        ], ['keterangan' => 'Fungsi SPMI & Perangkat Mutu']);

        VersiBukti::firstOrCreate(
            ['dokumen_bukti_id' => $buktiUniv->id, 'nomor_versi' => 1],
            [
                'tipe_penyimpanan' => TipePenyimpananBukti::GoogleDrive,
                'url_eksternal' => 'https://drive.google.com/file/d/contoh-spmi-ua-2026/view',
                'status_tautan' => 'belum_dicek',
                'catatan_perubahan' => 'Versi awal contoh demo',
                'diunggah_oleh' => $admin?->id,
                'is_aktif' => true,
            ]
        );

        $buktiTi = DokumenBukti::firstOrCreate(
            ['kode_bukti' => 'BKT-2026-0002'],
            [
                'judul' => 'Dokumen Kurikulum OBE & Peta CPL Prodi Teknologi Informasi 2026',
                'kategori' => KategoriBukti::KurikulumRps,
                'cakupan' => CakupanBukti::Prodi,
                'unit_id' => $fttd->id,
                'prodi_id' => $ti->id,
                'tahun' => 2026,
                'kerahasiaan' => KerahasiaanBukti::Asesor,
                'status_validasi' => StatusValidasiBukti::DiajukanGpm,
                'diunggah_oleh' => $gpmTi?->id,
            ]
        );
        if ($std05 && $std02) {
            $buktiTi->standarSpmi()->syncWithoutDetaching([$std05->id, $std02->id]);
        }
        TagButirBukti::firstOrCreate([
            'dokumen_bukti_id' => $buktiTi->id,
            'lembaga_akreditasi_id' => $infokom->id,
            'kode_butir' => '2.1.B',
        ], ['keterangan' => 'Kebijakan & Rancangan Kurikulum OBE']);

        // 7. Buat 1 Snapshot TS 2026 untuk Prodi TI
        $calculator = app(MetrikProdiCalculator::class);
        if (! $ti->snapshots()->where('tahun_ts', 2026)->exists()) {
            $calculator->buatSnapshot(
                $ti,
                2026,
                'Snapshot Simulasi Pilot TI 2026',
                $admin,
                'Dihasilkan oleh PilotTiDemoSeeder untuk uji coba metrik LAM INFOKOM.'
            );
        }
    }
}
