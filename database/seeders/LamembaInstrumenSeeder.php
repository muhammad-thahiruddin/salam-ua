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
 * Seeder Instrumen Resmi PENUH IAU LAMEMBA (Dokumen DL-9 / 611).
 * Total: 7 Kriteria, 21 Dimensi, 58 Indikator (29 Output/Outcome, 20 Proses, 9 Input).
 * 8 Indikator Syarat Perlu Unggul (Tabel 7): 1.1.1, 1.2.1, 1.3.1, 1.3.2, 2.2.3, 6.1.1, 7.1.3, 7.2.3.
 */
class LamembaInstrumenSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedData();
        });
    }

    private function seedData(): void
    {
        $lamemba = LembagaAkreditasi::where('kode', 'LAMEMBA')->firstOrFail();
        $standarMap = StandarSpmi::pluck('id', 'kode')->all();

        $versi = VersiInstrumen::updateOrCreate(
            ['kode' => 'LAMEMBA-IAU-S1'],
            [
                'lembaga_akreditasi_id' => $lamemba->id,
                'nama' => 'IAU LAMEMBA — Instrumen Akreditasi Unggul (Lengkap 58 Indikator)',
                'jenjang' => 'S1',
                'versi' => 'IAU-611',
                'tipe_skoring' => TipeSkoring::BinerMelampaui,
                'skala_maks' => 100.00,
                'aktif' => true,
                'keterangan' => '7 Kriteria, 21 Dimensi, 58 Indikator. Unggul 2 Th: >= 70% (40 ind.) Melampaui SN Dikti + 8 Syarat Perlu; Unggul 5 Th: >= 90% (52 ind.) + 8 Syarat Perlu.',
                'aturan_peringkat_json' => [
                    'agregasi' => 'persen_melampaui',
                    'skala_maks' => 100,
                    'peringkat' => [
                        ['status' => 'Unggul (Berlaku 5 Tahun)', 'syarat' => ['persen_melampaui >= 90', 'semua_syarat_perlu_lulus']],
                        ['status' => 'Unggul (Berlaku 2 Tahun)', 'syarat' => ['persen_melampaui >= 70', 'semua_syarat_perlu_lulus']],
                        ['status' => 'Terakreditasi', 'syarat' => ['persen_melampaui >= 50']],
                        ['status' => 'Tidak Melampaui SN Dikti', 'syarat' => ['lainnya']],
                    ],
                ],
            ]
        );

        KriteriaInstrumen::where('versi_instrumen_id', $versi->id)->where('kode', 'INTI')->delete();

        $kritDefs = [
            ['K1', 1, 'Kriteria 1: Orientasi Strategis (Misi, Visi, Tujuan & Sasaran, Strategi)'],
            ['K2', 2, 'Kriteria 2: Tata Pamong dan Tata Kelola'],
            ['K3', 3, 'Kriteria 3: Pengelolaan Mahasiswa'],
            ['K4', 4, 'Kriteria 4: Pengelolaan Dosen dan Tenaga Kependidikan'],
            ['K5', 5, 'Kriteria 5: Keuangan dan Sarana Prasarana'],
            ['K6', 6, 'Kriteria 6: Pendidikan dan Pengajaran'],
            ['K7', 7, 'Kriteria 7: Penelitian dan Pengabdian kepada Masyarakat'],
        ];

        $kritModels = [];
        foreach ($kritDefs as [$kode, $urutan, $nama]) {
            $kritModels[$kode] = KriteriaInstrumen::updateOrCreate(
                ['versi_instrumen_id' => $versi->id, 'kode' => $kode],
                ['urutan' => $urutan, 'nama' => $nama]
            );
        }

        // 58 indikator penuh (klaster persis Tabel 2-3: 29 O, 20 P, 9 I)
        $indikator = [
            // Kriteria 1 (15 indikator: Misi 4 O, Visi 5 O, Tujuan & Sasaran 3 O, Strategi 3 P)
            ['K1', '1.1.1', 'O', true, '[Misi] Bukti pencapaian misi sesuai pemangku kepentingan, layanan, kontribusi & nilai moral — SYARAT PERLU', ['STD-04', 'STD-15'], null],
            ['K1', '1.1.2', 'O', false, '[Misi] Bukti misi disusun dan ditetapkan dengan melibatkan pemangku kepentingan', ['STD-04'], null],
            ['K1', '1.1.3', 'O', false, '[Misi] Bukti misi ditinjau dan dievaluasi agar tetap relevan saat ini dan masa datang', ['STD-04'], null],
            ['K1', '1.1.4', 'O', false, '[Misi] Bukti misi digunakan sebagai landasan kebijakan, keputusan, kegiatan dan kontribusi', ['STD-04'], null],
            ['K1', '1.2.1', 'O', true, '[Visi] Bukti pencapaian visi yang selaras dengan visi institusi — SYARAT PERLU', ['STD-04', 'STD-15'], null],
            ['K1', '1.2.2', 'O', false, '[Visi] Rumusan visi jelas, realistis, kredibel, dan selaras dengan visi institusi', ['STD-04'], null],
            ['K1', '1.2.3', 'O', false, '[Visi] Bukti visi menjadi standar kinerja UPPS/PS, dosen, tendik, dan mahasiswa', ['STD-04'], null],
            ['K1', '1.2.4', 'O', false, '[Visi] Bukti evaluasi relevansi visi memperhatikan lingkungan internal/eksternal & stakeholder', ['STD-04'], null],
            ['K1', '1.2.5', 'O', false, '[Visi] Bukti visi digunakan sebagai landasan kebijakan, keputusan, dan kegiatan', ['STD-04'], null],
            ['K1', '1.3.1', 'O', true, '[Tujuan] Bukti pencapaian tujuan diturunkan dari misi/visi serta dievaluasi berkala — SYARAT PERLU', ['STD-04'], null],
            ['K1', '1.3.2', 'O', true, '[Sasaran] Bukti pencapaian sasaran spesifik (ukuran capaian, waktu, pemangku kepentingan) — SYARAT PERLU', ['STD-04'], null],
            ['K1', '1.3.3', 'O', false, '[Tujuan & Sasaran] Bukti upaya dan tingkat pencapaian tujuan dan sasaran', ['STD-04'], null],
            ['K1', '1.4.1', 'P', false, '[Strategi] Bukti menjalankan strategi sesuai VMTS dan mengintegrasikan manajemen risiko', ['STD-04'], null],
            ['K1', '1.4.2', 'P', false, '[Strategi] Bukti strategi ditetapkan dan dilaksanakan dengan mengintegrasikan manajemen risiko', ['STD-04'], null],
            ['K1', '1.4.3', 'P', false, '[Strategi] Bukti perancangan/pelaksanaan strategi melibatkan stakeholder secara efektif & efisien', ['STD-04'], null],

            // Kriteria 2 (5 indikator: Tata Pamong 2 P, Tata Kelola 3 P)
            ['K2', '2.1.1', 'P', false, '[Tata Pamong] Struktur dan proses tata pamong UPPS/PS', ['STD-04'], null],
            ['K2', '2.1.2', 'P', false, '[Tata Pamong] Bukti pengawasan, sinergi, penyediaan SDM & penguatan nilai secara efektif/efisien', ['STD-04'], null],
            ['K2', '2.2.1', 'P', false, '[Tata Kelola] Bukti perencanaan, pengorganisasian, pengarahan, dan pengendalian sumber daya', ['STD-04'], null],
            ['K2', '2.2.2', 'P', false, '[Tata Kelola] Sistem tata kelola efektif, efisien, akuntabel, transparan, adil & bebas konflik kepentingan', ['STD-04'], null],
            ['K2', '2.2.3', 'P', true, '[Tata Kelola] Sistem manajemen mutu internal (SPMI) konsisten, efektif, dilaporkan berkala untuk tindak lanjut Tridharma — SYARAT PERLU', ['STD-04'], null],

            // Kriteria 3 (9 indikator: PMB 2 I, Layanan Akd 2 P, Kinerja Akd 1 O, Kesejahteraan 3 P, Karir 1 O)
            ['K3', '3.1.1', 'I', false, '[PMB] Penerimaan mahasiswa dilaksanakan transparan dan selaras VMTS & profil lulusan', ['STD-04'], null],
            ['K3', '3.1.2', 'I', false, '[PMB] Pelaksanaan & hasil penerimaan mahasiswa bersifat inklusif, afirmatif, adil & pemerataan', ['STD-04'], null],
            ['K3', '3.2.1', 'P', false, '[Layanan Akademik] Tingkat penggunaan modalitas, pedagogi, teknologi & AI sesuai CPL', ['STD-02', 'STD-07'], null],
            ['K3', '3.2.2', 'P', false, '[Layanan Akademik] Tingkat partisipasi & dukungan pada kegiatan unit mahasiswa selaras VMTS', ['STD-01', 'STD-04'], null],
            ['K3', '3.3.1', 'O', false, '[Kinerja Akademik] Kinerja akademik mahasiswa (IPK, masa studi, ketuntasan belajar & karya)', ['STD-01'], 'ipk_rata_rata_3th >= 3.25 ? 4 : 2'],
            ['K3', '3.4.1', 'P', false, '[Kesejahteraan] Pemanfaatan layanan kesehatan fisik dan mental serta fasilitas belajar mendukung', ['STD-04'], null],
            ['K3', '3.4.2', 'P', false, '[Kesejahteraan] Pemanfaatan fasilitas belajar/olahraga/kesehatan memenuhi K3, kesetaraan gender & ramah difabel', ['STD-04', 'STD-07'], null],
            ['K3', '3.4.3', 'P', false, '[Kesejahteraan] Kebijakan, peraturan, dan tindakan lingkungan belajar bebas diskriminasi, pelecehan & perundungan', ['STD-04'], null],
            ['K3', '3.5.1', 'O', false, '[Karir] Program pengembangan karir, pembekalan dunia kerja, bursa kerja & penyaluran lulusan', ['STD-01', 'STD-04'], null],

            // Kriteria 4 (10 indikator: Kualifikasi Dosen 3 I, Pengelolaan Dosen 3 P, Kualifikasi Tendik 2 I, Pengelolaan Tendik 2 P)
            ['K4', '4.1.1', 'I', false, '[Kualifikasi Dosen] Kriteria & kecukupan kualifikasi dosen (Tabel 8: >=1 Doktor & >=40% min. Lektor)', ['STD-06'], 'jumlah_dtps_doktor >= 1 && persen_dtps_min_lektor >= 40 ? 4 : 2'],
            ['K4', '4.1.2', 'I', false, '[Kualifikasi Dosen] Matriks rencana dan pelaksanaan penugasan dosen di berbagai PS', ['STD-06'], null],
            ['K4', '4.1.3', 'I', false, '[Kualifikasi Dosen] Penerapan beban kerja dosen tetap & praktisi konsisten dengan fokus Tridharma', ['STD-06'], null],
            ['K4', '4.2.1', 'P', false, '[Pengelolaan Dosen] Pelaksanaan rencana rekrutmen dan pengembangan dosen terstruktur & berkelanjutan', ['STD-06'], null],
            ['K4', '4.2.2', 'P', false, '[Pengelolaan Dosen] Dukungan & fasilitas terstruktur bagi dosen untuk pendidikan, riset, kerja sama & rekognisi', ['STD-06', 'STD-11'], null],
            ['K4', '4.2.3', 'P', false, '[Pengelolaan Dosen] Evaluasi sistematis rekrutmen, pengembangan & pengukuran kinerja Tridharma dosen', ['STD-06'], null],
            ['K4', '4.3.1', 'I', false, '[Kualifikasi Tendik] Kriteria penentuan kualifikasi dan jumlah tenaga kependidikan sesuai SN Dikti', ['STD-06'], null],
            ['K4', '4.3.2', 'I', false, '[Kualifikasi Tendik] Kesesuaian kualifikasi pendidikan dan kompetensi tendik dengan tugas', ['STD-06'], null],
            ['K4', '4.4.1', 'P', false, '[Pengelolaan Tendik] Rencana rekrutmen dan pengembangan tendik sistematis & berkelanjutan', ['STD-06'], null],
            ['K4', '4.4.2', 'P', false, '[Pengelolaan Tendik] Pengelolaan tendik mendukung layanan mahasiswa serta karir & kinerja tendik', ['STD-06'], null],

            // Kriteria 5 (4 indikator: Keuangan 2 I, Sarpras 2 P? Tabel 2-3: Keuangan 2 I, Sarpras 2 P -> total I=2+3+2+2=9!)
            ['K5', '5.1.1', 'I', false, '[Keuangan] Perencanaan penerimaan & pemanfaatan keuangan operasional pendidikan, riset, PkM & investasi', ['STD-08', 'STD-11', 'STD-14'], null],
            ['K5', '5.1.2', 'I', false, '[Keuangan] Upaya dan hasil menjamin keberlanjutan sumber daya keuangan', ['STD-08'], null],
            ['K5', '5.2.1', 'P', false, '[Sarpras] Penyediaan, pengelolaan & rencana pengembangan sarpras untuk Tridharma', ['STD-07'], null],
            ['K5', '5.2.2', 'P', false, '[Sarpras] Sarpras memenuhi standar K3L, kesetaraan gender, dan ramah difabel', ['STD-07'], null],

            // Kriteria 6 (7 indikator: Kurikulum 4 O, Jaminan Pembelajaran 3 O)
            ['K6', '6.1.1', 'O', true, '[Kurikulum] Penggunaan peta kurikulum menjamin struktur MK konsisten dengan CPL & VMTS — SYARAT PERLU', ['STD-05', 'STD-16'], null],
            ['K6', '6.1.2', 'O', false, '[Kurikulum] Implementasi kurikulum memfasilitasi interaksi aktif mhs, dosen, praktisi & mitra', ['STD-02'], null],
            ['K6', '6.1.3', 'O', false, '[Kurikulum] Materi & metode pembelajaran mutakhir, berperspektif global & selaras CPL', ['STD-02', 'STD-05'], null],
            ['K6', '6.1.4', 'O', false, '[Kurikulum] Evaluasi, perbaikan & pengembangan kurikulum bersama pemangku kepentingan', ['STD-05'], null],
            ['K6', '6.2.1', 'O', false, '[Jaminan Pembelajaran] Pengukuran langsung ketercapaian CPL dengan rubrik & instrumen valid/andal', ['STD-01', 'STD-03'], null],
            ['K6', '6.2.2', 'O', false, '[Jaminan Pembelajaran] Pengukuran tidak langsung CPL (survei pengguna & tracer study) untuk perbaikan', ['STD-01'], null],
            ['K6', '6.2.3', 'O', false, '[Jaminan Pembelajaran] Bukti intervensi tindak lanjut hasil pengukuran CPL untuk mutu pembelajaran', ['STD-01', 'STD-02'], null],

            // Kriteria 7 (8 indikator: Penelitian 4 O, PkM 4 O)
            ['K7', '7.1.1', 'O', false, '[Penelitian] Perencanaan strategis kegiatan, hasil & kontribusi penelitian', ['STD-10'], null],
            ['K7', '7.1.2', 'O', false, '[Penelitian] Kegiatan & hasil penelitian (publikasi >= 20% DT) berkontribusi memajukan ilmu & praktik', ['STD-09'], 'persen_dtps_publikasi_min_sinta4_3th >= 20 ? 4 : 2'],
            ['K7', '7.1.3', 'O', true, '[Penelitian] Bukti kegiatan & hasil kerja sama/rekognisi penelitian dengan mitra selaras VMTS — SYARAT PERLU', ['STD-09', 'STD-10'], null],
            ['K7', '7.1.4', 'O', false, '[Penelitian] Pengintegrasian kegiatan, hasil & kontribusi penelitian dalam evaluasi kinerja dosen', ['STD-10'], null],
            ['K7', '7.2.1', 'O', false, '[PkM] Perencanaan strategis kegiatan, hasil & kontribusi PkM', ['STD-13'], null],
            ['K7', '7.2.2', 'O', false, '[PkM] Kegiatan & hasil PkM berkontribusi memajukan ilmu, pendidikan & praktik profesional', ['STD-12'], null],
            ['K7', '7.2.3', 'O', true, '[PkM] Bukti kegiatan & hasil kerja sama/rekognisi PkM dengan mitra selaras VMTS — SYARAT PERLU', ['STD-12', 'STD-13'], null],
            ['K7', '7.2.4', 'O', false, '[PkM] Pengintegrasian kegiatan, hasil & kontribusi PkM dalam evaluasi kinerja dosen', ['STD-13'], null],
        ];

        $rubrikBiner = [
            '4' => 'Melampaui SN Dikti (Optimal — Mendukung Unggul 5 Tahun).',
            '3' => 'Melampaui SN Dikti (Memenuhi syarat Unggul 2 Tahun).',
            '2' => 'Tidak Melampaui SN Dikti (Memenuhi SN Dikti dasar saja).',
            '1' => 'Tidak Memenuhi SN Dikti.',
        ];

        $bobotPerButir = round(100 / count($indikator), 2);

        foreach ($indikator as $idx => [$kodeKrit, $kodeInd, $klaster, $syarat, $teks, $spmiCodes, $rumus]) {
            $krit = $kritModels[$kodeKrit];
            $butir = ButirInstrumen::updateOrCreate(
                ['kriteria_instrumen_id' => $krit->id, 'kode' => $kodeInd],
                [
                    'urutan' => $idx + 1,
                    'elemen' => $teks,
                    'deskriptor' => $teks,
                    'klaster' => KlasterStandar::from($klaster),
                    'bobot' => $bobotPerButir,
                    'tipe_butir' => $rumus ? TipeButir::KuantitatifOtomatis : TipeButir::Biner,
                    'rumus_kuantitatif' => $rumus,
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
