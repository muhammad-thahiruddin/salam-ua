<?php

namespace Database\Seeders;

use App\Enums\JenisSurvei;
use App\Models\PertanyaanSurvei;
use App\Models\Survei;
use Illuminate\Database\Seeder;

/**
 * 7 Template Kuesioner Bawaan Universitas Annuqayah (siap pakai & dapat diubah LPM).
 */
class SurveiTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = (int) now()->year;

        $daftar = [
            [
                'slug' => "edom-{$tahun}-ganjil",
                'judul' => "Evaluasi Dosen oleh Mahasiswa (EDOM) {$tahun}",
                'jenis' => JenisSurvei::Edom,
                'semester' => 'Ganjil',
                'wajib_siakad' => true,
                'deskripsi' => 'Survei anonim evaluasi proses pembelajaran dosen. Wajib diisi mahasiswa sebagai syarat melihat KHS di SIAKAD.',
                'pertanyaan' => [
                    ['EDOM-1', 'Perencanaan', 'Dosen menyampaikan RPS, kontrak kuliah, dan CPL dengan jelas di awal perkuliahan.', 'likert_4'],
                    ['EDOM-2', 'Pelaksanaan', 'Pembelajaran berlangsung interaktif (diskusi/proyek/kasus) dan sesuai jadwal.', 'likert_4'],
                    ['EDOM-3', 'Penguasaan Materi', 'Dosen menguasai materi mutakhir serta mengintegrasikan hasil riset/PkM.', 'likert_4'],
                    ['EDOM-4', 'Penilaian', 'Sistem penilaian objektif, transparan, dan disertai umpan balik konstruktif.', 'likert_4'],
                    ['EDOM-5', 'Saran', 'Saran perbaikan untuk mata kuliah/dosen (opsional).', 'isian'],
                ],
            ],
            [
                'slug' => "kepuasan-mahasiswa-{$tahun}",
                'judul' => "Survei Kepuasan Layanan Mahasiswa {$tahun}",
                'jenis' => JenisSurvei::KepuasanMahasiswa,
                'semester' => 'Tahunan',
                'wajib_siakad' => true,
                'deskripsi' => 'Mengukur kepuasan mahasiswa terhadap layanan akademik, kemahasiswaan, bimbingan konseling, sarpras, dan TIK.',
                'pertanyaan' => [
                    ['KM-1', 'Akademik', 'Kecepatan dan kejelasan layanan administrasi akademik & prodi.', 'likert_4'],
                    ['KM-2', 'Sarpras', 'Kenyamanan ruang kuliah, laboratorium, perpustakaan, dan fasilitas inklusi.', 'likert_4'],
                    ['KM-3', 'Kemahasiswaan', 'Ketersediaan layanan minat bakat, beasiswa, bimbingan konseling, dan karir.', 'likert_4'],
                    ['KM-4', 'Keamanan & PPKS', 'Lingkungan kampus aman, nyaman, serta bebas perundungan dan diskriminasi.', 'likert_4'],
                ],
            ],
            [
                'slug' => "pemahaman-vmts-{$tahun}",
                'judul' => "Survei Pemahaman Visi, Misi, Tujuan & Sasaran (VMTS) {$tahun}",
                'jenis' => JenisSurvei::PemahamanVmts,
                'semester' => 'Tahunan',
                'wajib_siakad' => false,
                'deskripsi' => 'Mengukur tingkat pemahaman sivitas akademika terhadap VMTS Universitas, Fakultas, dan Visi Keilmuan Prodi.',
                'pertanyaan' => [
                    ['VMTS-1', 'Sosialisasi', 'Media sosialisasi VMTS mudah diakses dan dipahami.', 'likert_4'],
                    ['VMTS-2', 'Pemahaman', 'Saya memahami Visi, Misi, Tujuan, dan Visi Keilmuan Program Studi.', 'likert_4'],
                    ['VMTS-3', 'Implementasi', 'Kegiatan akademik dan non-akademik mencerminkan nilai-nilai VMTS kampus.', 'likert_4'],
                ],
            ],
            [
                'slug' => "kepuasan-dosen-tendik-{$tahun}",
                'judul' => "Survei Kepuasan Dosen & Tenaga Kependidikan {$tahun}",
                'jenis' => JenisSurvei::KepuasanDosenTendik,
                'semester' => 'Tahunan',
                'wajib_siakad' => false,
                'deskripsi' => 'Mengukur kepuasan SDM terhadap tata kelola, pengembangan kompetensi, kesejahteraan, dan sarpras kerja.',
                'pertanyaan' => [
                    ['SDM-1', 'Tata Kelola', 'Tata pamong dan pembagian tugas berjalan transparan, adil, dan akuntabel.', 'likert_4'],
                    ['SDM-2', 'Pengembangan', 'Dukungan studi lanjut, pelatihan, penelitian, dan PkM memadai.', 'likert_4'],
                    ['SDM-3', 'Sarpras Kerja', 'Ketersediaan ruang kerja, laboratorium, dan sistem TIK mendukung kinerja.', 'likert_4'],
                ],
            ],
            [
                'slug' => "tracer-study-alumni-{$tahun}",
                'judul' => "Tracer Study Alumni Universitas Annuqayah {$tahun}",
                'jenis' => JenisSurvei::TracerStudy,
                'semester' => 'Tahunan',
                'wajib_siakad' => false,
                'deskripsi' => 'Pelacakan lulusan selaras indikator Kemendiktisaintek (waktu tunggu, kesesuaian bidang kerja, kesiapan karir).',
                'pertanyaan' => [
                    ['TR_WAKTU_TUNGGU', 'Serapan Kerja', 'Berapa bulan waktu tunggu Anda mendapatkan pekerjaan/usaha pertama setelah lulus? (isi angka bulan, contoh: 3)', 'angka'],
                    ['TR_KESESUAIAN', 'Relevansi', 'Seberapa erat kesesuaian bidang pekerjaan/usaha Anda dengan bidang keilmuan prodi? (1=Tidak Sesuai, 4=Sangat Sesuai)', 'likert_4'],
                    ['TR_KOMPETENSI', 'CPL', 'Kurikulum dan pengalaman belajar di prodi membekali kompetensi yang dibutuhkan dunia kerja.', 'likert_4'],
                    ['TR_SARAN', 'Masukan Kurikulum', 'Saran perbaikan kurikulum dan keterampilan lulusan untuk prodi.', 'isian'],
                ],
            ],
            [
                'slug' => "kepuasan-pengguna-lulusan-{$tahun}",
                'judul' => "Survei Kepuasan Pengguna Lulusan (DUDIKA / Instansi) {$tahun}",
                'jenis' => JenisSurvei::KepuasanPenggunaLulusan,
                'semester' => 'Tahunan',
                'wajib_siakad' => false,
                'deskripsi' => 'Evaluasi kinerja lulusan Universitas Annuqayah oleh atasan langsung / instansi pengguna.',
                'pertanyaan' => [
                    ['PL-1', 'Etika', 'Integritas, etika profesional, dan akhlak lulusan di tempat kerja.', 'likert_4'],
                    ['PL-2', 'Keahlian Bidang', 'Penguasaan kompetensi keilmuan dan teknologi informasi sesuai bidang kerja.', 'likert_4'],
                    ['PL-3', 'Kerja Tim & Komunikasi', 'Kemampuan bekerja sama dalam tim, kepemimpinan, dan komunikasi.', 'likert_4'],
                    ['PL-4', 'Pengembangan Diri', 'Kemandirian dan kecepatan adaptasi lulusan terhadap tantangan baru.', 'likert_4'],
                ],
            ],
            [
                'slug' => "kepuasan-mitra-{$tahun}",
                'judul' => "Survei Kepuasan Mitra Kerja Sama {$tahun}",
                'jenis' => JenisSurvei::KepuasanMitra,
                'semester' => 'Tahunan',
                'wajib_siakad' => false,
                'deskripsi' => 'Evaluasi efektivitas, kebermanfaatan, dan keberlanjutan kerja sama Tridharma dengan mitra.',
                'pertanyaan' => [
                    ['MTR-1', 'Komunikasi', 'Kemudahan koordinasi dan responsivitas tim Universitas Annuqayah.', 'likert_4'],
                    ['MTR-2', 'Manfaat', 'Program kerja sama memberikan manfaat nyata bagi kedua belah pihak.', 'likert_4'],
                    ['MTR-3', 'Keberlanjutan', 'Kesediaan instansi mitra untuk melanjutkan atau memperluas kerja sama.', 'likert_4'],
                ],
            ],
        ];

        foreach ($daftar as $item) {
            $survei = Survei::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'judul' => $item['judul'],
                    'jenis' => $item['jenis'],
                    'tahun' => $tahun,
                    'semester' => $item['semester'],
                    'wajib_siakad' => $item['wajib_siakad'],
                    'ambang_anonimitas' => 5,
                    'ambang_ptk' => 3.00,
                    'aktif' => true,
                    'deskripsi' => $item['deskripsi'],
                ]
            );

            foreach ($item['pertanyaan'] as $idx => $q) {
                [$kode, $dimensi, $teks, $tipe] = $q;
                PertanyaanSurvei::updateOrCreate(
                    ['survei_id' => $survei->id, 'kode' => $kode],
                    [
                        'urutan' => $idx + 1,
                        'dimensi' => $dimensi,
                        'teks' => $teks,
                        'tipe' => $tipe,
                        'wajib' => $tipe !== 'isian',
                    ]
                );
            }
        }
    }
}
