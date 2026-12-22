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
 * Seeder Instrumen IAPS Program Sarjana LAMGAMA (Lembaga Akreditasi Mandiri Keagamaan — PSRIA).
 * Digunakan Prodi: Tasawuf dan Psikoterapi (TP), Ilmu Al-Qur'an dan Tafsir (IAT) — Fakultas Ushuluddin.
 * Total: 9 Kriteria PSRIA, 48 Indikator, Bobot 400.00, 10 Syarat Perlu Unggul
 * (memuat kekhasan integrasi keilmuan Islam, moderasi beragama, kajian turats & OBE).
 */
class LamgamaInstrumenSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $lamgama = LembagaAkreditasi::where('kode', 'LAMGAMA')->firstOrFail();
            $standarMap = StandarSpmi::pluck('id', 'kode')->all();

            $versi = VersiInstrumen::updateOrCreate(
                ['kode' => 'LAMGAMA-IAPS-1.0-S1'],
                [
                    'lembaga_akreditasi_id' => $lamgama->id,
                    'nama' => 'IAPS LAMGAMA — Program Sarjana Rumpun Ilmu Agama (9 Kriteria, 48 Indikator)',
                    'jenjang' => 'S1',
                    'versi' => '1.0',
                    'tipe_skoring' => TipeSkoring::Berbobot400,
                    'skala_maks' => 400.00,
                    'aktif' => true,
                    'berlaku_mulai' => '2026-01-01',
                    'keterangan' => 'Instrumen Program Studi Rumpun Ilmu Agama (PSRIA) LAMGAMA berbasis 9 Kriteria & berdampak (impactful): OBE, integrasi keilmuan Islam-sains, moderasi beragama, pemberdayaan masyarakat/pesantren (48 Indikator, skala 400). Dapat disinkronkan via Impor Excel Instrumen.',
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
                ['K1', 1, 'Kriteria 1: VMTS & Kekhasan Keilmuan Keagamaan'],
                ['K2', 2, 'Kriteria 2: Tata Pamong, Tata Kelola, SPMI & Kerja Sama'],
                ['K3', 3, 'Kriteria 3: Mahasiswa & Layanan Kemahasiswaan'],
                ['K4', 4, 'Kriteria 4: Sumber Daya Manusia (DTPS & Tendik)'],
                ['K5', 5, 'Kriteria 5: Keuangan, Sarana, dan Prasarana Keagamaan'],
                ['K6', 6, 'Kriteria 6: Pendidikan (OBE, Integrasi Keilmuan & Moderasi Beragama)'],
                ['K7', 7, 'Kriteria 7: Penelitian Rumpun Ilmu Agama'],
                ['K8', 8, 'Kriteria 8: Pengabdian kepada Masyarakat & Pesantren'],
                ['K9', 9, 'Kriteria 9: Luaran dan Capaian Tridharma Berdampak'],
            ];

            $kritModels = [];
            foreach ($kritDefs as [$kode, $urutan, $nama]) {
                $kritModels[$kode] = KriteriaInstrumen::updateOrCreate(
                    ['versi_instrumen_id' => $versi->id, 'kode' => $kode],
                    ['urutan' => $urutan, 'nama' => $nama]
                );
            }

            // Total bobot = 26 + 42 + 28 + 54 + 30 + 72 + 34 + 34 + 80 = 400.00 (48 indikator)
            $indikator = [
                // K1: VMTS & Kekhasan Keagamaan (26)
                ['K1', 'GM-1.1', 'I', 8.00, true, 'Visi Keilmuan PS Keagamaan yang khas, integratif, berwawasan moderasi beragama & selaras VMTS PT — SYARAT PERLU', ['STD-04', 'STD-15'], null],
                ['K1', 'GM-1.2', 'P', 6.00, false, 'Keterlibatan ulama, pesantren, asosiasi prodi (AIAT/PTPI), alumni & pemangku kepentingan dalam penyusunan VMTS', ['STD-04'], null],
                ['K1', 'GM-1.3', 'P', 6.00, false, 'Sosialisasi, tingkat pemahaman, dan penerjemahan VMTS ke dalam rencana operasional Tridharma', ['STD-04'], null],
                ['K1', 'GM-1.4', 'O', 6.00, false, 'Evaluasi berkala ketercapaian VMTS dan dampaknya terhadap penguatan karakter keislaman sivitas', ['STD-04', 'STD-15'], null],

                // K2: Tata Pamong, Tata Kelola & Kerja Sama (42)
                ['K2', 'GM-2.1', 'I', 8.00, false, 'Kelengkapan struktur tata pamong UPPS/PS dan penerapan prinsip kredibel, transparan, akuntabel, bertanggung jawab & adil', ['STD-04'], null],
                ['K2', 'GM-2.2', 'P', 8.00, false, 'Kepemimpinan transformasional, penegakan kode etik akademik/keislaman, dan manajemen risiko UPPS', ['STD-04'], null],
                ['K2', 'GM-2.3', 'P', 12.00, true, 'Pelaksanaan SPMI (siklus PPEPP), Audit Mutu Internal (AMI), RTM, dan penyelesaian PTK secara konsisten — SYARAT PERLU', ['STD-04'], null],
                ['K2', 'GM-2.4', 'O', 8.00, false, 'Jejaring kerja sama Tridharma dengan pesantren, lembaga keagamaan, PTKI/PTU nasional & internasional', ['STD-02', 'STD-10', 'STD-13'], 'kerja_sama_internasional >= 2 ? 4 : (kerja_sama_nasional >= 6 ? 3 : 2)'],
                ['K2', 'GM-2.5', 'O', 6.00, false, 'Survei kepuasan pemangku kepentingan, analisis hasil, publikasi transparan, dan tindak lanjut', ['STD-04'], null],

                // K3: Mahasiswa (28)
                ['K3', 'GM-3.1', 'P', 8.00, false, 'Sistem penerimaan mahasiswa baru yang transparan, afirmatif, inklusif & rasio keketatan peminat', ['STD-04'], 'rasio_pendaftar_terhadap_maba >= 4 ? 4 : (rasio_pendaftar_terhadap_maba >= 2 ? 3 : 2)'],
                ['K3', 'GM-3.2', 'P', 6.00, false, 'Layanan pembinaan kemahasiswaan (penalaran, tahfidz/kajian kitab, konseling, minat bakat, kewirausahaan)', ['STD-04'], null],
                ['K3', 'GM-3.3', 'P', 6.00, false, 'Kebijakan & aksi pencegahan kekerasan seksual, perundungan, dan intoleransi di lingkungan kampus (PPKS)', ['STD-04'], null],
                ['K3', 'GM-3.4', 'O', 8.00, false, 'Aksesibilitas, pembinaan bahasa Arab/Inggris, dan tingkat kepuasan mahasiswa terhadap layanan prodi', ['STD-04'], null],

                // K4: SDM (54)
                ['K4', 'GM-4.1', 'I', 10.00, false, 'Kecukupan jumlah DTPS yang linear dengan rumpun ilmu agama (Tasawuf-Psikoterapi / Ilmu Al-Qur\'an & Tafsir)', ['STD-06'], 'jumlah_dtps >= 12 ? 4 : (jumlah_dtps >= 6 ? 3 : 2)'],
                ['K4', 'GM-4.2', 'I', 12.00, true, 'Kualifikasi akademik Doktor (S3) DTPS sesuai bidang keahlian keagamaan — SYARAT PERLU', ['STD-06'], 'persen_dtps_doktor >= 40 ? 4 : (jumlah_dtps_doktor >= 2 ? 3 : 2)'],
                ['K4', 'GM-4.3', 'I', 10.00, true, 'Proporsi jabatan akademik DTPS minimal Lektor, Lektor Kepala, dan Guru Besar — SYARAT PERLU', ['STD-06'], 'persen_dtps_min_lektor >= 60 ? 4 : (persen_dtps_min_lektor >= 40 ? 3 : 2)'],
                ['K4', 'GM-4.4', 'P', 8.00, false, 'Rasio mahasiswa terhadap DTPS dan pemerataan beban kerja EWMP ideal (12–16 SKS)', ['STD-06'], 'rasio_mhs_per_dtps > 0 && rasio_mhs_per_dtps <= 35 && ewmp_rata_rata >= 12 && ewmp_rata_rata <= 16 ? 4 : 3'],
                ['K4', 'GM-4.5', 'O', 8.00, false, 'Rekognisi kepakaran DTPS (narasumber nasional/internasional, reviewer jurnal, dai/konselor tersertifikasi, pembina pesantren)', ['STD-06', 'STD-09'], null],
                ['K4', 'GM-4.6', 'I', 6.00, false, 'Kecukupan, kualifikasi, sertifikasi kompetensi, dan pembinaan tenaga kependidikan/laboran/pustakawan', ['STD-06'], null],

                // K5: Keuangan & Sarpras (30)
                ['K5', 'GM-5.1', 'I', 8.00, false, 'Perencanaan dan realisasi biaya operasional pendidikan per mahasiswa yang transparan dan berkelanjutan', ['STD-08'], 'dana_operasional_per_mhs_ts >= 15000000 ? 4 : (dana_operasional_per_mhs_ts >= 8000000 ? 3 : 2)'],
                ['K5', 'GM-5.2', 'I', 8.00, false, 'Rata-rata dana penelitian dan PkM per DTPS per tahun dalam 3 tahun terakhir', ['STD-11', 'STD-14'], 'rata_dana_penelitian_per_dtps_per_tahun >= 10000000 && rata_dana_pkm_per_dtps_per_tahun >= 5000000 ? 4 : (rata_dana_penelitian_per_dtps_per_tahun >= 5000000 ? 3 : 2)'],
                ['K5', 'GM-5.3', 'I', 8.00, false, 'Ketersediaan & mutu laboratorium khas (Lab Psikoterapi/Konseling Islam, Lab Tafsir/Qiraat, Perpustakaan Kitab Turats & Digital)', ['STD-07'], null],
                ['K5', 'GM-5.4', 'I', 6.00, false, 'Kecukupan TIK/LMS, aksesibilitas ruang belajar, standar K3L, dan fasilitas ramah difabel', ['STD-07'], null],

                // K6: Pendidikan (72)
                ['K6', 'GM-6.1', 'I', 12.00, true, 'Kurikulum berbasis OBE mengintegrasikan keilmuan agama, sains/psikologi modern, KKNI & profil lulusan — SYARAT PERLU', ['STD-05', 'STD-15'], null],
                ['K6', 'GM-6.2', 'P', 10.00, true, 'Integrasi nilai-nilai Moderasi Beragama dan wawasan kebangsaan secara eksplisit dalam MK, RPS & bahan ajar — SYARAT PERLU', ['STD-02', 'STD-05', 'STD-15'], null],
                ['K6', 'GM-6.3', 'P', 10.00, false, 'Pelaksanaan pembelajaran interaktif, praktikum/PPL konseling atau tafsir, MBKM, dan keterlaksanaan RPS', ['STD-02'], null],
                ['K6', 'GM-6.4', 'O', 10.00, true, 'Mekanisme formal pengukuran ketercapaian CPL berbasis OBE secara valid, objektif & ditindaklanjuti — SYARAT PERLU', ['STD-01', 'STD-03'], null],
                ['K6', 'GM-6.5', 'P', 8.00, false, 'Integrasi hasil penelitian dan PkM DTPS ke dalam mata kuliah inti program studi', ['STD-02'], 'jumlah_integrasi_pembelajaran_3th >= 4 ? 4 : (jumlah_integrasi_pembelajaran_3th >= 2 ? 3 : 2)'],
                ['K6', 'GM-6.6', 'P', 8.00, false, 'Pengembangan suasana akademik ilmiah & tradisi kajian kitab turats / bahtsul masail / seminar keislaman berkala', ['STD-02', 'STD-16'], null],
                ['K6', 'GM-6.7', 'P', 8.00, false, 'Pembimbingan tugas akhir/skripsi yang terstruktur, anti-plagiarisme, dan selesai tepat waktu', ['STD-02', 'STD-16'], null],
                ['K6', 'GM-6.8', 'P', 6.00, false, 'Evaluasi dan pemutakhiran kurikulum berkala bersama pengguna lulusan dan asosiasi prodi keagamaan', ['STD-05'], null],

                // K7: Penelitian (34)
                ['K7', 'GM-7.1', 'I', 8.00, false, 'Peta jalan penelitian keagamaan yang kontekstual dengan problem kemasyarakatan dan integrasi ilmu', ['STD-10'], null],
                ['K7', 'GM-7.2', 'O', 10.00, false, 'Produktivitas penelitian DTPS dari sumber dana PT, Kemenag/Kemendiktisaintek, dan mitra luar negeri (3 th)', ['STD-10', 'STD-11'], 'jumlah_penelitian_3th >= 6 ? 4 : (jumlah_penelitian_3th >= 3 ? 3 : 2)'],
                ['K7', 'GM-7.3', 'P', 8.00, false, 'Pelibatan mahasiswa dalam penelitian DTPS dan kesesuaian tema penelitian dengan skripsi mahasiswa', ['STD-10'], 'persen_penelitian_libatkan_mhs >= 50 ? 4 : (persen_penelitian_libatkan_mhs >= 25 ? 3 : 2)'],
                ['K7', 'GM-7.4', 'O', 8.00, false, 'Kolaborasi riset keagamaan antar-PT, lembaga keislaman, atau peneliti internasional', ['STD-10'], null],

                // K8: PkM (34)
                ['K8', 'GM-8.1', 'I', 8.00, false, 'Peta jalan PkM berbasis pemberdayaan masyarakat, pesantren, dan layanan konseling/literasi Al-Qur\'an', ['STD-13'], null],
                ['K8', 'GM-8.2', 'O', 10.00, false, 'Produktivitas kegiatan PkM DTPS dalam 3 tahun terakhir', ['STD-13', 'STD-14'], 'jumlah_pkm_3th >= 4 ? 4 : (jumlah_pkm_3th >= 2 ? 3 : 2)'],
                ['K8', 'GM-8.3', 'P', 8.00, false, 'Pelibatan mahasiswa dalam kegiatan PkM dan KKN tematik berbasis moderasi & pemberdayaan umat', ['STD-13'], 'persen_pkm_libatkan_mhs >= 50 ? 4 : (persen_pkm_libatkan_mhs >= 25 ? 3 : 2)'],
                ['K8', 'GM-8.4', 'O', 8.00, false, 'Dampak nyata kegiatan PkM terhadap harmoni sosial, kesehatan mental spiritual, dan pemberdayaan masyarakat', ['STD-12'], null],

                // K9: Luaran dan Capaian Tridharma (80)
                ['K9', 'GM-9.1', 'O', 8.00, false, 'Indeks Prestasi Kumulatif (IPK) rata-rata lulusan dalam 3 tahun terakhir', ['STD-01'], 'ipk_rata_rata_3th >= 3.25 ? 4 : (ipk_rata_rata_3th >= 2.75 ? 3 : 2)'],
                ['K9', 'GM-9.2', 'O', 8.00, false, 'Rata-rata masa studi lulusan dalam 3 tahun terakhir', ['STD-01'], 'masa_studi_rata_rata_3th > 0 && masa_studi_rata_rata_3th <= 4.5 ? 4 : (masa_studi_rata_rata_3th <= 5.0 ? 3 : 2)'],
                ['K9', 'GM-9.3', 'O', 8.00, false, 'Persentase kelulusan tepat waktu dan keberhasilan studi mahasiswa', ['STD-01'], 'persen_lulus_tepat_waktu >= 50 ? 4 : (persen_lulus_tepat_waktu >= 35 ? 3 : 2)'],
                ['K9', 'GM-9.4', 'O', 8.00, false, 'Prestasi akademik/non-akademik mahasiswa (MTQ, MQK, karya tulis ilmiah, debat) tingkat nasional/internasional', ['STD-01'], 'prestasi_internasional_3th >= 1 ? 4 : (prestasi_nasional_3th >= 2 ? 3 : 2)'],
                ['K9', 'GM-9.5', 'O', 10.00, true, 'Waktu tunggu lulusan mendapatkan pekerjaan / pengabdian profesi pertama (<= 6 bulan) — SYARAT PERLU', ['STD-01'], 'waktu_tunggu_rata_rata_bulan > 0 && waktu_tunggu_rata_rata_bulan <= 6 ? 4 : (waktu_tunggu_rata_rata_bulan <= 12 ? 3 : 2)'],
                ['K9', 'GM-9.6', 'O', 10.00, true, 'Kesesuaian bidang kerja / peran sosial keagamaan lulusan dengan profil prodi (>= 60%) — SYARAT PERLU', ['STD-01'], 'kesesuaian_bidang_rata_rata_persen >= 60 ? 4 : (kesesuaian_bidang_rata_rata_persen >= 45 ? 3 : 2)'],
                ['K9', 'GM-9.7', 'O', 12.00, true, 'Publikasi karya ilmiah DTPS & mahasiswa pada jurnal terakreditasi Sinta / internasional (3 th) — SYARAT PERLU', ['STD-09'], 'persen_dtps_publikasi_min_sinta4_3th >= 30 ? 4 : (persen_dtps_publikasi_min_sinta4_3th >= 20 ? 3 : 2)'],
                ['K9', 'GM-9.8', 'O', 8.00, false, 'Sitasi artikel ilmiah serta luaran buku/kitab kajian, modul psikoterapi/tafsir, dan HKI (3 th)', ['STD-09', 'STD-12'], 'total_hki_buku_produk_3th >= 3 || total_sitasi_3th >= 15 ? 4 : (total_hki_buku_produk_3th >= 1 ? 3 : 2)'],
                ['K9', 'GM-9.9', 'O', 8.00, false, 'Pelaksanaan Tracer Study berkala dan tingkat kepuasan pengguna lulusan di masyarakat/lembaga', ['STD-01', 'STD-04'], null],
            ];

            $rubrik = [
                '4' => 'Sangat baik: melampaui SN Dikti, berwawasan moderasi & berdampak luas dengan bukti sahih.',
                '3' => 'Baik: memenuhi dan melampaui standar dasar PSRIA dengan bukti lengkap.',
                '2' => 'Cukup: memenuhi standar minimal, perlu penguatan bukti dan dampak.',
                '1' => 'Kurang: belum memenuhi standar minimal LAMGAMA.',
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
