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
 * Seeder Instrumen IAPS 1.0 Program Sarjana LAM-PTPI / LAM-PTIP (Ilmu Pertanian).
 * Digunakan Prodi: Teknologi Hasil Pertanian (THP) — FST.
 * Total: 6 Kriteria Utama (Budaya Mutu, Relevansi Pendidikan/Penelitian/PkM, Akuntabilitas, Diferensiasi Misi),
 * 42 Indikator, Skala 400.00, 10 Syarat Perlu Unggul.
 */
class LamPtpiInstrumenSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $lamPtpi = LembagaAkreditasi::where('kode', 'LAMPTPI')->firstOrFail();
            $standarMap = StandarSpmi::pluck('id', 'kode')->all();

            $versi = VersiInstrumen::updateOrCreate(
                ['kode' => 'LAMPTPI-IAPS-1.0-S1'],
                [
                    'lembaga_akreditasi_id' => $lamPtpi->id,
                    'nama' => 'IAPS 1.0 LAM-PTPI/PTIP — Program Sarjana Pertanian (6 Kriteria, 42 Indikator)',
                    'jenjang' => 'S1',
                    'versi' => '1.0',
                    'tipe_skoring' => TipeSkoring::Berbobot400,
                    'skala_maks' => 400.00,
                    'aktif' => true,
                    'berlaku_mulai' => '2025-01-01',
                    'keterangan' => 'Struktur IAPS 1.0 LAM-PTIP Pertanian (6 Kriteria: Budaya Mutu, Relevansi Pendidikan, Relevansi Penelitian, Relevansi PkM, Akuntabilitas, Diferensiasi Misi; 42 Indikator skala 0–4 / bobot 400). Dapat disinkronkan via Impor Excel Instrumen.',
                    'aturan_peringkat_json' => [
                        'agregasi' => 'jumlah_berbobot',
                        'skala_maks' => 400,
                        'peringkat' => [
                            ['status' => 'Terakreditasi Unggul', 'syarat' => ['nilai_akhir >= 361', 'semua_syarat_perlu_lulus']],
                            ['status' => 'Terakreditasi (Pelampauan Standar)', 'syarat' => ['nilai_akhir >= 301', 'semua_syarat_perlu_lulus']],
                            ['status' => 'Terakreditasi', 'syarat' => ['nilai_akhir >= 200']],
                            ['status' => 'Tidak Terakreditasi', 'syarat' => ['lainnya']],
                        ],
                    ],
                ]
            );

            $kritDefs = [
                ['K1', 1, 'Kriteria 1: Budaya Mutu (Quality Culture & SPMI)'],
                ['K2', 2, 'Kriteria 2: Relevansi Pendidikan & Luaran Lulusan'],
                ['K3', 3, 'Kriteria 3: Relevansi Penelitian & Hilirisasi Pertanian'],
                ['K4', 4, 'Kriteria 4: Relevansi Pengabdian kepada Masyarakat Agrokompleks'],
                ['K5', 5, 'Kriteria 5: Akuntabilitas (Tata Pamong, SDM, Keuangan & Laboratorium)'],
                ['K6', 6, 'Kriteria 6: Diferensiasi Misi & Keunggulan Komparatif'],
            ];

            $kritModels = [];
            foreach ($kritDefs as [$kode, $urutan, $nama]) {
                $kritModels[$kode] = KriteriaInstrumen::updateOrCreate(
                    ['versi_instrumen_id' => $versi->id, 'kode' => $kode],
                    ['urutan' => $urutan, 'nama' => $nama]
                );
            }

            // Total bobot = 54 + 116 + 56 + 44 + 76 + 54 = 400.00 (42 indikator)
            $indikator = [
                // K1: Budaya Mutu (54)
                ['K1', 'PT-1.1', 'I', 8.00, false, 'Ketersediaan organ penjaminan mutu (UPM/GPM) dan 4 perangkat SPMI mutakhir di UPPS/PS', ['STD-04'], null],
                ['K1', 'PT-1.2', 'P', 12.00, true, 'Pelaksanaan siklus PPEPP SPMI secara konsisten pada bidang akademik dan non-akademik — SYARAT PERLU', ['STD-04'], null],
                ['K1', 'PT-1.3', 'P', 10.00, false, 'Pelaksanaan Audit Mutu Internal (AMI) berkala beserta tindak lanjut Permintaan Tindakan Koreksi (PTK)', ['STD-04'], null],
                ['K1', 'PT-1.4', 'O', 8.00, false, 'Efektivitas Rapat Tinjauan Manajemen (RTM) dalam meningkatkan standar mutu secara berkelanjutan', ['STD-04'], null],
                ['K1', 'PT-1.5', 'O', 8.00, false, 'Pengukuran kepuasan pemangku kepentingan internal & eksternal disertai publikasi dan tindak lanjut', ['STD-04'], null],
                ['K1', 'PT-1.6', 'O', 8.00, false, 'Pelaksanaan benchmarking eksternal dengan prodi pertanian/pangan bereputasi nasional atau internasional', ['STD-04', 'STD-15'], null],

                // K2: Relevansi Pendidikan (116)
                ['K2', 'PT-2.1', 'I', 12.00, true, 'Kurikulum berbasis OBE bidang teknologi hasil pertanian/pangan selaras KKNI & asosiasi keilmuan — SYARAT PERLU', ['STD-05'], null],
                ['K2', 'PT-2.2', 'P', 8.00, false, 'Keterlibatan DUDIKA agroindustri, asosiasi profesi (PATPI/FKPT-TPI), dan alumni dalam evaluasi kurikulum', ['STD-05'], null],
                ['K2', 'PT-2.3', 'P', 10.00, false, 'Pelaksanaan pembelajaran interaktif, praktikum pengolahan/analisis pangan, dan keterlaksanaan RPS', ['STD-02'], null],
                ['K2', 'PT-2.4', 'P', 8.00, false, 'Implementasi MBKM, magang industri pangan/agroindustri, dan pembimbingan tugas akhir berkualitas', ['STD-02', 'STD-16'], null],
                ['K2', 'PT-2.5', 'O', 10.00, true, 'Sistem asesmen objektif dan bukti pengukuran ketercapaian Capaian Pembelajaran Lulusan (CPL) — SYARAT PERLU', ['STD-01', 'STD-03'], null],
                ['K2', 'PT-2.6', 'P', 8.00, false, 'Integrasi hasil penelitian dan PkM pengolahan hasil pertanian ke dalam materi pembelajaran', ['STD-02'], 'jumlah_integrasi_pembelajaran_3th >= 4 ? 4 : (jumlah_integrasi_pembelajaran_3th >= 2 ? 3 : 2)'],
                ['K2', 'PT-2.7', 'O', 8.00, false, 'Capaian IPK rata-rata lulusan dan rata-rata masa studi lulusan dalam 3 tahun terakhir', ['STD-01'], 'ipk_rata_rata_3th >= 3.25 && masa_studi_rata_rata_3th > 0 && masa_studi_rata_rata_3th <= 4.5 ? 4 : (ipk_rata_rata_3th >= 2.75 ? 3 : 2)'],
                ['K2', 'PT-2.8', 'O', 10.00, false, 'Persentase kelulusan tepat waktu dan keberhasilan studi mahasiswa', ['STD-01'], 'persen_lulus_tepat_waktu >= 50 ? 4 : (persen_lulus_tepat_waktu >= 35 ? 3 : 2)'],
                ['K2', 'PT-2.9', 'O', 8.00, false, 'Prestasi akademik/non-akademik mahasiswa (lomba inovasi pangan, PKM, kewirausahaan agro) 3 th', ['STD-01'], 'prestasi_internasional_3th >= 1 ? 4 : (prestasi_nasional_3th >= 2 ? 3 : 2)'],
                ['K2', 'PT-2.10', 'O', 12.00, true, 'Waktu tunggu lulusan mendapatkan pekerjaan pertama / berwirausaha (<= 6 bulan) — SYARAT PERLU', ['STD-01'], 'waktu_tunggu_rata_rata_bulan > 0 && waktu_tunggu_rata_rata_bulan <= 6 ? 4 : (waktu_tunggu_rata_rata_bulan <= 12 ? 3 : 2)'],
                ['K2', 'PT-2.11', 'O', 12.00, true, 'Kesesuaian bidang kerja lulusan di sektor agroindustri, pangan, dan wirausaha pertanian (>= 60%) — SYARAT PERLU', ['STD-01'], 'kesesuaian_bidang_rata_rata_persen >= 60 ? 4 : (kesesuaian_bidang_rata_rata_persen >= 45 ? 3 : 2)'],
                ['K2', 'PT-2.12', 'O', 10.00, false, 'Pelaksanaan Tracer Study dan tingkat kepuasan pengguna lulusan terhadap kompetensi lulusan', ['STD-01', 'STD-04'], null],

                // K3: Relevansi Penelitian (56)
                ['K3', 'PT-3.1', 'I', 8.00, false, 'Peta jalan penelitian pengolahan hasil pertanian/pangan lokal yang selaras visi keilmuan dan isu ketahanan pangan', ['STD-10'], null],
                ['K3', 'PT-3.2', 'O', 10.00, false, 'Produktivitas dan pendanaan penelitian DTPS (internal, hibah nasional, internasional) dalam 3 tahun terakhir', ['STD-10', 'STD-11'], 'jumlah_penelitian_3th >= 6 ? 4 : (jumlah_penelitian_3th >= 3 ? 3 : 2)'],
                ['K3', 'PT-3.3', 'P', 8.00, false, 'Pelibatan mahasiswa dalam penelitian DTPS dan pemanfaatannya sebagai rujukan tugas akhir', ['STD-10'], 'persen_penelitian_libatkan_mhs >= 50 ? 4 : (persen_penelitian_libatkan_mhs >= 25 ? 3 : 2)'],
                ['K3', 'PT-3.4', 'O', 12.00, true, 'Publikasi ilmiah DTPS dan mahasiswa pada jurnal terakreditasi Sinta / internasional bereputasi — SYARAT PERLU', ['STD-09'], 'persen_dtps_publikasi_min_sinta4_3th >= 30 ? 4 : (persen_dtps_publikasi_min_sinta4_3th >= 20 ? 3 : 2)'],
                ['K3', 'PT-3.5', 'O', 8.00, false, 'Sitasi artikel ilmiah dan rekognisi kepakaran riset DTPS di tingkat nasional/internasional', ['STD-09'], 'total_sitasi_3th >= 20 ? 4 : (total_sitasi_3th >= 10 ? 3 : 2)'],
                ['K3', 'PT-3.6', 'O', 10.00, false, 'Hilirisasi inovasi produk pangan/pertanian, perolehan HKI (Paten, Hak Cipta), TTG, dan buku ajar (3 th)', ['STD-09', 'STD-16'], 'total_hki_buku_produk_3th >= 3 ? 4 : (total_hki_buku_produk_3th >= 1 ? 3 : 2)'],

                // K4: Relevansi PkM (44)
                ['K4', 'PT-4.1', 'I', 8.00, false, 'Peta jalan PkM berbasis pemberdayaan petani, UMKM pengolahan pangan, dan ketahanan pangan daerah', ['STD-13'], null],
                ['K4', 'PT-4.2', 'O', 10.00, false, 'Produktivitas dan pendanaan kegiatan PkM DTPS dalam 3 tahun terakhir', ['STD-13', 'STD-14'], 'jumlah_pkm_3th >= 4 ? 4 : (jumlah_pkm_3th >= 2 ? 3 : 2)'],
                ['K4', 'PT-4.3', 'P', 8.00, false, 'Pelibatan mahasiswa secara aktif dalam pelaksanaan kegiatan PkM agrokompleks', ['STD-13'], 'persen_pkm_libatkan_mhs >= 50 ? 4 : (persen_pkm_libatkan_mhs >= 25 ? 3 : 2)'],
                ['K4', 'PT-4.4', 'O', 10.00, true, 'Dampak nyata PkM dalam menyelesaikan persoalan pascapanen/olahan pangan dan peningkatan ekonomi mitra — SYARAT PERLU', ['STD-12'], null],
                ['K4', 'PT-4.5', 'O', 8.00, false, 'Luaran publikasi/TTG/sertifikasi halal-PIRT mitra serta keberlanjutan kemitraan PkM', ['STD-12', 'STD-13'], null],

                // K5: Akuntabilitas (76)
                ['K5', 'PT-5.1', 'I', 8.00, false, 'Sistem tata pamong, kepemimpinan, transparansi pengelolaan, serta integritas pelaporan data PDDikti', ['STD-04'], null],
                ['K5', 'PT-5.2', 'I', 12.00, true, 'Kecukupan jumlah DTPS dan kualifikasi akademik Doktor (S3) sesuai bidang ilmu pertanian/pangan — SYARAT PERLU', ['STD-06'], 'jumlah_dtps >= 6 && jumlah_dtps_doktor >= 2 ? 4 : (jumlah_dtps >= 5 && jumlah_dtps_doktor >= 1 ? 3 : 2)'],
                ['K5', 'PT-5.3', 'I', 10.00, true, 'Proporsi jabatan akademik DTPS minimal Lektor, Lektor Kepala, dan Guru Besar — SYARAT PERLU', ['STD-06'], 'persen_dtps_min_lektor >= 60 ? 4 : (persen_dtps_min_lektor >= 40 ? 3 : 2)'],
                ['K5', 'PT-5.4', 'P', 8.00, false, 'Rasio mahasiswa terhadap DTPS, beban kerja EWMP ideal, dan penerimaan mahasiswa baru yang transparan', ['STD-06'], 'rasio_mhs_per_dtps > 0 && rasio_mhs_per_dtps <= 35 && ewmp_rata_rata >= 12 && ewmp_rata_rata <= 16 ? 4 : 3'],
                ['K5', 'PT-5.5', 'I', 8.00, false, 'Kecukupan, kualifikasi, dan sertifikat kompetensi laboran/teknisi lab pengolahan pangan serta tendik', ['STD-06'], null],
                ['K5', 'PT-5.6', 'I', 10.00, false, 'Kecukupan dan realisasi anggaran operasional pendidikan, praktikum, penelitian, dan PkM per DTPS/tahun', ['STD-08', 'STD-11', 'STD-14'], 'rata_dana_penelitian_per_dtps_per_tahun >= 10000000 && rata_dana_pkm_per_dtps_per_tahun >= 5000000 ? 4 : (rata_dana_penelitian_per_dtps_per_tahun >= 5000000 ? 3 : 2)'],
                ['K5', 'PT-5.7', 'I', 12.00, true, 'Ketersediaan, aksesibilitas, mutu peralatan laboratorium pengolahan/kimia/mikrobiologi pangan & K3L — SYARAT PERLU', ['STD-07'], null],
                ['K5', 'PT-5.8', 'O', 8.00, false, 'Kerja sama Tridharma dengan industri pangan, dinas pertanian, balai riset, dan PT nasional/internasional', ['STD-02', 'STD-10', 'STD-13'], 'kerja_sama_internasional >= 2 ? 4 : (kerja_sama_nasional >= 6 ? 3 : 2)'],

                // K6: Diferensiasi Misi (54)
                ['K6', 'PT-6.1', 'I', 12.00, true, 'Visi Keilmuan PS khas pengembangan teknologi hasil pertanian/pangan lokal berkelanjutan & halal — SYARAT PERLU', ['STD-04', 'STD-15'], null],
                ['K6', 'PT-6.2', 'P', 10.00, false, 'Konsistensi penyelarasan kurikulum, topik riset, dan PkM dengan diferensiasi misi agrokompleks prodi', ['STD-15'], null],
                ['K6', 'PT-6.3', 'O', 10.00, false, 'Penetapan dan ketercapaian Indikator Kinerja Tambahan (IKT) penciri program studi', ['STD-15'], null],
                ['K6', 'PT-6.4', 'O', 10.00, false, 'Produk unggulan/keunggulan komparatif prodi (mis. diversifikasi pangan lokal Madura & ketahanan pangan)', ['STD-15', 'STD-16'], null],
                ['K6', 'PT-6.5', 'O', 12.00, false, 'Analisis capaian menyeluruh dan rencana strategis pengembangan berkelanjutan program studi', ['STD-04', 'STD-15'], null],
            ];

            $rubrik = [
                '4' => 'Sangat baik: melampaui SN Dikti secara optimal dengan bukti sahih dan dampak terukur.',
                '3' => 'Baik: memenuhi SN Dikti secara substansial dengan bukti lengkap.',
                '2' => 'Cukup: memenuhi standar minimal namun belum konsisten/optimal.',
                '1' => 'Kurang: implementasi di bawah standar minimal IAPS 1.0 LAM-PTIP.',
            ];

            foreach ($indikator as $idx => [$kodeKrit, $kodeInd, $klaster, $bobot, $syarat, $teks, $spmiCodes, $rumus]) {
                $krit = $kritModels[$kodeKrit];
                $butir = ButirInstrumen::updateOrCreate(
                    ['kriteria_instrumen_id' => $krit->id, 'kode' => $kodeInd],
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
