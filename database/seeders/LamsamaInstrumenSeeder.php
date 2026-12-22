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
 * Seeder Instrumen Resmi PENUH IAPS 3.1 LAMSAMA — Program Sarjana (sesuai Permendiktisaintek 39/2025).
 * Sumber: matriks_dan_pedoman_penilaian/lamsama/S1-Matriks-Penilaian-Terakreditasi-Unggul-IAPS-LAMSAMA-3.1.pdf
 * Total: 6 Kriteria (A s.d. F), 35 Indikator (A.1 s.d. F.35), Rubrik Kualitatif 4 tingkat.
 */
class LamsamaInstrumenSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedData();
        });
    }

    private function seedData(): void
    {
        $lamsama = LembagaAkreditasi::where('kode', 'LAMSAMA')->firstOrFail();
        $standarMap = StandarSpmi::pluck('id', 'kode')->all();

        $versi = VersiInstrumen::updateOrCreate(
            ['kode' => 'LAMSAMA-IAPS-3.1-S1'],
            [
                'lembaga_akreditasi_id' => $lamsama->id,
                'nama' => 'IAPS 3.1 LAMSAMA — Program Sarjana (Lengkap 35 Indikator)',
                'jenjang' => 'S1',
                'versi' => '3.1',
                'tipe_skoring' => TipeSkoring::OrdinalKualitatif,
                'skala_maks' => 4.00,
                'aktif' => true,
                'keterangan' => '6 Kriteria (A–F), 35 Indikator. Skala Rubrik Kualitatif: 4=Baik Sekali, 3=Baik, 2=Cukup, 1=Kurang.',
                'aturan_peringkat_json' => [
                    'agregasi' => 'rerata_ordinal',
                    'skala_maks' => 4,
                    'peringkat' => [
                        ['status' => 'Unggul (Berlaku 5 Tahun)', 'syarat' => ['nilai_akhir >= 3.50', 'semua_syarat_perlu_lulus']],
                        ['status' => 'Unggul (Berlaku 2 Tahun)', 'syarat' => ['nilai_akhir >= 3.10', 'semua_syarat_perlu_lulus']],
                        ['status' => 'Terakreditasi', 'syarat' => ['nilai_akhir >= 2.00']],
                        ['status' => 'Tidak Terakreditasi', 'syarat' => ['lainnya']],
                    ],
                ],
            ]
        );

        KriteriaInstrumen::where('versi_instrumen_id', $versi->id)->where('kode', 'INTI')->delete();

        $kritDefs = [
            ['A', 1, 'A. Tata Kelola dan Penjaminan Mutu'],
            ['B', 2, 'B. Pendidikan dan Pengajaran'],
            ['C', 3, 'C. Penelitian'],
            ['D', 4, 'D. Pengabdian kepada Masyarakat'],
            ['E', 5, 'E. Capaian dan Luaran'],
            ['F', 6, 'F. Analisis dan Penetapan Program Pengembangan'],
        ];

        $kritModels = [];
        foreach ($kritDefs as [$kode, $urutan, $nama]) {
            $kritModels[$kode] = KriteriaInstrumen::updateOrCreate(
                ['versi_instrumen_id' => $versi->id, 'kode' => $kode],
                ['urutan' => $urutan, 'nama' => $nama]
            );
        }

        // 35 Indikator penuh A.1 s.d. F.35
        $indikator = [
            // A. Tata Kelola & Penjaminan Mutu (7)
            ['A', 'A.1', 'I', false, 'VMTS PS selaras dengan VMTS UPPS dan PT, disusun secara partisipatif melibatkan pemangku kepentingan & DUDIKA', ['STD-04'], null],
            ['A', 'A.2', 'P', false, 'Tata pamong efektif & efisien sesuai OTK, tupoksi jelas, perencanaan-pengendalian & target IKU/IKT', ['STD-04'], null],
            ['A', 'A.3', 'P', true, 'Keterlaksanaan SPMI (akademik & non-akademik) 5 aspek: organ legal, 4 perangkat, siklus PPEPP, efektivitas & external benchmarking — SYARAT PERLU', ['STD-04', 'STD-15'], null],
            ['A', 'A.4', 'P', false, 'Pelaksanaan, pelaporan, analisis & tindak lanjut Audit Mutu Internal (AMI) secara konsisten', ['STD-04'], null],
            ['A', 'A.5', 'O', false, 'Pengukuran kepuasan pemangku kepentingan (mhs, dosen, tendik, lulusan, pengguna, mitra), publikasi & tindak lanjut (>=75%)', ['STD-04'], null],
            ['A', 'A.6', 'I', false, 'Strategi & pelaksanaan PMB transparan, akuntabel, afirmatif, inklusif, adil & tren peminat', ['STD-04'], null],
            ['A', 'A.7', 'P', false, 'Ketersediaan & kemudahan akses layanan kemahasiswaan (minat bakat, kesejahteraan, karir & ramah difabel)', ['STD-04'], null],

            // B. Pendidikan dan Pengajaran (13)
            ['B', 'B.8', 'I', true, 'Kurikulum OBE sistemik, kebijakan AI Generatif, RPS relevan pasar kerja & metode penilaian menjamin CPL — SYARAT PERLU', ['STD-05', 'STD-03'], null],
            ['B', 'B.9', 'P', false, 'Keterlibatan aktif pemangku kepentingan & DUDIKA dalam penyusunan, evaluasi, pemutakhiran kurikulum sesuai KKNI/SKKNI', ['STD-05'], null],
            ['B', 'B.10', 'P', true, 'Pembelajaran berbasis OBE/proyek sesuai RPS, pemantauan CPL terstruktur valid & keterampilan spesifik (praktikum/lapangan/magang) — SYARAT PERLU', ['STD-01', 'STD-02', 'STD-16'], null],
            ['B', 'B.11', 'P', false, 'Penilaian proses & hasil belajar beragam instrumen mengakomodasi AI Generatif, objektif, transparan & umpan balik konstruktif', ['STD-03'], null],
            ['B', 'B.12', 'P', false, 'Integrasi hasil penelitian dan PkM DTPS dalam kegiatan pendidikan & pengajaran (>20% MK)', ['STD-02'], 'jumlah_integrasi_pembelajaran_3th >= 4 ? 4 : (jumlah_integrasi_pembelajaran_3th >= 2 ? 3 : 2)'],
            ['B', 'B.13', 'P', true, 'Ketersediaan kebijakan, sumber daya, konversi SKS & monev pemenuhan beban belajar di luar prodi (MBKM) — SYARAT PERLU', ['STD-02'], null],
            ['B', 'B.14', 'P', false, 'Suasana akademik berkala & konsisten melibatkan mahasiswa (kuliah umum, seminar, kolokium)', ['STD-02'], null],
            ['B', 'B.15', 'I', false, 'Kebijakan & alokasi sumber daya (SDM, keuangan operasional >= 11-25 jt/mhs/th, sarpras inklusif, kerja sama)', ['STD-07', 'STD-08'], 'dana_operasional_per_mhs_ts >= 25000000 ? 4 : (dana_operasional_per_mhs_ts >= 11000000 ? 3 : 2)'],
            ['B', 'B.16', 'I', true, 'Ketersediaan, rasio & kualifikasi DTPS (>=50% S3, >70% min Lektor + LK, >80% Serdos, ada dosen praktisi) — SYARAT PERLU', ['STD-06'], 'persen_dtps_doktor >= 50 && persen_dtps_min_lektor > 70 && persen_dtps_serdos > 80 && jumlah_dosen_praktisi >= 1 ? 4 : (persen_dtps_doktor >= 25 && persen_dtps_min_lektor >= 50 ? 3 : 2)'],
            ['B', 'B.17', 'P', false, 'Kesempatan pelatihan & pengembangan profesional kontinu bagi dosen (konferensi, lokakarya, sertifikasi)', ['STD-06'], null],
            ['B', 'B.18', 'I', false, 'Ketersediaan laboran/teknisi dengan jumlah, kualifikasi minimal D3 & sertifikat kompetensi sesuai kebutuhan lab', ['STD-06'], null],
            ['B', 'B.19', 'P', false, 'Kerja sama peningkatan mutu pembelajaran & suasana akademik tingkat nasional/internasional disertai laporan implementasi', ['STD-02'], null],
            ['B', 'B.20', 'I', true, 'Ketersediaan, aksesibilitas (dalam/luar kampus), mutu & K3L sarana laboratorium untuk CPL dan riset bermutu — SYARAT PERLU', ['STD-07'], null],

            // C. Penelitian (5)
            ['C', 'C.21', 'P', false, 'Pengelolaan kegiatan penelitian DTPS & mahasiswa dengan tata kelola andal, transparan, kode etik, TIK & peta jalan', ['STD-10'], null],
            ['C', 'C.22', 'P', false, 'Kegiatan penelitian DTPS & mahasiswa sesuai RIP dan peta jalan (>70% DTPS ketua peneliti tiap th)', ['STD-10'], null],
            ['C', 'C.23', 'I', false, 'Ketersediaan infrastruktur, fasilitas laboratorium & sistem informasi penelitian yang memadai dan mutakhir', ['STD-11'], null],
            ['C', 'C.24', 'I', true, 'Dana penelitian memadai & berkelanjutan, dominan eksternal, rata-rata >= Rp 10–20 jt/DTPS/th — SYARAT PERLU', ['STD-11'], 'rata_dana_penelitian_per_dtps_per_tahun >= 20000000 ? 4 : (rata_dana_penelitian_per_dtps_per_tahun >= 10000000 ? 3 : 2)'],
            ['C', 'C.25', 'P', false, 'Kerja sama penelitian nasional & internasional dengan institusi riset/industri/pemerintah disertai laporan implementasi', ['STD-10'], null],

            // D. Pengabdian kepada Masyarakat (4)
            ['D', 'D.26', 'P', false, 'Pengelolaan PkM DTPS & mahasiswa andal, akuntabel, transparan, bermitra & mendukung fokus TPB (SDGs)', ['STD-12', 'STD-13', 'STD-15'], null],
            ['D', 'D.27', 'P', false, 'Pelaksanaan PkM relevan bidang ilmu & kebutuhan masyarakat melibatkan mahasiswa sesuai peta jalan PkM', ['STD-13'], null],
            ['D', 'D.28', 'I', true, 'Ketersediaan fasilitas, TIK & dana PkM memadai/transparan, rata-rata >= Rp 7–10 jt/DTPS/th — SYARAT PERLU', ['STD-14'], 'rata_dana_pkm_per_dtps_per_tahun >= 10000000 ? 4 : (rata_dana_pkm_per_dtps_per_tahun >= 7000000 ? 3 : 2)'],
            ['D', 'D.29', 'O', false, 'Kegiatan PkM berkelanjutan & berdampak jangka panjang bagi pemerintah, industri, dan komunitas', ['STD-12'], null],

            // E. Capaian dan Luaran (5)
            ['E', 'E.30', 'O', false, 'Capaian kinerja mahasiswa (lama studi, IPK, KTW >=50%, pass rate >=75%, prestasi & publikasi mhs)', ['STD-01'], 'persen_lulus_tepat_waktu >= 50 ? 4 : (persen_lulus_tepat_waktu >= 35 ? 3 : 2)'],
            ['E', 'E.31', 'O', true, 'Pelaksanaan, analisis & tindak lanjut Tracer Study (waktu tunggu <6 bln, terlacak >80%, relevansi kurikulum) — SYARAT PERLU', ['STD-01'], 'waktu_tunggu_rata_rata_bulan > 0 && waktu_tunggu_rata_rata_bulan < 6 ? 4 : (waktu_tunggu_rata_rata_bulan <= 12 ? 3 : 2)'],
            ['E', 'E.32', 'O', true, 'Publikasi ilmiah DTPS/mahasiswa relevan bidang prodi & ber-impact factor (Q1–Q4 / Sinta 1–2 / Scopus) — SYARAT PERLU', ['STD-09'], 'publikasi_min_sinta4_atau_int_3th >= jumlah_dtps && jumlah_dtps > 0 ? 4 : (publikasi_min_sinta4_atau_int_3th > 0 ? 3 : 2)'],
            ['E', 'E.33', 'O', false, 'Implementasi hasil penelitian DTPS dalam industri, rekayasa sosial, atau kebijakan publik', ['STD-09', 'STD-16'], null],
            ['E', 'E.34', 'O', false, 'Luaran penelitian & PkM DTPS/mahasiswa yang memperoleh pengakuan HKI (Paten, Hak Cipta, Desain, TTG, Buku)', ['STD-09', 'STD-12'], 'total_hki_buku_produk_3th >= 3 ? 4 : (total_hki_buku_produk_3th >= 2 ? 3 : 2)'],

            // F. Analisis & Program Pengembangan (1)
            ['F', 'F.35', 'O', false, 'Analisis capaian kinerja UPPS/PS (IKU/IKT) dan penetapan rencana program pengembangan berkelanjutan', ['STD-04'], null],
        ];

        $rubrik = [
            '4' => 'Baik Sekali (Memenuhi seluruh parameter unggul 5 tahun dengan bukti sahih).',
            '3' => 'Baik (Memenuhi parameter unggul 2 tahun / pelampauan SN Dikti).',
            '2' => 'Cukup (Memenuhi kriteria minimal SN Dikti / Terakreditasi).',
            '1' => 'Kurang (Belum memenuhi kriteria minimal SN Dikti).',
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
    }
}
