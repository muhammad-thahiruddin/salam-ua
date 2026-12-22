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
 * Seeder Instrumen IAPS Program Sarjana LAMSPAK (Kerangka CRAM: Culture, Relevance, Accountability, Mission).
 * Digunakan Prodi: Ilmu Komunikasi (IKOM) — FSH.
 * Total: 4 Kriteria CRAM, 36 Indikator, Skoring Biner Melampaui SN Dikti, 11 Syarat Perlu Unggul.
 */
class LamspakInstrumenSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $lamspak = LembagaAkreditasi::where('kode', 'LAMSPAK')->firstOrFail();
            $standarMap = StandarSpmi::pluck('id', 'kode')->all();

            $versi = VersiInstrumen::updateOrCreate(
                ['kode' => 'LAMSPAK-IAPS-S1'],
                [
                    'lembaga_akreditasi_id' => $lamspak->id,
                    'nama' => 'IAPS LAMSPAK — Program Sarjana (Kerangka CRAM, 36 Indikator)',
                    'jenjang' => 'S1',
                    'versi' => '2025',
                    'tipe_skoring' => TipeSkoring::BinerMelampaui,
                    'skala_maks' => 100.00,
                    'aktif' => true,
                    'berlaku_mulai' => '2025-01-01',
                    'keterangan' => 'Kerangka CRAM LAMSPAK (Culture/Budaya Mutu, Relevance/Relevansi, Accountability/Akuntabilitas, Mission/Diferensiasi Misi; 36 Indikator). Penilaian Pelampauan SN Dikti dengan 11 Syarat Perlu; dapat disinkronkan via Impor Excel Instrumen.',
                    'aturan_peringkat_json' => [
                        'agregasi' => 'persen_melampaui',
                        'skala_maks' => 100,
                        'peringkat' => [
                            ['status' => 'Unggul (Berlaku 5 Tahun)', 'syarat' => ['persen_melampaui >= 85', 'semua_syarat_perlu_lulus']],
                            ['status' => 'Unggul (Berlaku 3 Tahun)', 'syarat' => ['persen_melampaui >= 70', 'semua_syarat_perlu_lulus']],
                            ['status' => 'Terakreditasi', 'syarat' => ['persen_melampaui >= 50']],
                            ['status' => 'Tidak Terakreditasi', 'syarat' => ['lainnya']],
                        ],
                    ],
                ]
            );

            $kritDefs = [
                ['C', 1, 'C. Budaya Mutu (Culture)'],
                ['R', 2, 'R. Relevansi (Relevance — Pendidikan, Penelitian, PkM & Luaran)'],
                ['A', 3, 'A. Akuntabilitas (Accountability — Tata Pamong, SDM, Keuangan & Sarpras)'],
                ['M', 4, 'M. Diferensiasi Misi (Mission — Visi Keilmuan & Keunggulan Kompetitif)'],
            ];

            $kritModels = [];
            foreach ($kritDefs as [$kode, $urutan, $nama]) {
                $kritModels[$kode] = KriteriaInstrumen::updateOrCreate(
                    ['versi_instrumen_id' => $versi->id, 'kode' => $kode],
                    ['urutan' => $urutan, 'nama' => $nama]
                );
            }

            // 36 Indikator CRAM (7 + 14 + 10 + 5 = 36)
            $indikator = [
                // C: Budaya Mutu (7)
                ['C', 'C.1', 'I', false, 'Ketersediaan unit/organ penjaminan mutu (UPM/GPM) dan 4 perangkat SPMI yang melampaui SN Dikti', ['STD-04'], null],
                ['C', 'C.2', 'P', true, 'Pelaksanaan siklus PPEPP Sistem Penjaminan Mutu Internal secara konsisten & terdokumentasi — SYARAT PERLU', ['STD-04'], null],
                ['C', 'C.3', 'P', false, 'Keterlibatan sivitas akademika dan tenaga kependidikan dalam pembudayaan mutu akademik & non-akademik', ['STD-04'], null],
                ['C', 'C.4', 'O', true, 'Pelaksanaan Audit Mutu Internal (AMI), Rapat Tinjauan Manajemen (RTM), dan penyelesaian PTK tepat waktu — SYARAT PERLU', ['STD-04'], null],
                ['C', 'C.5', 'O', false, 'Pengukuran kepuasan mahasiswa, dosen, tendik, alumni, dan mitra secara berkala disertai publikasi & tindak lanjut', ['STD-04'], null],
                ['C', 'C.6', 'O', false, 'Peningkatan standar mutu berkelanjutan berdasarkan hasil benchmarking nasional/internasional', ['STD-04', 'STD-15'], null],
                ['C', 'C.7', 'P', false, 'Pemanfaatan sistem informasi penjaminan mutu & kesesuaian pelaporan data PEMPS pada PDDikti', ['STD-04'], null],

                // R: Relevansi (14)
                ['R', 'R.1', 'I', true, 'Kurikulum berbasis OBE selaras profil lulusan, asosiasi keilmuan (ASPIKOM) & KKNI/SKKNI — SYARAT PERLU', ['STD-05'], null],
                ['R', 'R.2', 'P', false, 'Keterlibatan DUDIKA, praktisi media/komunikasi, alumni, dan pemangku kepentingan dalam pemutakhiran kurikulum', ['STD-05'], null],
                ['R', 'R.3', 'P', true, 'Ketersediaan RPS mata kuliah penciri dan implementasi pembelajaran kolaboratif/proyek serta MBKM/magang media — SYARAT PERLU', ['STD-02', 'STD-05'], null],
                ['R', 'R.4', 'P', false, 'Penilaian proses dan hasil pembelajaran berbasis rubrik CPL yang objektif, transparan, dan terverifikasi', ['STD-03'], null],
                ['R', 'R.5', 'P', false, 'Integrasi hasil penelitian dan PkM DTPS dalam bahan ajar, studi kasus media/sosial & perkuliahan', ['STD-02'], 'jumlah_integrasi_pembelajaran_3th >= 4 ? 4 : (jumlah_integrasi_pembelajaran_3th >= 2 ? 3 : 2)'],
                ['R', 'R.6', 'O', false, 'Produktivitas penelitian DTPS yang relevan isu komunikasi/sosial dan melibatkan mahasiswa (3 th)', ['STD-10', 'STD-11'], 'jumlah_penelitian_3th >= 6 && persen_penelitian_libatkan_mhs >= 50 ? 4 : (jumlah_penelitian_3th >= 3 ? 3 : 2)'],
                ['R', 'R.7', 'O', true, 'Publikasi karya ilmiah DTPS/mahasiswa pada jurnal terakreditasi Sinta / internasional bereputasi (3 th) — SYARAT PERLU', ['STD-09'], 'persen_dtps_publikasi_min_sinta4_3th >= 30 ? 4 : (persen_dtps_publikasi_min_sinta4_3th >= 20 ? 3 : 2)'],
                ['R', 'R.8', 'O', false, 'Produktivitas PkM DTPS bersama mahasiswa yang berdampak pada literasi digital/komunikasi masyarakat', ['STD-12', 'STD-13'], 'jumlah_pkm_3th >= 4 && persen_pkm_libatkan_mhs >= 50 ? 4 : (jumlah_pkm_3th >= 2 ? 3 : 2)'],
                ['R', 'R.9', 'O', false, 'Luaran karya kreatif/inovatif komunikasi, HKI, buku ajar, produksi media, dan sitasi karya ilmiah (3 th)', ['STD-09', 'STD-12', 'STD-16'], 'total_hki_buku_produk_3th >= 3 ? 4 : (total_hki_buku_produk_3th >= 1 ? 3 : 2)'],
                ['R', 'R.10', 'O', false, 'Capaian IPK lulusan, masa studi, kelulusan tepat waktu, dan prestasi akademik/non-akademik mahasiswa', ['STD-01'], 'ipk_rata_rata_3th >= 3.25 && persen_lulus_tepat_waktu >= 50 ? 4 : (ipk_rata_rata_3th >= 2.75 ? 3 : 2)'],
                ['R', 'R.11', 'O', true, 'Daya serap lulusan: waktu tunggu kerja pertama (<= 6 bln) dan kesesuaian bidang kerja (>= 60%) — SYARAT PERLU', ['STD-01'], 'waktu_tunggu_rata_rata_bulan > 0 && waktu_tunggu_rata_rata_bulan <= 6 && kesesuaian_bidang_rata_rata_persen >= 60 ? 4 : (waktu_tunggu_rata_rata_bulan <= 12 ? 3 : 2)'],
                ['R', 'R.12', 'P', false, 'Pelaksanaan Tracer Study berkala yang terdokumentasi dan dimanfaatkan untuk perbaikan kurikulum', ['STD-01'], null],
                ['R', 'R.13', 'O', true, 'Pengukuran ketercapaian CPL dan tingkat kepuasan pengguna lulusan terhadap kompetensi lulusan — SYARAT PERLU', ['STD-01', 'STD-04'], null],
                ['R', 'R.14', 'O', false, 'Kerja sama Tridharma dengan industri media, lembaga pemerintahan, NGO, dan perguruan tinggi nasional/internasional', ['STD-02', 'STD-10', 'STD-13'], 'kerja_sama_internasional >= 2 ? 4 : (kerja_sama_nasional >= 6 ? 3 : 2)'],

                // A: Akuntabilitas (10)
                ['A', 'A.1', 'I', false, 'Struktur tata pamong UPPS/PS yang kredibel, transparan, akuntabel, bertanggung jawab, adil & bebas konflik kepentingan', ['STD-04'], null],
                ['A', 'A.2', 'P', false, 'Keterlibatan pemangku kepentingan internal & eksternal dalam tata kelola dan akuntabilitas kinerja prodi', ['STD-04'], null],
                ['A', 'A.3', 'I', true, 'Kecukupan jumlah DTPS, kualifikasi Doktor (S3), dan jabatan akademik minimal Lektor sesuai bidang ilmu — SYARAT PERLU', ['STD-06'], 'jumlah_dtps >= 6 && jumlah_dtps_doktor >= 1 && persen_dtps_min_lektor >= 40 ? 4 : (jumlah_dtps >= 5 ? 3 : 2)'],
                ['A', 'A.4', 'P', false, 'Rasio mahasiswa terhadap DTPS, beban kerja EWMP ideal, dan pelibatan dosen praktisi industri komunikasi', ['STD-06'], 'rasio_mhs_per_dtps > 0 && rasio_mhs_per_dtps <= 35 && ewmp_rata_rata >= 12 && ewmp_rata_rata <= 16 ? 4 : 3'],
                ['A', 'A.5', 'O', false, 'Pengembangan kompetensi, sertifikasi profesi, dan rekognisi kepakaran DTPS di tingkat nasional/internasional', ['STD-06', 'STD-09'], null],
                ['A', 'A.6', 'I', true, 'Perencanaan, kecukupan, dan transparansi pengelolaan keuangan operasional, penelitian, serta PkM — SYARAT PERLU', ['STD-08', 'STD-11', 'STD-14'], 'rata_dana_penelitian_per_dtps_per_tahun >= 10000000 && rata_dana_pkm_per_dtps_per_tahun >= 5000000 ? 4 : (rata_dana_penelitian_per_dtps_per_tahun >= 5000000 ? 3 : 2)'],
                ['A', 'A.7', 'I', false, 'Kecukupan kualifikasi, kompetensi, dan pembinaan tenaga kependidikan/pranata laboratorium', ['STD-06'], null],
                ['A', 'A.8', 'I', true, 'Ketersediaan sarana prasarana pembelajaran, studio/lab komunikasi & media, OER, TIK, serta standar K3L/inklusivitas — SYARAT PERLU', ['STD-07'], null],
                ['A', 'A.9', 'P', false, 'Penerimaan mahasiswa baru yang transparan, adil, inklusif, dan layanan kemahasiswaan serta pencegahan PPKS', ['STD-04'], 'rasio_pendaftar_terhadap_maba >= 4 ? 4 : (rasio_pendaftar_terhadap_maba >= 2 ? 3 : 2)'],
                ['A', 'A.10', 'P', false, 'Penegakan integritas akademik, pencegahan plagiarisme, dan tata kelola risiko di tingkat UPPS/PS', ['STD-04'], null],

                // M: Diferensiasi Misi (5)
                ['M', 'M.1', 'I', true, 'Visi Keilmuan PS memuat keunikan/kekhasan ilmu komunikasi (mis. komunikasi digital/pesantren/sosial) selaras VMTS PT — SYARAT PERLU', ['STD-04', 'STD-15'], null],
                ['M', 'M.2', 'P', false, 'Penurunan visi keilmuan ke dalam Tujuan Pendidikan PS (PEO), mata kuliah penciri, dan fokus riset/PkM', ['STD-05', 'STD-15'], null],
                ['M', 'M.3', 'O', false, 'Penetapan dan ketercapaian Indikator Kinerja Tambahan (IKT) yang menunjukkan daya saing nasional/internasional', ['STD-15'], null],
                ['M', 'M.4', 'O', false, 'Keunggulan komparatif lulusan dan kontribusi khas prodi terhadap pembangunan sosial-budaya wilayah/nasional', ['STD-15', 'STD-16'], null],
                ['M', 'M.5', 'O', false, 'Evaluasi berkala diferensiasi misi dan rencana strategis pengembangan prodi jangka menengah/panjang', ['STD-04', 'STD-15'], null],
            ];

            $rubrikBiner = [
                '4' => 'Melampaui SN Dikti secara optimal (mendukung Unggul 5 Tahun).',
                '3' => 'Melampaui SN Dikti (memenuhi kriteria Unggul LAMSPAK).',
                '2' => 'Memenuhi SN Dikti dasar (belum melampaui).',
                '1' => 'Tidak memenuhi standar minimal LAMSPAK.',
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
        });
    }
}
