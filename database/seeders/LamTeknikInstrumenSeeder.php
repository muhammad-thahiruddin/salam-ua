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
 * Seeder Instrumen IAPS Program Sarjana LAM Teknik (7 Kriteria Utama 2024/2025).
 * Digunakan Prodi: Teknik Sipil (TS) — FTTD.
 * Total: 7 Kriteria, 45 Butir, Bobot 400.00, 11 Syarat Perlu Unggul (termasuk Basic Science >=25 SKS, Capstone Design & K3L Lab).
 */
class LamTeknikInstrumenSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $lamTeknik = LembagaAkreditasi::where('kode', 'LAMTEKNIK')->firstOrFail();
            $standarMap = StandarSpmi::pluck('id', 'kode')->all();

            $versi = VersiInstrumen::updateOrCreate(
                ['kode' => 'LAMTEKNIK-IAPS-S1'],
                [
                    'lembaga_akreditasi_id' => $lamTeknik->id,
                    'nama' => 'IAPS LAM Teknik — Program Sarjana Keteknikan (7 Kriteria, 45 Butir)',
                    'jenjang' => 'S1',
                    'versi' => '2025',
                    'tipe_skoring' => TipeSkoring::Berbobot400,
                    'skala_maks' => 400.00,
                    'aktif' => true,
                    'berlaku_mulai' => '2025-01-01',
                    'keterangan' => 'Struktur 7 Kriteria LAM Teknik 2024/2025 (Diferensiasi Misi, Akuntabilitas, Relevansi Tridharma/OBE/Capstone/Basic Science, SDM, Sarpras & K3L, Mahasiswa & Luaran, SPMI). Skala 400 dengan 11 Syarat Perlu Unggul; dapat disinkronkan via Impor Excel Instrumen.',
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

            $kritDefs = [
                ['K1', 1, 'Kriteria 1: Diferensiasi Misi (VMTS & Visi Keilmuan Keteknikan)'],
                ['K2', 2, 'Kriteria 2: Akuntabilitas (Tata Pamong, Tata Kelola & Kerja Sama)'],
                ['K3', 3, 'Kriteria 3: Relevansi Pendidikan, Penelitian, dan PkM (OBE & Rekayasa)'],
                ['K4', 4, 'Kriteria 4: Sumber Daya Manusia (DTPS & Tenaga Laboratorium)'],
                ['K5', 5, 'Kriteria 5: Sarana, Prasarana, dan K3L Laboratorium Teknik'],
                ['K6', 6, 'Kriteria 6: Mahasiswa dan Luaran Mahasiswa'],
                ['K7', 7, 'Kriteria 7: Sistem Penjaminan Mutu (SPMI & CQI)'],
            ];

            $kritModels = [];
            foreach ($kritDefs as [$kode, $urutan, $nama]) {
                $kritModels[$kode] = KriteriaInstrumen::updateOrCreate(
                    ['versi_instrumen_id' => $versi->id, 'kode' => $kode],
                    ['urutan' => $urutan, 'nama' => $nama]
                );
            }

            // Total bobot = 24 + 40 + 108 + 56 + 48 + 76 + 48 = 400.00 (45 butir)
            $butirList = [
                // K1: Diferensiasi Misi (24)
                ['K1', 'TK-1.1', 'I', 6.00, false, 'Kejelasan Visi Keilmuan PS Teknik yang khas, selaras dengan VMTS UPPS/Universitas dan kebutuhan industri konstruksi/keteknikan', ['STD-04', 'STD-15'], null],
                ['K1', 'TK-1.2', 'P', 6.00, false, 'Keterlibatan asosiasi profesi (PII/HAKI), industri konstruksi, alumni, dan pemangku kepentingan dalam perumusan VMTS', ['STD-04'], null],
                ['K1', 'TK-1.3', 'P', 6.00, false, 'Konsistensi penurunan visi keilmuan ke dalam Tujuan Pendidikan Program Studi (PEO) dan peta jalan Tridharma', ['STD-04', 'STD-15'], null],
                ['K1', 'TK-1.4', 'O', 6.00, false, 'Evaluasi ketercapaian diferensiasi misi serta dampaknya pada daya saing program studi', ['STD-04', 'STD-15'], null],

                // K2: Akuntabilitas (40)
                ['K2', 'TK-2.1', 'I', 8.00, false, 'Kelengkapan struktur tata pamong UPPS/PS sesuai statuta PT dan penerapan 5 prinsip Good University Governance', ['STD-04'], null],
                ['K2', 'TK-2.2', 'P', 8.00, false, 'Efektivitas kepemimpinan operasional, organisasional, dan publik dalam pengelolaan program studi keteknikan', ['STD-04'], null],
                ['K2', 'TK-2.3', 'P', 8.00, false, 'Tata kelola sumber daya yang transparan, akuntabel, berbasis sistem informasi, dan terintegrasi PDDikti', ['STD-04'], null],
                ['K2', 'TK-2.4', 'O', 8.00, false, 'Kerja sama pendidikan, riset, dan praktik rekayasa bersama industri/DUDIKA tingkat nasional dan internasional', ['STD-02', 'STD-10', 'STD-13'], 'kerja_sama_internasional >= 2 ? 4 : (kerja_sama_nasional >= 6 ? 3 : 2)'],
                ['K2', 'TK-2.5', 'O', 8.00, false, 'Analisis kebermanfaatan, keberlanjutan, dan dampak kerja sama terhadap pencapaian CPL mahasiswa', ['STD-02'], null],

                // K3: Relevansi Pendidikan, Penelitian & PkM (108)
                ['K3', 'TK-3.1', 'I', 10.00, true, 'Kurikulum berbasis Outcome-Based Education (OBE) selaras PEO, CPL KKNI/IABEE & kebutuhan dunia rekayasa — SYARAT PERLU', ['STD-05'], null],
                ['K3', 'TK-3.2', 'I', 12.00, true, 'Kecukupan muatan Matematika dan Sains Dasar (Basic Sciences) minimal 25 SKS sesuai standar keteknikan — SYARAT PERLU', ['STD-05', 'STD-16'], null],
                ['K3', 'TK-3.3', 'P', 12.00, true, 'Pelaksanaan mata kuliah Perancangan Teknik Terintegrasi (Capstone Design) berbasis standar/kode rekayasa & kendala realistis — SYARAT PERLU', ['STD-02', 'STD-05', 'STD-16'], null],
                ['K3', 'TK-3.4', 'P', 8.00, false, 'Pelaksanaan proses pembelajaran, praktikum laboratorium/lapangan, studio perancangan & kerja praktik/MBKM sesuai RPS', ['STD-02'], null],
                ['K3', 'TK-3.5', 'O', 8.00, false, 'Metode asesmen langsung dan tidak langsung untuk mengukur ketercapaian CPL setiap mahasiswa secara objektif', ['STD-01', 'STD-03'], null],
                ['K3', 'TK-3.6', 'P', 8.00, false, 'Integrasi hasil penelitian dan PkM DTPS dalam perkuliahan dan studi kasus rekayasa', ['STD-02'], 'jumlah_integrasi_pembelajaran_3th >= 4 ? 4 : (jumlah_integrasi_pembelajaran_3th >= 2 ? 3 : 2)'],
                ['K3', 'TK-3.7', 'I', 8.00, false, 'Peta jalan penelitian keteknikan yang memayungi topik penelitian dosen dan tugas akhir mahasiswa', ['STD-10'], null],
                ['K3', 'TK-3.8', 'O', 10.00, false, 'Produktivitas penelitian DTPS dari sumber dana PT, dalam negeri, dan luar negeri dalam 3 tahun terakhir', ['STD-10', 'STD-11'], 'jumlah_penelitian_3th >= 6 ? 4 : (jumlah_penelitian_3th >= 3 ? 3 : 2)'],
                ['K3', 'TK-3.9', 'P', 8.00, false, 'Pelibatan mahasiswa dalam kegiatan penelitian DTPS untuk memperkuat kompetensi rekayasa', ['STD-10'], 'persen_penelitian_libatkan_mhs >= 50 ? 4 : (persen_penelitian_libatkan_mhs >= 25 ? 3 : 2)'],
                ['K3', 'TK-3.10', 'O', 8.00, true, 'Publikasi ilmiah DTPS pada jurnal internasional bereputasi / nasional terakreditasi Sinta (3 th) — SYARAT PERLU', ['STD-09'], 'persen_dtps_publikasi_min_sinta4_3th >= 30 ? 4 : (persen_dtps_publikasi_min_sinta4_3th >= 20 ? 3 : 2)'],
                ['K3', 'TK-3.11', 'O', 8.00, false, 'Pelaksanaan PkM berbasis penerapan ilmu keteknikan yang melibatkan mahasiswa dan berdampak bagi masyarakat', ['STD-12', 'STD-13'], 'jumlah_pkm_3th >= 4 ? 4 : (jumlah_pkm_3th >= 2 ? 3 : 2)'],
                ['K3', 'TK-3.12', 'O', 8.00, false, 'Luaran riset & PkM rekayasa: Paten, Hak Cipta, Teknologi Tepat Guna (TTG), purwarupa, atau pedoman teknis', ['STD-09', 'STD-12'], 'total_hki_buku_produk_3th >= 3 ? 4 : (total_hki_buku_produk_3th >= 1 ? 3 : 2)'],

                // K4: SDM (56)
                ['K4', 'TK-4.1', 'I', 10.00, false, 'Kecukupan jumlah DTPS berlatar belakang keilmuan keteknikan sesuai konsentrasi prodi', ['STD-06'], 'jumlah_dtps >= 12 ? 4 : (jumlah_dtps >= 6 ? 3 : 2)'],
                ['K4', 'TK-4.2', 'I', 12.00, true, 'Kualifikasi akademik Doktor (S3) DTPS bidang keteknikan — SYARAT PERLU', ['STD-06'], 'persen_dtps_doktor >= 40 ? 4 : (jumlah_dtps_doktor >= 2 ? 3 : 2)'],
                ['K4', 'TK-4.3', 'I', 10.00, true, 'Proporsi jabatan akademik DTPS minimal Lektor, Lektor Kepala, dan Guru Besar — SYARAT PERLU', ['STD-06'], 'persen_dtps_min_lektor >= 60 ? 4 : (persen_dtps_min_lektor >= 40 ? 3 : 2)'],
                ['K4', 'TK-4.4', 'P', 8.00, false, 'Rasio mahasiswa terhadap DTPS dan distribusi beban kerja (EWMP ideal 12–16 SKS)', ['STD-06'], 'ewmp_rata_rata >= 12 && ewmp_rata_rata <= 16 && rasio_mhs_per_dtps <= 35 ? 4 : (rasio_mhs_per_dtps > 0 && rasio_mhs_per_dtps <= 45 ? 3 : 2)'],
                ['K4', 'TK-4.5', 'O', 8.00, false, 'Sertifikasi profesi Insinyur (IPM/IPU/ASEAN Eng.), dosen praktisi industri, dan rekognisi kepakaran DTPS', ['STD-06', 'STD-09'], null],
                ['K4', 'TK-4.6', 'I', 8.00, false, 'Kecukupan, kualifikasi, dan sertifikat kompetensi laboran/teknisi laboratorium serta tenaga kependidikan', ['STD-06'], null],

                // K5: Sarana, Prasarana & K3L (48)
                ['K5', 'TK-5.1', 'I', 10.00, false, 'Kecukupan dan realisasi dana operasional pendidikan, laboratorium, penelitian, dan PkM per DTPS/mahasiswa', ['STD-08', 'STD-11', 'STD-14'], 'rata_dana_penelitian_per_dtps_per_tahun >= 10000000 && rata_dana_pkm_per_dtps_per_tahun >= 5000000 ? 4 : (rata_dana_penelitian_per_dtps_per_tahun >= 5000000 ? 3 : 2)'],
                ['K5', 'TK-5.2', 'I', 12.00, true, 'Ketersediaan, kecukupan, kemutakhiran, dan kalibrasi peralatan laboratorium teknik (struktur/tanah/bahan/hidrolika) — SYARAT PERLU', ['STD-07'], null],
                ['K5', 'TK-5.3', 'P', 10.00, true, 'Penerapan sistem Keselamatan, Kesehatan Kerja, dan Lingkungan (K3L / Safety) di laboratorium dan bengkel kerja — SYARAT PERLU', ['STD-07'], null],
                ['K5', 'TK-5.4', 'I', 8.00, false, 'Ketersediaan ruang studio, perpustakaan, standar SNI/ASTM/ACI, serta perangkat lunak rekayasa berlisensi', ['STD-07'], null],
                ['K5', 'TK-5.5', 'P', 8.00, false, 'Aksesibilitas, jadwal pemeliharaan preventif, dan inklusivitas sarana prasarana pembelajaran', ['STD-07'], null],

                // K6: Mahasiswa dan Luaran Mahasiswa (76)
                ['K6', 'TK-6.1', 'P', 8.00, false, 'Sistem penerimaan mahasiswa baru yang selektif, adil, transparan, dan rasio keketatan peminat', ['STD-04'], 'rasio_pendaftar_terhadap_maba >= 4 ? 4 : (rasio_pendaftar_terhadap_maba >= 2 ? 3 : 2)'],
                ['K6', 'TK-6.2', 'P', 8.00, false, 'Layanan kemahasiswaan, bimbingan akademik, pelatihan perangkat lunak rekayasa, dan perlindungan PPKS', ['STD-04'], null],
                ['K6', 'TK-6.3', 'O', 8.00, false, 'Prestasi akademik/non-akademik mahasiswa pada kompetisi keteknikan (jembatan, beton, KJI, karya ilmiah)', ['STD-01'], 'prestasi_internasional_3th >= 1 ? 4 : (prestasi_nasional_3th >= 2 ? 3 : 2)'],
                ['K6', 'TK-6.4', 'O', 8.00, false, 'Capaian IPK rata-rata lulusan dan rata-rata masa studi dalam 3 tahun terakhir', ['STD-01'], 'ipk_rata_rata_3th >= 3.25 && masa_studi_rata_rata_3th > 0 && masa_studi_rata_rata_3th <= 4.5 ? 4 : (ipk_rata_rata_3th >= 2.75 ? 3 : 2)'],
                ['K6', 'TK-6.5', 'O', 10.00, false, 'Persentase kelulusan tepat waktu sesuai masa tempuh kurikulum dan tingkat keberhasilan studi', ['STD-01'], 'persen_lulus_tepat_waktu >= 50 ? 4 : (persen_lulus_tepat_waktu >= 35 ? 3 : 2)'],
                ['K6', 'TK-6.6', 'O', 12.00, true, 'Waktu tunggu lulusan mendapatkan pekerjaan pertama (<= 6 bulan) berdasarkan Tracer Study — SYARAT PERLU', ['STD-01'], 'waktu_tunggu_rata_rata_bulan > 0 && waktu_tunggu_rata_rata_bulan <= 6 ? 4 : (waktu_tunggu_rata_rata_bulan <= 12 ? 3 : 2)'],
                ['K6', 'TK-6.7', 'O', 12.00, true, 'Kesesuaian bidang kerja lulusan dengan bidang keteknikan/rekayasa (>= 60%) — SYARAT PERLU', ['STD-01'], 'kesesuaian_bidang_rata_rata_persen >= 60 ? 4 : (kesesuaian_bidang_rata_rata_persen >= 45 ? 3 : 2)'],
                ['K6', 'TK-6.8', 'O', 10.00, false, 'Tingkat kepuasan pengguna lulusan (etika profesi, kompetensi teknis, kerja tim, komunikasi & pengembangan diri)', ['STD-01', 'STD-04'], null],

                // K7: Sistem Penjaminan Mutu (48)
                ['K7', 'TK-7.1', 'I', 8.00, false, 'Ketersediaan organ penjaminan mutu (UPM/GPM) serta 4 perangkat SPMI yang melampaui SN Dikti', ['STD-04'], null],
                ['K7', 'TK-7.2', 'P', 12.00, true, 'Pelaksanaan siklus PPEPP SPMI dan Audit Mutu Internal (AMI) secara konsisten dengan bukti sahih — SYARAT PERLU', ['STD-04'], null],
                ['K7', 'TK-7.3', 'O', 10.00, false, 'Implementasi Continuous Quality Improvement (CQI) tertutup dari hasil evaluasi CPL untuk perbaikan kurikulum & pembelajaran', ['STD-01', 'STD-04', 'STD-05'], null],
                ['K7', 'TK-7.4', 'O', 10.00, false, 'Efektivitas Rapat Tinjauan Manajemen (RTM) dan penyelesaian Tindakan Koreksi (PTK) temuan AMI', ['STD-04'], null],
                ['K7', 'TK-7.5', 'O', 8.00, false, 'Survei kepuasan pemangku kepentingan, analisis hasil, publikasi transparan, dan tindak lanjut perbaikan', ['STD-04'], null],
            ];

            $rubrik = [
                '4' => 'Melampaui SN Dikti secara optimal dengan bukti sahih dan siklus CQI terdokumentasi.',
                '3' => 'Memenuhi & melampaui parameter dasar Unggul dengan bukti lengkap.',
                '2' => 'Memenuhi SN Dikti minimal, perlu peningkatan konsistensi/bukti.',
                '1' => 'Belum memenuhi standar minimal LAM Teknik.',
            ];

            foreach ($butirList as $idx => [$kodeKrit, $kodeButir, $klaster, $bobot, $syarat, $teks, $spmiCodes, $rumus]) {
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
                $k->update(['bobot_total' => round($k->butir()->sum('bobot'), 2)]);
            }
        });
    }
}
