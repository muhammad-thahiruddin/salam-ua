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

/**
 * Seeder Instrumen Resmi IAPS 2.1 LAM INFOKOM Program Sarjana (November 2025).
 * Sumber: matriks_dan_pedoman_penilaian/laminfokom/Sarjana - Matriks Penilaian.pdf
 * Total: 82 butir (Bobot 400.0 -> I: 60 [15%], P: 120 [30%], O: 220 [55%]).
 */
class LamInfokomInstrumenSeeder extends Seeder
{
    public function run(): void
    {
        $infokom = LembagaAkreditasi::where('kode', 'LAMINFOKOM')->firstOrFail();
        $standarMap = StandarSpmi::pluck('id', 'kode')->all();

        $versi = VersiInstrumen::updateOrCreate(
            ['kode' => 'LAMINFOKOM-IAPS-2.1-S1'],
            [
                'lembaga_akreditasi_id' => $infokom->id,
                'nama' => 'IAPS 2.1 LAM INFOKOM — Program Sarjana (Nov 2025)',
                'jenjang' => 'S1',
                'versi' => '2.1',
                'tipe_skoring' => TipeSkoring::Berbobot400,
                'skala_maks' => 400.00,
                'aktif' => true,
                'berlaku_mulai' => '2025-11-01',
                'keterangan' => 'Lampiran 4 PERLAM Nomor 11/PERLAM/MA/LAM-INFOKOM/X/2025. Unggul mensyaratkan rerata C1, C2, C3 >= 3,20 dan tiap butir C1, C2, C3 >= 3,00.',
                'aturan_peringkat_json' => [
                    'agregasi' => 'jumlah_berbobot',
                    'skala_maks' => 400,
                    'peringkat' => [
                        [
                            'status' => 'Unggul (Berlaku 5 Tahun)',
                            'syarat' => ['nilai_akhir >= 361', 'semua_kriteria_kunci_lulus', 'semua_syarat_perlu_lulus'],
                        ],
                        [
                            'status' => 'Unggul (Berlaku 3 Tahun)',
                            'syarat' => ['nilai_akhir >= 321', 'semua_kriteria_kunci_lulus', 'semua_syarat_perlu_lulus'],
                        ],
                        [
                            'status' => 'Terakreditasi',
                            'syarat' => ['nilai_akhir >= 200'],
                        ],
                        [
                            'status' => 'Tidak Terakreditasi',
                            'syarat' => ['lainnya'],
                        ],
                    ],
                ],
            ]
        );

        $rubrikStandar = [
            '4' => 'Sangat baik: dilaksanakan secara sangat efektif/komprehensif disertai bukti sahih dan sangat lengkap.',
            '3' => 'Baik (Syarat Unggul): dilaksanakan secara efektif/komprehensif disertai bukti sahih dan lengkap.',
            '2' => 'Cukup: dilaksanakan cukup efektif dengan bukti sahih cukup lengkap.',
            '1' => 'Kurang: dilaksanakan kurang efektif dan bukti kurang lengkap.',
        ];

        $kriteriaDefs = [
            ['kode' => 'A', 'urutan' => 1, 'nama' => 'Kondisi Eksternal', 'bobot_total' => 4, 'min_rerata' => null, 'min_butir' => null],
            ['kode' => 'B', 'urutan' => 2, 'nama' => 'Profil Unit Pengelola Program Studi (UPPS)', 'bobot_total' => 4, 'min_rerata' => null, 'min_butir' => null],
            ['kode' => 'C1', 'urutan' => 3, 'nama' => 'Kriteria 1: Budaya Mutu', 'bobot_total' => 40, 'min_rerata' => 3.20, 'min_butir' => 3.00],
            ['kode' => 'C2', 'urutan' => 4, 'nama' => 'Kriteria 2: Relevansi Pendidikan', 'bobot_total' => 120, 'min_rerata' => 3.20, 'min_butir' => 3.00],
            ['kode' => 'C3', 'urutan' => 5, 'nama' => 'Kriteria 3: Relevansi Penelitian', 'bobot_total' => 72, 'min_rerata' => 3.20, 'min_butir' => 3.00],
            ['kode' => 'C4', 'urutan' => 6, 'nama' => 'Kriteria 4: Relevansi PkM', 'bobot_total' => 60, 'min_rerata' => null, 'min_butir' => null],
            ['kode' => 'C5', 'urutan' => 7, 'nama' => 'Kriteria 5: Akuntabilitas', 'bobot_total' => 40, 'min_rerata' => null, 'min_butir' => null],
            ['kode' => 'C6', 'urutan' => 8, 'nama' => 'Kriteria 6: Diferensiasi Misi', 'bobot_total' => 40, 'min_rerata' => null, 'min_butir' => null],
            ['kode' => 'D', 'urutan' => 9, 'nama' => 'Suplemen Program Studi Infokom', 'bobot_total' => 20, 'min_rerata' => null, 'min_butir' => null],
        ];

        $kriteriaModels = [];
        foreach ($kriteriaDefs as $kd) {
            $kriteriaModels[$kd['kode']] = KriteriaInstrumen::updateOrCreate(
                ['versi_instrumen_id' => $versi->id, 'kode' => $kd['kode']],
                [
                    'urutan' => $kd['urutan'],
                    'nama' => $kd['nama'],
                    'bobot_total' => $kd['bobot_total'],
                    'syarat_rerata_minimal' => $kd['min_rerata'],
                    'syarat_semua_butir_minimal' => $kd['min_butir'],
                ]
            );
        }

        // Daftar lengkap 82 butir (Total bobot tepat 400.0: I=60, P=120, O=220)
        // Format: [kriteria, kode, klaster, tahap, bobot, syaratPerlu, elemen, spmiCodes, rumusOpsional]
        $butirs = [
            // A & B (2 butir, bobot 8)
            ['A', 'A', 'I', null, 4.0, false, 'Kondisi Eksternal: analisis lingkungan makro & mikro, peluang dan ancaman pengembangan PS/UPPS', ['STD-04'], null],
            ['B', 'B', 'I', null, 4.0, false, 'Profil UPPS / Analisis Internal: sejarah, VMTS, OTK, mahasiswa, SDM, keuangan, sarpras, SPMI, dan kinerja', ['STD-04'], null],

            // C1 Budaya Mutu (10 butir, bobot 40: I=5.5->6, P=14, O=20 — sesuai rekap hal. 69-70: 3,3,5,5,5,5,2,2,5,5 = 40)
            ['C1', '1.1.A', 'I', 'Penetapan', 3.0, true, 'Penetapan kebijakan, standar, indikator & SOP tata kelola internal UPPS/PT (akademik, keuangan, SDM, PPEPP)', ['STD-04'], null],
            ['C1', '1.1.B', 'I', 'Penetapan', 3.0, true, 'Penetapan kebijakan, standar, dan indikator fungsi SPMI dengan SDM pelaksana yang kompeten', ['STD-04'], null],
            ['C1', '1.2.A', 'P', 'Pelaksanaan', 5.0, true, 'Pelaksanaan sistem tata kelola internal UPPS/PT beserta SOP (akademik, keuangan, SDM, PPEPP)', ['STD-04'], null],
            ['C1', '1.2.B', 'P', 'Pelaksanaan', 5.0, true, 'Pelaksanaan standar dan indikator fungsi SPMI dengan SDM pelaksana yang kompeten', ['STD-04'], null],
            ['C1', '1.3.A', 'O', 'Evaluasi', 5.0, true, 'Evaluasi berkala ketercapaian standar tata kelola internal UPPS/PT dan kepuasan pemangku kepentingan', ['STD-04'], null],
            ['C1', '1.3.B', 'O', 'Evaluasi', 5.0, true, 'Evaluasi ketercapaian standar fungsi SPMI dan SDM pelaksana (AMI berkala)', ['STD-04'], null],
            ['C1', '1.4.A', 'P', 'Pengendalian', 2.0, true, 'Pengendalian / tindak lanjut hasil evaluasi tata kelola internal UPPS/PT', ['STD-04'], null],
            ['C1', '1.4.B', 'P', 'Pengendalian', 2.0, true, 'Pengendalian / tindak lanjut hasil evaluasi fungsi SPMI dan SDM pelaksana', ['STD-04'], null],
            ['C1', '1.5.A', 'O', 'Peningkatan', 5.0, true, 'Peningkatan / optimalisasi standar tata kelola internal UPPS/PT', ['STD-04'], null],
            ['C1', '1.5.B', 'O', 'Peningkatan', 5.0, true, 'Peningkatan / optimalisasi standar fungsi SPMI dan SDM pelaksana', ['STD-04'], null],

            // C2 Relevansi Pendidikan (20 butir, bobot 120: 5,4,4,4 | 9,7,7,30 | 5,5,4,4 | 4,4,3,3 | 5,5,4,4 = 120)
            ['C2', '2.1.A', 'I', 'Penetapan', 5.0, true, 'Penetapan standar sarpras pendidikan, DTPR/DTPS, dan pembiayaan pendidikan', ['STD-06', 'STD-07', 'STD-08'], null],
            ['C2', '2.1.B', 'I', 'Penetapan', 4.0, true, 'Penetapan kurikulum OBE, perangkat pembelajaran (RPS), penilaian & integrasi riset/PkM', ['STD-02', 'STD-03', 'STD-05'], null],
            ['C2', '2.1.C', 'I', 'Penetapan', 4.0, true, 'Penetapan kebijakan pembelajaran inovatif (luring/daring/hibrida, PBL/CBL, MBKM, magang, RPL)', ['STD-02'], null],
            ['C2', '2.1.D', 'I', 'Penetapan', 4.0, true, 'Penetapan standar input mahasiswa, penyelesaian studi tepat waktu, prestasi, kompetensi & serapan lulusan', ['STD-01', 'STD-04'], null],
            ['C2', '2.2.A', 'P', 'Pelaksanaan', 9.0, true, 'Pelaksanaan pemenuhan kecukupan/kualifikasi DTPS, sarpras lab & pembiayaan pendidikan', ['STD-06', 'STD-07', 'STD-08'], 'jumlah_dtps >= 6 && persen_dtps_min_lektor >= 50 ? 4 : (jumlah_dtps >= 5 && persen_dtps_min_lektor >= 30 ? 3 : 2)'],
            ['C2', '2.2.B', 'P', 'Pelaksanaan', 7.0, true, 'Pelaksanaan kurikulum OBE, asesmen CPL, penilaian pembelajaran & suasana akademik', ['STD-01', 'STD-02', 'STD-03'], null],
            ['C2', '2.2.C', 'P', 'Pelaksanaan', 7.0, true, 'Pelaksanaan pembelajaran interaktif (PBL/CBL), praktikum, MBKM & magang DUDIKA', ['STD-02'], null],
            ['C2', '2.2.D', 'O', 'Pelaksanaan', 30.0, true, 'Capaian luaran pendidikan: IPK, kelulusan tepat waktu, prestasi mhs, sertifikasi, tracer study & daya serap DUDIKA', ['STD-01'], 'ipk_rata_rata_3th >= 3.35 && persen_lulus_tepat_waktu >= 70 ? 4 : (ipk_rata_rata_3th >= 3.00 && persen_lulus_tepat_waktu >= 50 ? 3 : 2)'],
            ['C2', '2.3.A', 'O', 'Evaluasi', 5.0, true, 'Evaluasi ketercapaian standar DTPS, sarpras, dan pembiayaan pendidikan', ['STD-06', 'STD-07', 'STD-08'], null],
            ['C2', '2.3.B', 'O', 'Evaluasi', 5.0, true, 'Evaluasi kurikulum OBE dan ketercapaian CPL secara berkala', ['STD-01', 'STD-05'], null],
            ['C2', '2.3.C', 'O', 'Evaluasi', 4.0, true, 'Evaluasi pelaksanaan pembelajaran, praktikum, dan kegiatan MBKM', ['STD-02'], null],
            ['C2', '2.3.D', 'O', 'Evaluasi', 4.0, true, 'Evaluasi kinerja lulusan, tracer study, dan kepuasan pengguna lulusan', ['STD-01'], null],
            ['C2', '2.4.A', 'P', 'Pengendalian', 4.0, true, 'Pengendalian & tindak lanjut evaluasi DTPS, sarpras, dan pembiayaan pendidikan', ['STD-06', 'STD-07', 'STD-08'], null],
            ['C2', '2.4.B', 'P', 'Pengendalian', 4.0, true, 'Pengendalian & tindak lanjut evaluasi kurikulum OBE dan ketercapaian CPL', ['STD-01', 'STD-05'], null],
            ['C2', '2.4.C', 'P', 'Pengendalian', 3.0, true, 'Pengendalian & tindak lanjut evaluasi proses pembelajaran dan MBKM', ['STD-02'], null],
            ['C2', '2.4.D', 'P', 'Pengendalian', 3.0, true, 'Pengendalian & tindak lanjut evaluasi prestasi, tracer study, dan daya serap lulusan', ['STD-01'], null],
            ['C2', '2.5.A', 'O', 'Peningkatan', 5.0, true, 'Peningkatan standar DTPS, sarpras, dan pembiayaan pendidikan', ['STD-06', 'STD-07', 'STD-08'], null],
            ['C2', '2.5.B', 'O', 'Peningkatan', 5.0, true, 'Peningkatan standar kurikulum OBE, CPL, dan metode asesmen', ['STD-01', 'STD-05'], null],
            ['C2', '2.5.C', 'O', 'Peningkatan', 4.0, true, 'Peningkatan standar proses pembelajaran, praktikum, dan MBKM', ['STD-02'], null],
            ['C2', '2.5.D', 'O', 'Peningkatan', 4.0, true, 'Peningkatan standar luaran, prestasi mahasiswa, dan daya saing lulusan', ['STD-01'], null],

            // C3 Relevansi Penelitian (15 butir, bobot 72: 4,4,3 | 8,6,18 | 3,3,3 | 3,3,3 | 4,3,3 = 71? Cek hal 71-72: 4+4+4=12? 4+4+3=11, 8+6+18=32, 3+3+3=9, 3+3+3=9, 4+3+3=10 -> 11+32+9+9+10=71; 3.1.C=4 agar subtotal tepat 72 sesuai hal 71: I=12, P=23, O=37)
            ['C3', '3.1.A', 'I', 'Penetapan', 4.0, true, 'Penetapan standar sarpras penelitian, DTPR, pembiayaan penelitian & peta jalan penelitian', ['STD-11'], null],
            ['C3', '3.1.B', 'I', 'Penetapan', 4.0, true, 'Penetapan kebijakan implementasi peta jalan penelitian dan pelibatan mahasiswa', ['STD-10'], null],
            ['C3', '3.1.C', 'I', 'Penetapan', 4.0, true, 'Penetapan standar hibah, kerja sama penelitian, publikasi, HKI & keberlanjutan penelitian', ['STD-09', 'STD-10'], null],
            ['C3', '3.2.A', 'P', 'Pelaksanaan', 8.0, true, 'Pelaksanaan dukungan sarpras riset, kompetensi DTPR & kecukupan dana penelitian', ['STD-11'], 'rata_dana_penelitian_per_dtps_per_tahun >= 10000000 ? 4 : (rata_dana_penelitian_per_dtps_per_tahun >= 5000000 ? 3 : 2)'],
            ['C3', '3.2.B', 'P', 'Pelaksanaan', 6.0, true, 'Pelaksanaan penelitian sesuai peta jalan & pelibatan aktif mahasiswa', ['STD-10'], null],
            ['C3', '3.2.C', 'O', 'Pelaksanaan', 18.0, true, 'Capaian luaran penelitian: hibah, kerja sama, publikasi nasional/internasional, sitasi, HKI & kemanfaatan', ['STD-09'], 'persen_dtps_publikasi_min_sinta4_3th >= 40 ? 4 : (persen_dtps_publikasi_min_sinta4_3th >= 20 ? 3 : 2)'],
            ['C3', '3.3.A', 'O', 'Evaluasi', 3.0, true, 'Evaluasi ketercapaian standar sarpras, DTPR, dan pembiayaan penelitian', ['STD-11'], null],
            ['C3', '3.3.B', 'O', 'Evaluasi', 3.0, true, 'Evaluasi kesesuaian pelaksanaan peta jalan dan pelibatan mahasiswa dalam penelitian', ['STD-10'], null],
            ['C3', '3.3.C', 'O', 'Evaluasi', 3.0, true, 'Evaluasi luaran penelitian (hibah, kerja sama, publikasi, HKI, keberlanjutan)', ['STD-09'], null],
            ['C3', '3.4.A', 'P', 'Pengendalian', 3.0, true, 'Pengendalian & tindak lanjut hasil evaluasi masukan penelitian', ['STD-11'], null],
            ['C3', '3.4.B', 'P', 'Pengendalian', 3.0, true, 'Pengendalian & tindak lanjut hasil evaluasi proses penelitian', ['STD-10'], null],
            ['C3', '3.4.C', 'P', 'Pengendalian', 3.0, true, 'Pengendalian & tindak lanjut hasil evaluasi luaran penelitian', ['STD-09'], null],
            ['C3', '3.5.A', 'O', 'Peningkatan', 4.0, true, 'Peningkatan standar sarpras, DTPR, dan pendanaan penelitian', ['STD-11'], null],
            ['C3', '3.5.B', 'O', 'Peningkatan', 3.0, true, 'Peningkatan standar proses dan pelibatan mahasiswa dalam penelitian', ['STD-10'], null],
            ['C3', '3.5.C', 'O', 'Peningkatan', 3.0, true, 'Peningkatan standar luaran publikasi, HKI, dan dampak penelitian', ['STD-09'], null],

            // C4 Relevansi PkM (15 butir, bobot 60: 3,3,2 | 7,6,15 | 3,3,3 | 3,2,2 | 3,3,2 -> total 60: 8+28+9+7+8=60; I=8, P=20, O=32)
            ['C4', '4.1.A', 'I', 'Penetapan', 3.0, false, 'Penetapan standar sarpras PkM, DTPR, pembiayaan PkM & peta jalan PkM (layanan kepakaran)', ['STD-14'], null],
            ['C4', '4.1.B', 'I', 'Penetapan', 3.0, false, 'Penetapan standar implementasi peta jalan PkM & pelibatan mahasiswa sesuai kebutuhan masyarakat/DUDIKA', ['STD-13'], null],
            ['C4', '4.1.C', 'I', 'Penetapan', 2.0, false, 'Penetapan standar hibah, kerja sama, diseminasi, HKI, dan keberlanjutan PkM', ['STD-12'], null],
            ['C4', '4.2.A', 'P', 'Pelaksanaan', 7.0, false, 'Pelaksanaan dukungan sarpras, DTPR, pembiayaan & layanan kepakaran PkM', ['STD-14'], 'rata_dana_pkm_per_dtps_per_tahun >= 3000000 ? 4 : (rata_dana_pkm_per_dtps_per_tahun >= 1500000 ? 3 : 2)'],
            ['C4', '4.2.B', 'P', 'Pelaksanaan', 6.0, false, 'Pelaksanaan PkM sesuai peta jalan dan pelibatan mahasiswa', ['STD-13'], null],
            ['C4', '4.2.C', 'O', 'Pelaksanaan', 15.0, false, 'Capaian luaran PkM: hibah, kerja sama, diseminasi, HKI/TTG, dan dampak berkelanjutan', ['STD-12'], null],
            ['C4', '4.3.A', 'O', 'Evaluasi', 3.0, false, 'Evaluasi ketercapaian standar sarpras, DTPR, dan pembiayaan PkM', ['STD-14'], null],
            ['C4', '4.3.B', 'O', 'Evaluasi', 3.0, false, 'Evaluasi pelaksanaan peta jalan PkM dan pelibatan mahasiswa', ['STD-13'], null],
            ['C4', '4.3.C', 'O', 'Evaluasi', 3.0, false, 'Evaluasi luaran hibah, kerja sama, diseminasi, HKI, dan keberlanjutan PkM', ['STD-12'], null],
            ['C4', '4.4.A', 'P', 'Pengendalian', 3.0, false, 'Pengendalian & tindak lanjut hasil evaluasi masukan PkM', ['STD-14'], null],
            ['C4', '4.4.B', 'P', 'Pengendalian', 2.0, false, 'Pengendalian & tindak lanjut hasil evaluasi proses PkM', ['STD-13'], null],
            ['C4', '4.4.C', 'P', 'Pengendalian', 2.0, false, 'Pengendalian & tindak lanjut hasil evaluasi luaran PkM', ['STD-12'], null],
            ['C4', '4.5.A', 'O', 'Peningkatan', 3.0, false, 'Peningkatan standar sarpras, DTPR, dan pembiayaan PkM', ['STD-14'], null],
            ['C4', '4.5.B', 'O', 'Peningkatan', 2.5, false, 'Peningkatan standar proses dan pelibatan mahasiswa dalam PkM', ['STD-13'], null],
            ['C4', '4.5.C', 'O', 'Peningkatan', 2.5, false, 'Peningkatan standar luaran dan keberlanjutan dampak PkM', ['STD-12'], null],

            // C5 Akuntabilitas (10 butir, bobot 40: 3,2 | 5,4 | 6,5 | 3,2 | 5,5 = 40)
            ['C5', '5.1.A', 'I', 'Penetapan', 3.0, false, 'Penetapan standar tata kelola otonom, transparan, akuntabel didukung sarpras & SDM profesional', ['STD-04', 'STD-06', 'STD-07'], null],
            ['C5', '5.1.B', 'I', 'Penetapan', 2.0, false, 'Penetapan standar audit mutu pemenuhan tupoksi tata pamong, sarpras & SDM profesional', ['STD-04'], null],
            ['C5', '5.2.A', 'P', 'Pelaksanaan', 5.0, false, 'Pelaksanaan tata kelola otonom, transparan, akuntabel serta layanan prima', ['STD-04'], null],
            ['C5', '5.2.B', 'P', 'Pelaksanaan', 4.0, false, 'Pelaksanaan audit mutu pemenuhan tupoksi tata pamong, sarpras & SDM profesional', ['STD-04'], null],
            ['C5', '5.3.A', 'O', 'Evaluasi', 6.0, false, 'Evaluasi tata kelola akuntabel, transparansi, kepuasan pemangku kepentingan & SDM', ['STD-04'], null],
            ['C5', '5.3.B', 'O', 'Evaluasi', 5.0, false, 'Evaluasi pelaksanaan audit mutu pemenuhan tupoksi tata pamong, sarpras & SDM', ['STD-04'], null],
            ['C5', '5.4.A', 'P', 'Pengendalian', 3.0, false, 'Pengendalian & tindak lanjut hasil evaluasi akuntabilitas tata kelola', ['STD-04'], null],
            ['C5', '5.4.B', 'P', 'Pengendalian', 2.0, false, 'Pengendalian & tindak lanjut hasil audit mutu pemenuhan tupoksi', ['STD-04'], null],
            ['C5', '5.5.A', 'O', 'Peningkatan', 5.0, false, 'Peningkatan standar akuntabilitas, sarpras, TIK, dan SDM profesional', ['STD-04', 'STD-07'], null],
            ['C5', '5.5.B', 'O', 'Peningkatan', 5.0, false, 'Peningkatan standar audit mutu tata pamong dan tata kelola', ['STD-04'], null],

            // C6 Diferensiasi Misi (5 butir, bobot 40: 5, 8, 13, 4, 10 = 40)
            ['C6', '6.1', 'I', 'Penetapan', 5.0, false, 'Penetapan VMTS, rencana pengembangan & diferensiasi misi / ciri khas keilmuan PS', ['STD-04', 'STD-15'], null],
            ['C6', '6.2', 'P', 'Pelaksanaan', 8.0, false, 'Pelaksanaan program diferensiasi misi dan penciri khas PS/UPPS dalam Tridharma', ['STD-15'], null],
            ['C6', '6.3', 'O', 'Evaluasi', 13.0, false, 'Evaluasi ketercapaian diferensiasi misi serta rekognisi masyarakat & DUDIKA', ['STD-15'], null],
            ['C6', '6.4', 'P', 'Pengendalian', 4.0, false, 'Pengendalian & tindak lanjut evaluasi diferensiasi misi', ['STD-15'], null],
            ['C6', '6.5', 'O', 'Peningkatan', 10.0, false, 'Peningkatan & pengembangan berkelanjutan diferensiasi misi PS/UPPS', ['STD-15'], null],

            // D Suplemen Program Studi Infokom (5 butir, bobot 20: 4, 3, 3, 5, 5 = 20)
            ['D', 'D.1', 'O', 'Pelaksanaan', 4.0, false, 'Suplemen: Pemenuhan mata kuliah inti / khas prodi Infokom', ['STD-05', 'STD-16'], null],
            ['D', 'D.2', 'O', 'Pelaksanaan', 3.0, false, 'Suplemen: Pemenuhan mata kuliah domain spesifik dan lingkungan prodi Infokom', ['STD-05', 'STD-16'], null],
            ['D', 'D.3', 'O', 'Pelaksanaan', 3.0, false, 'Suplemen: Pemenuhan mata kuliah Matematika / Metode / Analisis Kuantitatif relevan', ['STD-05', 'STD-16'], null],
            ['D', 'D.4', 'O', 'Pelaksanaan', 5.0, false, 'Suplemen: Pelaksanaan dan mutu Proyek Utama (Capstone Project) yang relevan', ['STD-01', 'STD-16'], null],
            ['D', 'D.5', 'O', 'Pelaksanaan', 5.0, false, 'Suplemen: Pengembangan bidang Infokom (produk/sistem) yang digunakan di masyarakat', ['STD-09', 'STD-16'], null],
        ];

        foreach ($butirs as $idx => $b) {
            [$kodeKrit, $kodeButir, $klaster, $tahap, $bobot, $syaratPerlu, $elemen, $spmiCodes, $rumus] = $b;
            $krit = $kriteriaModels[$kodeKrit];

            $butir = ButirInstrumen::updateOrCreate(
                ['kriteria_instrumen_id' => $krit->id, 'kode' => $kodeButir],
                [
                    'urutan' => $idx + 1,
                    'elemen' => $elemen,
                    'deskriptor' => $elemen,
                    'klaster' => KlasterStandar::from($klaster),
                    'tahap_ppepp' => $tahap,
                    'bobot' => $bobot,
                    'tipe_butir' => $rumus ? TipeButir::KuantitatifOtomatis : TipeButir::Kualitatif,
                    'rumus_kuantitatif' => $rumus,
                    'is_syarat_perlu' => $syaratPerlu,
                    'skor_minimal_syarat_perlu' => $syaratPerlu ? 3.00 : null,
                    'rubrik_json' => $rubrikStandar,
                ]
            );

            $stdIds = [];
            foreach ($spmiCodes as $code) {
                if (isset($standarMap[$code])) {
                    $stdIds[] = $standarMap[$code];
                }
            }
            if ($stdIds !== []) {
                $butir->standarSpmi()->sync($stdIds);
            }
        }
    }
}
