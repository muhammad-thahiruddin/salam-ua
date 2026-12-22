<?php

namespace Database\Seeders;

use App\Enums\KlasterStandar;
use App\Enums\TipeButir;
use App\Enums\TipeSkoring;
use App\Models\ButirInstrumen;
use App\Models\KriteriaInstrumen;
use App\Models\LembagaAkreditasi;
use App\Models\StandarSpmi;
use App\Models\VersiInstrumen;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder Instrumen Resmi PENUH IAPSK 3.0 LAMDIK — Program Sarjana (Desember 2025).
 * Sumber: matriks_dan_pedoman_penilaian/lamdik/Buku-4-TU-S1-3.0.pdf
 * Total: 9 Kriteria, 65 Elemen (E.1 s.d. E.65), Total Bobot Persen = 100.00 (Skala 400.00).
 * 6 Syarat Perlu Unggul PerBAN-PT No. 27/2025: E.15, E.19, E.35, E.49, E.56, E.64.
 */
class LamdikInstrumenSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedData();
        });
    }

    private function seedData(): void
    {
        $lamdik = LembagaAkreditasi::where('kode', 'LAMDIK')->firstOrFail();
        $standarMap = StandarSpmi::pluck('id', 'kode')->all();

        $versi = VersiInstrumen::updateOrCreate(
            ['kode' => 'LAMDIK-IAPSK-3.0-S1'],
            [
                'lembaga_akreditasi_id' => $lamdik->id,
                'nama' => 'IAPSK 3.0 LAMDIK — Program Sarjana (Lengkap 65 Elemen)',
                'jenjang' => 'S1',
                'versi' => '3.0',
                'tipe_skoring' => TipeSkoring::Berbobot400,
                'skala_maks' => 400.00,
                'aktif' => true,
                'berlaku_mulai' => '2025-12-02',
                'keterangan' => 'Buku 4 IAPSK 3.0 LAMDIK (65 Elemen, 9 Kriteria, skala 400). Syarat Perlu Unggul: E.15, E.19, E.35, E.49, E.56, E.64.',
                'aturan_peringkat_json' => [
                    'agregasi' => 'jumlah_berbobot',
                    'skala_maks' => 400,
                    'peringkat' => [
                        ['status' => 'Unggul (Berlaku 5 Tahun)', 'syarat' => ['nilai_akhir >= 361', 'semua_syarat_perlu_lulus']],
                        ['status' => 'Unggul (Berlaku 3 Tahun)', 'syarat' => ['nilai_akhir >= 321', 'semua_syarat_perlu_lulus']],
                        ['status' => 'Terakreditasi', 'syarat' => ['nilai_akhir >= 200']],
                        ['status' => 'Tidak Terakreditasi', 'syarat' => ['lainnya']],
                    ],
                ],
            ]
        );

        // Bersihkan kriteria placeholder INTI jika berasal dari seeder Sprint 2
        KriteriaInstrumen::where('versi_instrumen_id', $versi->id)->where('kode', 'INTI')->delete();

        $kriteriaDefs = [
            ['K1', 1, 'Kriteria 1: Visi Keilmuan Program Studi'],
            ['K2', 2, 'Kriteria 2: Tata Pamong dan Tata Kelola UPPS'],
            ['K3', 3, 'Kriteria 3: Mahasiswa'],
            ['K4', 4, 'Kriteria 4: Dosen dan Tenaga Kependidikan'],
            ['K5', 5, 'Kriteria 5: Keuangan, Sarana, dan Prasarana Pendidikan'],
            ['K6', 6, 'Kriteria 6: Pendidikan'],
            ['K7', 7, 'Kriteria 7: Penelitian'],
            ['K8', 8, 'Kriteria 8: Pengabdian kepada Masyarakat'],
            ['K9', 9, 'Kriteria 9: Penjaminan Mutu'],
        ];

        $kritModels = [];
        foreach ($kriteriaDefs as [$kode, $urutan, $nama]) {
            $kritModels[$kode] = KriteriaInstrumen::updateOrCreate(
                ['versi_instrumen_id' => $versi->id, 'kode' => $kode],
                ['urutan' => $urutan, 'nama' => $nama]
            );
        }

        // Bobot asli Buku 4 (total = 100.00) dikalikan 4 agar skala maksimal = 400.00
        // Format: [krit, kode, klaster, bobot100, syaratPerlu, elemen, spmiCodes, rumus]
        $elemen = [
            // Kriteria 1 (4 elemen: 1.00 + 1.25 + 1.50 + 1.50 = 5.25)
            ['K1', 'E.1', 'I', 1.00, false, 'Ketepatan Rumusan Visi Keilmuan PS (5 aspek: tepat, khas, berwawasan ke depan, relevan, selaras)', ['STD-04', 'STD-15'], null],
            ['K1', 'E.2', 'P', 1.25, false, 'Sosialisasi dan Tingkat Pemahaman Visi Keilmuan PS kepada pemangku kepentingan', ['STD-04'], null],
            ['K1', 'E.3', 'P', 1.50, false, 'Peran Visi Keilmuan dalam Pelaksanaan Tridharma PT (kurikulum, pembelajaran, penelitian, PkM)', ['STD-04', 'STD-15'], null],
            ['K1', 'E.4', 'O', 1.50, false, 'Evaluasi dan Refleksi terhadap Kriteria Visi Keilmuan PS dan Tindak Lanjut', ['STD-04', 'STD-15'], null],

            // Kriteria 2 (4 elemen: 1.25 + 1.50 + 1.50 + 1.50 = 5.75)
            ['K2', 'E.5', 'I', 1.25, false, 'Keberadaan Tata Pamong UPPS (5 aspek struktur/OTK & 5 prinsip good governance)', ['STD-04'], null],
            ['K2', 'E.6', 'P', 1.50, false, 'Pelaksanaan Tata Kelola UPPS (6 aspek: perencanaan, pengorganisasian, staffing, pelaksanaan, pengendalian, pelaporan)', ['STD-04'], null],
            ['K2', 'E.7', 'O', 1.50, false, 'Kerja Sama Tridharma Perguruan Tinggi (lokal, nasional, internasional) dan analisis efektivitasnya', ['STD-02', 'STD-10', 'STD-13'], 'kerja_sama_internasional >= 2 ? 4 : (kerja_sama_nasional >= 6 ? 3 : 2)'],
            ['K2', 'E.8', 'O', 1.50, false, 'Evaluasi dan Refleksi terhadap Kriteria Tata Pamong dan Tata Kelola UPPS dan Tindak Lanjut', ['STD-04'], null],

            // Kriteria 3 (9 elemen: 1.25+1.25+1.25+1.25+1.50+2.00+2.50+1.50+1.50 = 14.00)
            ['K3', 'E.9', 'P', 1.25, false, 'Pelaksanaan Penerimaan Mahasiswa Baru (6 prinsip: kualitas, keadilan, inklusivitas, transparansi, akuntabilitas, fleksibilitas)', ['STD-04'], null],
            ['K3', 'E.10', 'I', 1.25, false, 'Kualitas Input Mahasiswa & Rasio Pendaftar terhadap Lulus Seleksi (5 tahun terakhir)', ['STD-04'], 'rasio_pendaftar_terhadap_maba >= 4 ? 4 : (rasio_pendaftar_terhadap_maba >= 2 ? 3 : 2)'],
            ['K3', 'E.11', 'I', 1.25, false, 'Rasio Jumlah DTPS terhadap Jumlah Mahasiswa & analisis ketercapaiannya', ['STD-06'], 'rasio_mhs_per_dtps >= 15 && rasio_mhs_per_dtps <= 35 ? 4 : (rasio_mhs_per_dtps > 0 && rasio_mhs_per_dtps <= 45 ? 3 : 2)'],
            ['K3', 'E.12', 'P', 1.25, false, 'Ketersediaan, Aksesibilitas, dan Kualitas Layanan Mahasiswa (7 jenis layanan termasuk difabel)', ['STD-04'], null],
            ['K3', 'E.13', 'P', 1.50, false, 'Perlindungan Mahasiswa dari perundungan, pelecehan seksual, dan intoleransi (PPKS)', ['STD-04'], null],
            ['K3', 'E.14', 'O', 2.00, false, 'Prestasi Akademik dan Non-Akademik Mahasiswa (lokal, nasional, internasional 3 th)', ['STD-01'], 'prestasi_internasional_3th >= 1 ? 4 : (prestasi_nasional_3th >= 2 ? 3 : 2)'],
            ['K3', 'E.15', 'O', 2.50, true, 'Produktivitas Karya Inovatif dan/atau Publikasi Ilmiah Mahasiswa (>= 15% mhs 5 th — SYARAT PERLU)', ['STD-01', 'STD-16'], null],
            ['K3', 'E.16', 'O', 1.50, false, 'Pengukuran & Tingkat Kepuasan Mahasiswa terhadap kinerja dosen, layanan & fasilitas', ['STD-04'], null],
            ['K3', 'E.17', 'O', 1.50, false, 'Evaluasi dan Refleksi terhadap Kriteria Mahasiswa dan Tindak Lanjut', ['STD-04'], null],

            // Kriteria 4 (7 elemen: 1.25+1.50+1.25+1.75+1.75+1.25+1.50 = 10.25)
            ['K4', 'E.18', 'I', 1.25, false, 'Pelaksanaan Seleksi Dosen dan Tenaga Kependidikan (6 aspek transparan & berbasis kompetensi)', ['STD-06'], null],
            ['K4', 'E.19', 'I', 1.50, true, 'Kualifikasi Akademik Doktor (>= 1 DTPS S3) & Jabatan Akademik (>= 2 Lektor) — SYARAT PERLU', ['STD-06'], 'jumlah_dtps_doktor >= 2 && jumlah_dtps_min_lektor >= 3 ? 4 : (jumlah_dtps_doktor >= 1 && jumlah_dtps_min_lektor >= 2 ? 3 : 2)'],
            ['K4', 'E.20', 'P', 1.25, false, 'Beban Kerja DTPS (EWMP ideal 12–16 SKS) dan analisis distribusi beban kerja', ['STD-06'], 'ewmp_rata_rata >= 12 && ewmp_rata_rata <= 16 ? 4 : (ewmp_rata_rata >= 10 && ewmp_rata_rata <= 18 ? 3 : 2)'],
            ['K4', 'E.21', 'O', 1.75, false, 'Pengakuan / Rekognisi Kepakaran DTPS (visiting, keynote, editor/reviewer, narasumber, penghargaan)', ['STD-06', 'STD-09'], null],
            ['K4', 'E.22', 'P', 1.75, false, 'Pengembangan Kompetensi DTPS (postdoc, sertifikasi, workshop >= 32 jam, konferensi 3 th)', ['STD-06'], null],
            ['K4', 'E.23', 'I', 1.25, false, 'Pengembangan Kompetensi Tenaga Kependidikan (studi lanjut, sertifikasi, workshop >= 16 jam)', ['STD-06'], null],
            ['K4', 'E.24', 'O', 1.50, false, 'Evaluasi dan Refleksi terhadap Kriteria Dosen dan Tenaga Kependidikan dan Tindak Lanjut', ['STD-06'], null],

            // Kriteria 5 (6 elemen: 1.00+1.50+1.25+1.25+1.25+1.50 = 7.75)
            ['K5', 'E.25', 'I', 1.00, false, 'Perencanaan dan Pengelolaan Keuangan yang transparan dan berbasis sistem informasi', ['STD-08'], null],
            ['K5', 'E.26', 'I', 1.50, false, 'Penggunaan Anggaran Operasional Pendidikan, Penelitian, dan PkM secara memadai', ['STD-08', 'STD-11', 'STD-14'], 'rata_dana_penelitian_per_dtps_per_tahun >= 10000000 && rata_dana_pkm_per_dtps_per_tahun >= 5000000 ? 4 : (rata_dana_penelitian_per_dtps_per_tahun >= 7000000 && rata_dana_pkm_per_dtps_per_tahun >= 3000000 ? 3 : 2)'],
            ['K5', 'E.27', 'I', 1.25, false, 'Ketersediaan dan Aksesibilitas Sarana dan Prasarana Utama Pendidikan (7 aspek)', ['STD-07'], null],
            ['K5', 'E.28', 'I', 1.25, false, 'Ketersediaan dan Aksesibilitas Teknologi Informasi & Platform Digital (7 aspek)', ['STD-07'], null],
            ['K5', 'E.29', 'I', 1.25, false, 'Jaminan Pemenuhan Standar Keamanan, Keselamatan, dan Kesehatan Lingkungan (K3L)', ['STD-07'], null],
            ['K5', 'E.30', 'O', 1.50, false, 'Evaluasi dan Refleksi terhadap Kriteria Keuangan, Sarana, dan Prasarana dan Tindak Lanjut', ['STD-07', 'STD-08'], null],

            // Kriteria 6: Pendidikan (21 elemen: total = 32.75)
            ['K6', 'E.31', 'I', 1.50, false, 'Pengembangan Kurikulum Berbasis Luaran (OBE) melibatkan stakeholder internal/eksternal', ['STD-05'], null],
            ['K6', 'E.32', 'P', 2.00, false, 'Pelaksanaan Pembelajaran sesuai RPS, kolaboratif, fleksibel, assessment for learning & TI', ['STD-02'], null],
            ['K6', 'E.33', 'P', 2.00, false, 'Integrasi Hasil Penelitian dan/atau PkM dalam Pembelajaran (materi ajar & MK inti)', ['STD-02'], 'jumlah_integrasi_pembelajaran_3th >= 4 ? 4 : (jumlah_integrasi_pembelajaran_3th >= 2 ? 3 : 2)'],
            ['K6', 'E.34', 'P', 2.00, false, 'Penilaian Pembelajaran sesuai Sub-CPMK, beragam teknik, umpan balik konstruktif & banding', ['STD-03'], null],
            ['K6', 'E.35', 'P', 2.00, true, 'Perkuliahan Microteaching atau Keterampilan Sejenis (lab, frekuensi, 8 keterampilan, refleksi — SYARAT PERLU)', ['STD-02', 'STD-16'], null],
            ['K6', 'E.36', 'P', 1.75, false, 'Pelaksanaan Magang Kependidikan / Praktik Lapangan (7 aspek & durasi 3–6 bulan)', ['STD-02'], null],
            ['K6', 'E.37', 'P', 1.50, false, 'Pembimbingan Magang Kependidikan secara intensif dan berkualitas', ['STD-02'], null],
            ['K6', 'E.38', 'P', 1.50, false, 'Peningkatan Suasana Akademik melalui kegiatan ilmiah berkala di luar kelas', ['STD-02'], null],
            ['K6', 'E.39', 'P', 1.75, false, 'Pembimbingan Tugas Akhir (panduan, sistem informasi, rasio & frekuensi bimbingan)', ['STD-02', 'STD-16'], null],
            ['K6', 'E.40', 'O', 1.00, false, 'Indeks Prestasi Kumulatif (IPK) Rata-Rata Lulusan dalam 3 tahun terakhir', ['STD-01'], 'ipk_rata_rata_3th >= 3.25 ? 4 : (ipk_rata_rata_3th >= 2.75 ? 3 : 2)'],
            ['K6', 'E.41', 'O', 1.50, false, 'Rata-rata Masa Studi Lulusan dalam 3 tahun terakhir', ['STD-01'], 'masa_studi_rata_rata_3th > 0 && masa_studi_rata_rata_3th <= 4.0 ? 4 : (masa_studi_rata_rata_3th <= 4.5 ? 3 : 2)'],
            ['K6', 'E.42', 'O', 1.50, false, 'Kelulusan Tepat Waktu sesuai Masa Tempuh Kurikulum (MTK)', ['STD-01'], 'persen_lulus_tepat_waktu >= 50 ? 4 : (persen_lulus_tepat_waktu >= 35 ? 3 : 2)'],
            ['K6', 'E.43', 'O', 1.50, false, 'Keberhasilan Studi Mahasiswa', ['STD-01'], null],
            ['K6', 'E.44', 'P', 1.50, false, 'Pelaksanaan Tracer Study (6 aspek: terkoordinasi, reguler, instrumen inti, analisis & tindak lanjut)', ['STD-01'], null],
            ['K6', 'E.45', 'O', 1.25, false, 'Kesiapkerjaan, Kewirausahaan, Studi Lanjut, dan PPG Lulusan', ['STD-01'], null],
            ['K6', 'E.46', 'O', 1.00, false, 'Waktu Tunggu Mendapatkan Pekerjaan Pertama (<= 6 bulan)', ['STD-01'], 'waktu_tunggu_rata_rata_bulan > 0 && waktu_tunggu_rata_rata_bulan < 6 ? 4 : (waktu_tunggu_rata_rata_bulan <= 12 ? 3 : 2)'],
            ['K6', 'E.47', 'O', 1.00, false, 'Kesesuaian Bidang Kerja Lulusan (>= 60%)', ['STD-01'], 'kesesuaian_bidang_rata_rata_persen >= 60 ? 4 : (kesesuaian_bidang_rata_rata_persen >= 45 ? 3 : 2)'],
            ['K6', 'E.48', 'O', 1.50, false, 'Evaluasi Tingkat Kepuasan Pengguna Lulusan (9 aspek kompetensi)', ['STD-01', 'STD-04'], null],
            ['K6', 'E.49', 'O', 2.00, true, 'Asesmen, Evaluasi & Tindak Lanjut Pencapaian CPL pada MK Penciri Keilmuan — SYARAT PERLU', ['STD-01'], null],
            ['K6', 'E.50', 'P', 1.50, false, 'Evaluasi Kurikulum (mikro tiap tahun & makro 5 tahunan melibatkan stakeholder)', ['STD-05'], null],
            ['K6', 'E.51', 'O', 1.50, false, 'Evaluasi dan Refleksi terhadap Kriteria Pendidikan dan Tindak Lanjut', ['STD-02'], null],

            // Kriteria 7: Penelitian (7 elemen: 1.00+2.25+1.00+2.50+2.00+2.00+1.50 = 12.25)
            ['K7', 'E.52', 'I', 1.00, false, 'Peta Jalan Penelitian mendukung visi keilmuan PS & analisis relevansinya', ['STD-10'], null],
            ['K7', 'E.53', 'O', 2.25, false, 'Produktivitas Penelitian DTPS (dana mandiri/PT, dalam negeri, luar negeri 3 th)', ['STD-11'], 'jumlah_penelitian_3th >= 6 ? 4 : (jumlah_penelitian_3th >= 3 ? 3 : 2)'],
            ['K7', 'E.54', 'P', 1.00, false, 'Pelibatan Mahasiswa dalam Penelitian DTPS (>= 75% judul penelitian)', ['STD-10'], 'persen_penelitian_libatkan_mhs >= 75 ? 4 : (persen_penelitian_libatkan_mhs >= 50 ? 3 : 2)'],
            ['K7', 'E.55', 'O', 2.50, false, 'Jumlah Publikasi Karya Ilmiah DTPS (jurnal, seminar, media massa 3 th)', ['STD-09'], 'total_publikasi_3th >= 6 ? 4 : (total_publikasi_3th >= 3 ? 3 : 2)'],
            ['K7', 'E.56', 'O', 2.00, true, 'Jumlah DTPS Publikasi Karya Ilmiah (>= 20% DTPS min. Sinta 4 / Internasional 3 th — SYARAT PERLU)', ['STD-09'], 'persen_dtps_publikasi_min_sinta4_3th >= 35 ? 4 : (persen_dtps_publikasi_min_sinta4_3th >= 20 ? 3 : 2)'],
            ['K7', 'E.57', 'O', 2.00, false, 'Jumlah Artikel Ilmiah DTPS yang Disitasi dalam 3 tahun terakhir', ['STD-09'], 'total_sitasi_3th >= 20 ? 4 : (total_sitasi_3th >= 10 ? 3 : 2)'],
            ['K7', 'E.58', 'O', 1.50, false, 'Evaluasi dan Refleksi terhadap Kriteria Penelitian dan Tindak Lanjut', ['STD-09', 'STD-10'], null],

            // Kriteria 8: PkM (3 elemen: 2.00+1.00+1.50 = 4.50)
            ['K8', 'E.59', 'O', 2.00, false, 'Produktivitas PkM DTPS (dana mandiri/PT, dalam negeri, luar negeri 3 th)', ['STD-12', 'STD-13'], 'jumlah_pkm_3th >= 4 ? 4 : (jumlah_pkm_3th >= 2 ? 3 : 2)'],
            ['K8', 'E.60', 'P', 1.00, false, 'Pelibatan Mahasiswa dalam Kegiatan PkM DTPS (>= 75%)', ['STD-13'], 'persen_pkm_libatkan_mhs >= 75 ? 4 : (persen_pkm_libatkan_mhs >= 50 ? 3 : 2)'],
            ['K8', 'E.61', 'O', 1.50, false, 'Evaluasi dan Refleksi terhadap Kriteria PkM dan Tindak Lanjut', ['STD-12', 'STD-13'], null],

            // Kriteria 9: Penjaminan Mutu (4 elemen: 1.75+1.75+2.50+1.50 = 7.50) -> Grand Total = 100.00!
            ['K9', 'E.62', 'I', 1.75, false, 'Terbentuknya Unsur Pelaksana Penjaminan Mutu di UPPS (SK, struktur, jobdesc, SDM kompeten)', ['STD-04'], null],
            ['K9', 'E.63', 'I', 1.75, false, 'Ketersediaan 4 Perangkat Penjaminan Mutu (Kebijakan, Pedoman PPEPP, Standar, Formulir) berbasis TI', ['STD-04'], null],
            ['K9', 'E.64', 'P', 2.50, true, 'Pelaksanaan SPMI dengan Siklus PPEPP Standar Pendidikan Tinggi berbasis TI — SYARAT PERLU', ['STD-04'], null],
            ['K9', 'E.65', 'O', 1.50, false, 'Evaluasi dan Refleksi terhadap Kriteria Penjaminan Mutu dan Tindak Lanjut', ['STD-04'], null],
        ];

        $rubrik = [
            '4' => 'Melampaui seluruh parameter mutu secara optimal dengan bukti lengkap dan sahih.',
            '3' => 'Memenuhi parameter pelampauan SN Dikti untuk Unggul 3 Tahun dengan bukti lengkap.',
            '2' => 'Memenuhi SN Dikti dasar namun belum melampaui parameter Unggul.',
            '1' => 'Belum memenuhi standar mutu minimal yang ditetapkan.',
        ];

        foreach ($elemen as $idx => [$kodeKrit, $kodeButir, $klaster, $bobot100, $syarat, $teks, $spmiCodes, $rumus]) {
            $krit = $kritModels[$kodeKrit];
            $butir = ButirInstrumen::updateOrCreate(
                ['kriteria_instrumen_id' => $krit->id, 'kode' => $kodeButir],
                [
                    'urutan' => $idx + 1,
                    'elemen' => $teks,
                    'deskriptor' => $teks,
                    'klaster' => KlasterStandar::from($klaster),
                    'bobot' => round($bobot100 * 4, 2), // skala 400
                    'tipe_butir' => $rumus ? TipeButir::KuantitatifOtomatis : TipeButir::Kualitatif,
                    'rumus_kuantitatif' => $rumus,
                    'is_syarat_perlu' => $syarat,
                    'skor_minimal_syarat_perlu' => $syarat ? 3.00 : null,
                    'rubrik_json' => $rubrik,
                ]
            );

            $stdIds = array_values(array_filter(array_map(fn ($c) => $standarMap[$c] ?? null, $spmiCodes)));
            if ($stdIds !== []) {
                $butir->standarSpmi()->sync($stdIds);
            }
        }

        foreach ($kritModels as $k) {
            $k->update(['bobot_total' => $k->butir()->sum('bobot')]);
        }
    }
}
