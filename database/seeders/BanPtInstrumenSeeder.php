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
 * Seeder Instrumen Resmi BAN-PT:
 * 1) BANPT-IAPS-4.0-S1 — Program Sarjana (9 Kriteria + A/B/D, 50 Butir, Bobot 400.00, Syarat Perlu Unggul PerBAN-PT 5/2019).
 *    Digunakan Prodi: SASINDO, HES, HKI, HB.
 * 2) BANPT-IAPT-4.0-PT — Akreditasi Perguruan Tinggi / Institusi (PerBAN-PT No. 27/2024: 4 Kriteria, 39 Indikator).
 *    Digunakan untuk APT Universitas Annuqayah.
 */
class BanPtInstrumenSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $banpt = LembagaAkreditasi::where('kode', 'BANPT')->firstOrFail();
            $standarMap = StandarSpmi::pluck('id', 'kode')->all();

            $this->seedIapsSarjana($banpt, $standarMap);
            $this->seedIaptInstitusi($banpt, $standarMap);
        });
    }

    /**
     * @param  array<string, int>  $standarMap
     */
    private function seedIapsSarjana(LembagaAkreditasi $banpt, array $standarMap): void
    {
        $versi = VersiInstrumen::updateOrCreate(
            ['kode' => 'BANPT-IAPS-4.0-S1'],
            [
                'lembaga_akreditasi_id' => $banpt->id,
                'nama' => 'IAPS 4.0 BAN-PT — Program Sarjana (9 Kriteria, 50 Butir)',
                'jenjang' => 'S1',
                'versi' => '4.0',
                'tipe_skoring' => TipeSkoring::Berbobot400,
                'skala_maks' => 400.00,
                'aktif' => true,
                'berlaku_mulai' => '2019-04-01',
                'keterangan' => 'Peraturan BAN-PT No. 5/2019 (9 Kriteria + Kondisi Eksternal, Profil UPPS & Analisis Pengembangan, skala 400). Syarat Perlu Peringkat Unggul >= 3.50 pada Kualifikasi Doktor DTPS, Jabatan Akademik, Waktu Tunggu & Kesesuaian Bidang Kerja; bobot dapat disinkronkan via Impor Excel Instrumen.',
                'aturan_peringkat_json' => [
                    'agregasi' => 'jumlah_berbobot',
                    'skala_maks' => 400,
                    'peringkat' => [
                        ['status' => 'Unggul', 'syarat' => ['nilai_akhir >= 361', 'semua_syarat_perlu_lulus']],
                        ['status' => 'Baik Sekali', 'syarat' => ['nilai_akhir >= 301']],
                        ['status' => 'Baik (Terakreditasi)', 'syarat' => ['nilai_akhir >= 200']],
                        ['status' => 'Tidak Terakreditasi', 'syarat' => ['lainnya']],
                    ],
                ],
            ]
        );

        $kritDefs = [
            ['A', 1, 'A. Kondisi Eksternal'],
            ['B', 2, 'B. Profil Unit Pengelola Program Studi (UPPS)'],
            ['C1', 3, 'C1. Visi, Misi, Tujuan, dan Strategi (VMTS)'],
            ['C2', 4, 'C2. Tata Pamong, Tata Kelola, dan Kerja Sama'],
            ['C3', 5, 'C3. Mahasiswa'],
            ['C4', 6, 'C4. Sumber Daya Manusia'],
            ['C5', 7, 'C5. Keuangan, Sarana, dan Prasarana'],
            ['C6', 8, 'C6. Pendidikan'],
            ['C7', 9, 'C7. Penelitian'],
            ['C8', 10, 'C8. Pengabdian kepada Masyarakat'],
            ['C9', 11, 'C9. Luaran dan Capaian Tridharma'],
            ['D', 12, 'D. Analisis dan Penetapan Program Pengembangan'],
        ];

        $kritModels = [];
        foreach ($kritDefs as [$kode, $urutan, $nama]) {
            $kritModels[$kode] = KriteriaInstrumen::updateOrCreate(
                ['versi_instrumen_id' => $versi->id, 'kode' => $kode],
                ['urutan' => $urutan, 'nama' => $nama]
            );
        }

        // Format: [krit, kode, klaster, bobot, syaratPerlu, skorMinSp, elemen, spmiCodes, rumus]
        // Total bobot = 4+4+8+34+26+62+30+64+26+20+106+16 = 400.00 (50 butir)
        $butirList = [
            // A (4)
            ['A', 'A.1', 'I', 4.00, false, null, 'Analisis aspek makro dan mikro kondisi eksternal lingkungan strategis pengembangan UPPS dan PS', ['STD-04', 'STD-15'], null],
            // B (4)
            ['B', 'B.1', 'I', 4.00, false, null, 'Profil UPPS: sejarah, struktur organisasi, daftar program studi, sumber daya, dan capaian strategis', ['STD-04'], null],
            // C1 (8)
            ['C1', 'C1.1', 'I', 4.00, false, null, 'Kesesuaian Visi, Misi, Tujuan, dan Strategi (VMTS) UPPS dan Visi Keilmuan PS dengan institusi', ['STD-04', 'STD-15'], null],
            ['C1', 'C1.2', 'P', 4.00, false, null, 'Mekanisme penyusunan, sosialisasi, pemahaman, dan pencapaian rencana strategis UPPS/PS', ['STD-04'], null],
            // C2 (34)
            ['C2', 'C2.1', 'I', 6.00, false, null, 'Kelengkapan struktur organisasi dan keberfungsian sistem tata pamong (kredibel, transparan, akuntabel, bertanggung jawab, adil)', ['STD-04'], null],
            ['C2', 'C2.2', 'P', 6.00, false, null, 'Kepemimpinan operasional, organisasional, dan publik serta pengelolaan sumber daya UPPS', ['STD-04'], null],
            ['C2', 'C2.3', 'P', 10.00, true, 3.00, 'Keterlaksanaan Sistem Penjaminan Mutu Internal (SPMI) akademik & non-akademik melalui siklus PPEPP — SYARAT PERLU', ['STD-04'], null],
            ['C2', 'C2.4', 'O', 6.00, false, null, 'Kerja sama pendidikan, penelitian, dan PkM tingkat lokal, nasional, dan internasional yang relevan dan bermanfaat', ['STD-02', 'STD-10', 'STD-13'], 'kerja_sama_internasional >= 2 ? 4 : (kerja_sama_nasional >= 6 ? 3 : 2)'],
            ['C2', 'C2.5', 'O', 6.00, false, null, 'Pengukuran kepuasan pemangku kepentingan (mahasiswa, dosen, tendik, lulusan, pengguna, mitra) dan tindak lanjutnya', ['STD-04'], null],
            // C3 (26)
            ['C3', 'C3.1', 'P', 8.00, false, null, 'Sistem seleksi penerimaan mahasiswa baru dan rasio keketatan pendaftar terhadap pendaftar lulus seleksi', ['STD-04'], 'rasio_pendaftar_terhadap_maba >= 4 ? 4 : (rasio_pendaftar_terhadap_maba >= 2 ? 3 : 2)'],
            ['C3', 'C3.2', 'I', 6.00, false, null, 'Upaya peningkatan animo calon mahasiswa dan keberagaman asal wilayah/mahasiswa asing', ['STD-04'], null],
            ['C3', 'C3.3', 'P', 6.00, false, null, 'Ketersediaan dan mutu layanan kemahasiswaan (penalaran, minat bakat, kesejahteraan, bimbingan karir, kewirausahaan)', ['STD-04'], null],
            ['C3', 'C3.4', 'O', 6.00, false, null, 'Aksesibilitas, efektivitas, dan tingkat kepuasan mahasiswa terhadap layanan kemahasiswaan', ['STD-04'], null],
            // C4 (62)
            ['C4', 'C4.1', 'I', 10.00, true, 3.00, 'Kecukupan jumlah Dosen Tetap Program Studi (DTPS) sesuai bidang keahlian inti PS — SYARAT PERLU', ['STD-06'], 'jumlah_dtps >= 12 ? 4 : (jumlah_dtps >= 6 ? 3 : (jumlah_dtps >= 5 ? 2 : 1))'],
            ['C4', 'C4.2', 'I', 12.00, true, 3.50, 'Kualifikasi Akademik Doktor (S3) DTPS (>= 50% untuk skor maksimal) — SYARAT PERLU UNGGUL (>= 3.50)', ['STD-06'], 'persen_dtps_doktor >= 50 ? 4 : (persen_dtps_doktor >= 35 ? 3.5 : (persen_dtps_doktor >= 15 ? 3 : 2))'],
            ['C4', 'C4.3', 'I', 10.00, true, 3.50, 'Jabatan Akademik DTPS (Guru Besar, Lektor Kepala, Lektor) — SYARAT PERLU UNGGUL (>= 3.50)', ['STD-06'], 'persen_dtps_min_lektor >= 70 ? 4 : (persen_dtps_min_lektor >= 50 ? 3.5 : (persen_dtps_min_lektor >= 30 ? 3 : 2))'],
            ['C4', 'C4.4', 'I', 8.00, false, null, 'Rasio jumlah mahasiswa program studi terhadap jumlah DTPS', ['STD-06'], 'rasio_mhs_per_dtps >= 15 && rasio_mhs_per_dtps <= 35 ? 4 : (rasio_mhs_per_dtps > 0 && rasio_mhs_per_dtps <= 45 ? 3 : 2)'],
            ['C4', 'C4.5', 'P', 8.00, false, null, 'Ekuivalensi Waktu Mengajar Penuh (EWMP) DTPS ideal (12–16 SKS) & pembimbingan tugas akhir', ['STD-06'], 'ewmp_rata_rata >= 12 && ewmp_rata_rata <= 16 ? 4 : (ewmp_rata_rata >= 10 && ewmp_rata_rata <= 18 ? 3 : 2)'],
            ['C4', 'C4.6', 'O', 8.00, false, null, 'Pengakuan / rekognisi atas kepakaran/prestasi/kinerja DTPS dan pengembangan kompetensi dosen', ['STD-06', 'STD-09'], null],
            ['C4', 'C4.7', 'I', 6.00, false, null, 'Kecukupan, kualifikasi, sertifikat kompetensi, dan pengembangan tenaga kependidikan/laboran/pustakawan', ['STD-06'], null],
            // C5 (30)
            ['C5', 'C5.1', 'I', 8.00, false, null, 'Biaya operasional pendidikan per mahasiswa per tahun dan proporsi realisasi anggaran', ['STD-08'], 'dana_operasional_per_mhs_ts >= 20000000 ? 4 : (dana_operasional_per_mhs_ts >= 10000000 ? 3 : 2)'],
            ['C5', 'C5.2', 'I', 8.00, false, null, 'Rata-rata dana penelitian dan dana PkM per DTPS per tahun dalam 3 tahun terakhir', ['STD-11', 'STD-14'], 'rata_dana_penelitian_per_dtps_per_tahun >= 10000000 && rata_dana_pkm_per_dtps_per_tahun >= 5000000 ? 4 : (rata_dana_penelitian_per_dtps_per_tahun >= 5000000 ? 3 : 2)'],
            ['C5', 'C5.3', 'I', 8.00, false, null, 'Realisasi investasi SDM, sarana dan prasarana pendidikan, penelitian, dan PkM', ['STD-07', 'STD-08'], null],
            ['C5', 'C5.4', 'I', 6.00, false, null, 'Kecukupan, aksesibilitas, mutu sarana prasarana pembelajaran, TIK, perpustakaan, serta K3L', ['STD-07'], null],
            // C6 (64)
            ['C6', 'C6.1', 'I', 12.00, true, 3.00, 'Kurikulum berbasis OBE: keterlibatan stakeholder, kesesuaian CPL dengan KKNI/SN Dikti & struktur MK — SYARAT PERLU', ['STD-05'], null],
            ['C6', 'C6.2', 'P', 10.00, false, null, 'Karakteristik proses pembelajaran (interaktif, holistik, integratif, saintifik, kontekstual, kolaboratif, berpusat mhs)', ['STD-02'], null],
            ['C6', 'C6.3', 'P', 10.00, false, null, 'Ketersediaan, kedalaman, dan keterlaksanaan Rencana Pembelajaran Semester (RPS) sesuai CPL', ['STD-02', 'STD-05'], null],
            ['C6', 'C6.4', 'P', 8.00, false, null, 'Monitoring, evaluasi, dan penilaian pembelajaran yang transparan, valid, akuntabel & mendukung MBKM', ['STD-03'], null],
            ['C6', 'C6.5', 'P', 8.00, false, null, 'Integrasi kegiatan penelitian dan PkM DTPS ke dalam mata kuliah / materi pembelajaran', ['STD-02'], 'jumlah_integrasi_pembelajaran_3th >= 4 ? 4 : (jumlah_integrasi_pembelajaran_3th >= 2 ? 3 : 2)'],
            ['C6', 'C6.6', 'P', 8.00, false, null, 'Suasana akademik berkala (kuliah tamu, seminar, lokakarya, diskusi ilmiah) dan bimbingan akademik', ['STD-02'], null],
            ['C6', 'C6.7', 'O', 8.00, false, null, 'Kepuasan mahasiswa terhadap proses pendidikan dan tindak lanjut hasil survei EDOM/kepuasan', ['STD-02', 'STD-04'], null],
            // C7 (26)
            ['C7', 'C7.1', 'I', 8.00, false, null, 'Relevansi penelitian pada UPPS dengan peta jalan penelitian yang memayungi tema penelitian dosen & mahasiswa', ['STD-10'], null],
            ['C7', 'C7.2', 'P', 10.00, false, null, 'Pelaksanaan penelitian DTPS yang melibatkan mahasiswa dalam 3 tahun terakhir', ['STD-10', 'STD-11'], 'persen_penelitian_libatkan_mhs >= 50 ? 4 : (persen_penelitian_libatkan_mhs >= 25 ? 3 : 2)'],
            ['C7', 'C7.3', 'O', 8.00, false, null, 'Penelitian DTPS yang menjadi rujukan tema tesis/skripsi mahasiswa dan evaluasi kesesuaian peta jalan', ['STD-10', 'STD-16'], null],
            // C8 (20)
            ['C8', 'C8.1', 'I', 6.00, false, null, 'Relevansi PkM pada UPPS dengan peta jalan PkM dan visi keilmuan program studi', ['STD-13'], null],
            ['C8', 'C8.2', 'P', 8.00, false, null, 'Pelaksanaan PkM DTPS yang melibatkan mahasiswa dalam 3 tahun terakhir', ['STD-13', 'STD-14'], 'persen_pkm_libatkan_mhs >= 50 ? 4 : (persen_pkm_libatkan_mhs >= 25 ? 3 : 2)'],
            ['C8', 'C8.3', 'O', 6.00, false, null, 'Evaluasi kesesuaian dan kebermanfaatan kegiatan PkM bagi masyarakat sasaran', ['STD-12', 'STD-13'], null],
            // C9 (106)
            ['C9', 'C9.1', 'O', 8.00, false, null, 'Analisis pemenuhan capaian pembelajaran lulusan (CPL) yang diukur secara sahih dan berkelanjutan', ['STD-01'], null],
            ['C9', 'C9.2', 'O', 8.00, false, null, 'Indeks Prestasi Kumulatif (IPK) rata-rata lulusan dalam 3 tahun terakhir', ['STD-01'], 'ipk_rata_rata_3th >= 3.25 ? 4 : (ipk_rata_rata_3th >= 2.75 ? 3 : 2)'],
            ['C9', 'C9.3', 'O', 8.00, false, null, 'Prestasi akademik dan non-akademik mahasiswa tingkat lokal, nasional, dan internasional (3 th)', ['STD-01'], 'prestasi_internasional_3th >= 1 ? 4 : (prestasi_nasional_3th >= 2 ? 3 : 2)'],
            ['C9', 'C9.4', 'O', 8.00, false, null, 'Rata-rata masa studi lulusan dalam 3 tahun terakhir', ['STD-01'], 'masa_studi_rata_rata_3th > 0 && masa_studi_rata_rata_3th <= 4.5 ? 4 : (masa_studi_rata_rata_3th <= 5.0 ? 3 : 2)'],
            ['C9', 'C9.5', 'O', 10.00, false, null, 'Persentase kelulusan tepat waktu dan keberhasilan studi mahasiswa', ['STD-01'], 'persen_lulus_tepat_waktu >= 50 ? 4 : (persen_lulus_tepat_waktu >= 35 ? 3 : 2)'],
            ['C9', 'C9.6', 'O', 12.00, true, 3.50, 'Waktu tunggu lulusan untuk mendapatkan pekerjaan pertama (<= 6 bulan) — SYARAT PERLU UNGGUL (>= 3.50)', ['STD-01'], 'waktu_tunggu_rata_rata_bulan > 0 && waktu_tunggu_rata_rata_bulan <= 6 ? 4 : (waktu_tunggu_rata_rata_bulan <= 12 ? 3.5 : (waktu_tunggu_rata_rata_bulan <= 18 ? 3 : 2))'],
            ['C9', 'C9.7', 'O', 12.00, true, 3.50, 'Kesesuaian bidang kerja lulusan dengan profil lulusan prodi (>= 60%) — SYARAT PERLU UNGGUL (>= 3.50)', ['STD-01'], 'kesesuaian_bidang_rata_rata_persen >= 60 ? 4 : (kesesuaian_bidang_rata_rata_persen >= 45 ? 3.5 : (kesesuaian_bidang_rata_rata_persen >= 30 ? 3 : 2))'],
            ['C9', 'C9.8', 'O', 10.00, false, null, 'Pelaksanaan Tracer Study dan tingkat kepuasan pengguna lulusan (7 aspek kompetensi)', ['STD-01', 'STD-04'], null],
            ['C9', 'C9.9', 'O', 12.00, false, null, 'Publikasi ilmiah DTPS dan mahasiswa pada jurnal nasional terakreditasi & internasional (3 th)', ['STD-09'], 'total_publikasi_3th >= 6 ? 4 : (total_publikasi_3th >= 3 ? 3 : 2)'],
            ['C9', 'C9.10', 'O', 8.00, false, null, 'Karya ilmiah DTPS/mahasiswa yang disitasi dalam 3 tahun terakhir', ['STD-09'], 'total_sitasi_3th >= 20 ? 4 : (total_sitasi_3th >= 10 ? 3 : 2)'],
            ['C9', 'C9.11', 'O', 10.00, false, null, 'Luaran penelitian & PkM lainnya: HKI (Paten, Hak Cipta), TTG, Produk, Buku ber-ISBN (3 th)', ['STD-09', 'STD-12'], 'total_hki_buku_produk_3th >= 3 ? 4 : (total_hki_buku_produk_3th >= 1 ? 3 : 2)'],
            // D (16)
            ['D', 'D.1', 'O', 8.00, false, null, 'Analisis capaian kinerja UPPS dan PS lintas 9 kriteria serta identifikasi akar masalah', ['STD-04'], null],
            ['D', 'D.2', 'O', 8.00, false, null, 'Analisis SWOT dan penetapan strategi program pengembangan berkelanjutan UPPS dan PS', ['STD-04', 'STD-15'], null],
        ];

        $rubrik = [
            '4' => 'Sangat baik: melampaui SN Dikti secara komprehensif dengan bukti sahih dan berkelanjutan.',
            '3' => 'Baik: memenuhi SN Dikti secara konsisten dengan bukti lengkap.',
            '2' => 'Cukup: memenuhi batas minimal SN Dikti, perlu perbaikan dokumentasi/konsistensi.',
            '1' => 'Kurang: belum memenuhi standar minimal yang ditetapkan.',
        ];

        foreach ($butirList as $idx => [$kodeKrit, $kodeButir, $klaster, $bobot, $syarat, $skorMinSp, $teks, $spmiCodes, $rumus]) {
            $krit = $kritModels[$kodeKrit];
            $butir = ButirInstrumen::updateOrCreate(
                ['kriteria_instrumen_id' => $krit->id, 'kode' => $kodeButir],
                [
                    'urutan' => $idx + 1,
                    'elemen' => $teks,
                    'deskriptor' => $teks,
                    'klaster' => KlasterStandar::from($klaster),
                    'bobot' => $bobot,
                    'tipe_butir' => $rumus ? TipeButir::KuantitatifOtomatis : TipeButir::Kualitatif,
                    'rumus_kuantitatif' => $rumus,
                    'is_syarat_perlu' => $syarat,
                    'skor_minimal_syarat_perlu' => $syarat ? ($skorMinSp ?? 3.00) : null,
                    'rubrik_json' => $rubrik,
                ]
            );

            $stdIds = array_values(array_filter(array_map(fn ($c) => $standarMap[$c] ?? null, $spmiCodes)));
            if ($stdIds !== []) {
                $butir->standarSpmi()->sync($stdIds);
            }
        }

        foreach ($kritModels as $k) {
            $k->update(['bobot_total' => round($k->butir()->sum('bobot'), 2)]);
        }
    }

    /**
     * @param  array<string, int>  $standarMap
     */
    private function seedIaptInstitusi(LembagaAkreditasi $banpt, array $standarMap): void
    {
        $versi = VersiInstrumen::updateOrCreate(
            ['kode' => 'BANPT-IAPT-4.0-PT'],
            [
                'lembaga_akreditasi_id' => $banpt->id,
                'nama' => 'IAPT 4.0 BAN-PT — Akreditasi Perguruan Tinggi / Institusi (39 Indikator)',
                'jenjang' => 'PT',
                'versi' => '4.0',
                'tipe_skoring' => TipeSkoring::BinerMelampaui,
                'skala_maks' => 100.00,
                'aktif' => true,
                'berlaku_mulai' => '2024-11-01',
                'keterangan' => 'Peraturan BAN-PT No. 27 Tahun 2024 tentang IAPT 4.0 (4 Kriteria: Budaya Mutu, Relevansi, Akuntabilitas, Diferensiasi Misi; 39 Indikator). Khusus untuk Akreditasi Perguruan Tinggi (APT) Universitas Annuqayah.',
                'aturan_peringkat_json' => [
                    'agregasi' => 'persen_melampaui',
                    'skala_maks' => 100,
                    'peringkat' => [
                        ['status' => 'Terakreditasi Unggul', 'syarat' => ['persen_melampaui >= 85', 'semua_syarat_perlu_lulus']],
                        ['status' => 'Terakreditasi', 'syarat' => ['persen_melampaui >= 60', 'semua_syarat_perlu_lulus']],
                        ['status' => 'Tidak Terakreditasi', 'syarat' => ['lainnya']],
                    ],
                ],
            ]
        );

        $kritDefs = [
            ['K1', 1, 'Kriteria 1: Budaya Mutu (SPMI & Peningkatan Berkelanjutan)'],
            ['K2', 2, 'Kriteria 2: Relevansi (Pendidikan, Penelitian, dan Pengabdian kepada Masyarakat)'],
            ['K3', 3, 'Kriteria 3: Akuntabilitas (Tata Kelola, Sumber Daya & Integritas PDDikti)'],
            ['K4', 4, 'Kriteria 4: Diferensiasi Misi Perguruan Tinggi'],
        ];

        $kritModels = [];
        foreach ($kritDefs as [$kode, $urutan, $nama]) {
            $kritModels[$kode] = KriteriaInstrumen::updateOrCreate(
                ['versi_instrumen_id' => $versi->id, 'kode' => $kode],
                ['urutan' => $urutan, 'nama' => $nama]
            );
        }

        // 39 Indikator Resmi IAPT 4.0 (9 + 15 + 10 + 5 = 39)
        $indikator = [
            // K1: Budaya Mutu (9)
            ['K1', 'APT-1.1', 'I', false, 'Keberadaan dan kewenangan organ pelaksana penjaminan mutu (LPM, UPM, GPM) pada seluruh tingkat perguruan tinggi', ['STD-04']],
            ['K1', 'APT-1.2', 'P', true, 'Keterlaksanaan siklus PPEPP Sistem Penjaminan Mutu Internal (SPMI) secara konsisten di seluruh unit — SYARAT PERLU', ['STD-04']],
            ['K1', 'APT-1.3', 'I', false, 'Ketersediaan 4 perangkat SPMI (Kebijakan, Manual, Standar Melampaui SN Dikti, Formulir) mutakhir', ['STD-04', 'STD-15']],
            ['K1', 'APT-1.4', 'P', false, 'Pelaksanaan Audit Mutu Internal (AMI) berkala pada seluruh program studi dan unit kerja', ['STD-04']],
            ['K1', 'APT-1.5', 'O', true, 'Efektivitas Rapat Tinjauan Manajemen (RTM) dan penyelesaian Tindakan Koreksi (PTK) tingkat institusi — SYARAT PERLU', ['STD-04']],
            ['K1', 'APT-1.6', 'O', false, 'Pelaporan rutin implementasi SPMI ke sistem informasi nasional (PDDikti/SPMI Kemendiktisaintek)', ['STD-04']],
            ['K1', 'APT-1.7', 'O', false, 'Proporsi status akreditasi program studi (Unggul/Baik Sekali/Terakreditasi) dan kepatuhan pemantauan berkala', ['STD-04']],
            ['K1', 'APT-1.8', 'O', false, 'Pengukuran kepuasan pemangku kepentingan internal & eksternal tingkat institusi disertai publikasi & tindak lanjut', ['STD-04']],
            ['K1', 'APT-1.9', 'O', false, 'Pelaksanaan benchmarking eksternal (nasional/internasional) untuk peningkatan standar mutu institusi', ['STD-04', 'STD-15']],

            // K2: Relevansi (15: Pendidikan 6, Penelitian 5, PkM 4)
            ['K2', 'APT-2.1', 'I', false, 'Kebijakan dan pedoman kurikulum berbasis OBE & KKNI yang selaras kebutuhan DUDIKA dan perkembangan IPTEKS', ['STD-05']],
            ['K2', 'APT-2.2', 'P', true, 'Keterlaksanaan pembelajaran berbasis OBE, pemantauan CPL, dan fasilitasi pembelajaran fleksibel/MBKM — SYARAT PERLU', ['STD-02', 'STD-05']],
            ['K2', 'APT-2.3', 'P', false, 'Sistem penilaian hasil belajar, integritas akademik, pencegahan plagiarisme, dan pemanfaatan TIK/LMS', ['STD-03']],
            ['K2', 'APT-2.4', 'P', false, 'Sistem rekrutmen mahasiswa baru yang adil, inklusif, transparan, dan layanan kemahasiswaan inklusif (termasuk PPKS)', ['STD-04']],
            ['K2', 'APT-2.5', 'O', false, 'Capaian prestasi akademik/non-akademik mahasiswa, ketepatan waktu lulus, dan tingkat keberhasilan studi institusi', ['STD-01']],
            ['K2', 'APT-2.6', 'O', true, 'Sistem Tracer Study terpusat, daya serap lulusan, kesesuaian bidang kerja, dan kepuasan pengguna lulusan — SYARAT PERLU', ['STD-01']],
            ['K2', 'APT-2.7', 'I', false, 'Rencana Induk Penelitian (RIP) institusi yang selaras visi perguruan tinggi dan permasalahan strategis bangsa', ['STD-10']],
            ['K2', 'APT-2.8', 'O', true, 'Produktivitas, pendanaan (internal & hibah eksternal), dan mutu penelitian dosen yang melibatkan mahasiswa — SYARAT PERLU', ['STD-10', 'STD-11']],
            ['K2', 'APT-2.9', 'O', false, 'Produktivitas publikasi ilmiah bereputasi (Sinta/Scopus/WoS), sitasi, dan pengelolaan jurnal ilmiah institusi', ['STD-09']],
            ['K2', 'APT-2.10', 'O', false, 'Perolehan Kekayaan Intelektual (Paten, Hak Cipta, Desain), buku ajar, dan hilirisasi inovasi riset', ['STD-09', 'STD-16']],
            ['K2', 'APT-2.11', 'P', false, 'Integrasi hasil penelitian dan inovasi ke dalam kurikulum, bahan ajar, dan penyelesaian masalah masyarakat', ['STD-02', 'STD-10']],
            ['K2', 'APT-2.12', 'I', false, 'Rencana Strategis Pengabdian kepada Masyarakat (PkM) yang terarah dan berkelanjutan', ['STD-13']],
            ['K2', 'APT-2.13', 'O', true, 'Produktivitas, pendanaan, dan keterlibatan mahasiswa dalam kegiatan PkM berbasis keilmuan — SYARAT PERLU', ['STD-12', 'STD-13', 'STD-14']],
            ['K2', 'APT-2.14', 'O', false, 'Dampak nyata PkM terhadap peningkatan kesejahteraan masyarakat, UMKM, pesantren, dan mitra daerah', ['STD-12']],
            ['K2', 'APT-2.15', 'O', false, 'Rekognisi dan kemitraan strategis Tridharma tingkat regional, nasional, dan internasional', ['STD-02', 'STD-10', 'STD-13']],

            // K3: Akuntabilitas (10)
            ['K3', 'APT-3.1', 'I', false, 'Kejelasan legalitas pendirian, Statuta Perguruan Tinggi, OTK, dan pembagian kewenangan Badan Penyelenggara & Pimpinan PT', ['STD-04']],
            ['K3', 'APT-3.2', 'P', true, 'Penerapan prinsip Good University Governance (transparan, akuntabel, bertanggung jawab, adil, bebas konflik kepentingan) — SYARAT PERLU', ['STD-04']],
            ['K3', 'APT-3.3', 'P', false, 'Sistem perencanaan strategis (RIP/Renstra/RKT), pengelolaan risiko institusi, dan pelaporan kinerja tahunan', ['STD-04']],
            ['K3', 'APT-3.4', 'I', false, 'Sistem pengelolaan dan pengembangan SDM (rekrutmen, studi lanjut S3, jabatan fungsional, sertifikasi dosen & tendik)', ['STD-06']],
            ['K3', 'APT-3.5', 'I', true, 'Kecukupan kualifikasi akademik (Doktor), jabatan akademik (Lektor/LK/GB), dan rasio dosen tetap institusi — SYARAT PERLU', ['STD-06']],
            ['K3', 'APT-3.6', 'I', false, 'Tata kelola keuangan yang sehat, transparan, diaudit akuntan publik/SPI, dan menjamin keberlanjutan pendanaan', ['STD-08']],
            ['K3', 'APT-3.7', 'I', false, 'Kecukupan, aksesibilitas, pemeliharaan sarana prasarana, laboratorium, perpustakaan, TIK, serta standar K3L & ramah difabel', ['STD-07']],
            ['K3', 'APT-3.8', 'P', true, 'Integritas, ketepatan waktu, dan konsistensi pelaporan data akademik perguruan tinggi pada PDDikti — SYARAT PERLU', ['STD-04']],
            ['K3', 'APT-3.9', 'P', false, 'Sistem informasi manajemen terpadu (SIAKAD, Keuangan, SDM, SPMI) yang andal dan aman', ['STD-04', 'STD-07']],
            ['K3', 'APT-3.10', 'O', false, 'Kepatuhan hukum, penegakan kode etik sivitas akademika, serta keterbukaan informasi publik perguruan tinggi', ['STD-04']],

            // K4: Diferensiasi Misi (5)
            ['K4', 'APT-4.1', 'I', true, 'Kejelasan mandat, visi-misi strategis, dan keunikan diferensiasi misi institusi (keislaman/kepesantrenan & IPTEKS) — SYARAT PERLU', ['STD-04', 'STD-15']],
            ['K4', 'APT-4.2', 'P', false, 'Keselarasan portofolio program studi, kurikulum, riset, dan PkM dengan diferensiasi misi yang ditetapkan', ['STD-15', 'STD-16']],
            ['K4', 'APT-4.3', 'I', false, 'Alokasi sumber daya prioritas yang mendukung pencapaian keunggulan spesifik perguruan tinggi', ['STD-08', 'STD-15']],
            ['K4', 'APT-4.4', 'O', false, 'Capaian indikator kinerja unggulan dan reputasi khusus perguruan tinggi di tingkat nasional/internasional', ['STD-15']],
            ['K4', 'APT-4.5', 'O', false, 'Evaluasi berkala relevansi diferensiasi misi terhadap dinamika global dan rencana pengembangan jangka panjang', ['STD-04', 'STD-15']],
        ];

        $rubrikBiner = [
            '4' => 'Melampaui SN Dikti (Optimal — Mendukung Terakreditasi Unggul).',
            '3' => 'Memenuhi & Melampaui Standar Nasional dengan bukti sahih.',
            '2' => 'Memenuhi sebagian / belum konsisten.',
            '1' => 'Tidak memenuhi standar minimal IAPT 4.0.',
        ];

        $bobotPerButir = round(100 / count($indikator), 2);

        foreach ($indikator as $idx => [$kodeKrit, $kodeInd, $klaster, $syarat, $teks, $spmiCodes]) {
            $krit = $kritModels[$kodeKrit];
            $butir = ButirInstrumen::updateOrCreate(
                ['kriteria_instrumen_id' => $krit->id, 'kode' => $kodeInd],
                [
                    'urutan' => $idx + 1,
                    'elemen' => $teks,
                    'deskriptor' => $teks,
                    'klaster' => KlasterStandar::from($klaster),
                    'bobot' => $bobotPerButir,
                    'tipe_butir' => TipeButir::Biner,
                    'is_syarat_perlu' => $syarat,
                    'skor_minimal_syarat_perlu' => $syarat ? 3.00 : null,
                    'rubrik_json' => $rubrikBiner,
                ]
            );

            $stdIds = array_values(array_filter(array_map(fn ($c) => $standarMap[$c] ?? null, $spmiCodes)));
            if ($stdIds !== []) {
                $butir->standarSpmi()->sync($stdIds);
            }
        }

        foreach ($kritModels as $k) {
            $k->update(['bobot_total' => round($k->butir()->sum('bobot'), 2)]);
        }
    }
}
