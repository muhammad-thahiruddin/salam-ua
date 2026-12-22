<?php

namespace App\Services;

use App\Enums\DomainImpor;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class ExcelTemplateService
{
    /**
     * Definisi kolom dan baris contoh untuk setiap domain impor Excel.
     *
     * @return array{headers: list<string>, contoh: list<scalar|null>}
     */
    public function definisi(DomainImpor $domain): array
    {
        return match ($domain) {
            DomainImpor::Dosen => [
                'headers' => ['kode_prodi', 'nidn', 'nama', 'pendidikan_terakhir', 'jabatan_akademik', 'status_kepegawaian', 'sertifikat_pendidik', 'sertifikat_profesi', 'bidang_keahlian', 'ewmp', 'aktif'],
                'contoh' => ['TI', '0712038901', 'Ahmad Fauzi, M.Kom.', 'S2', 'lektor', 'dtps', 'ya', 'tidak', 'Rekayasa Perangkat Lunak', 12.5, 'ya'],
            ],
            DomainImpor::RekapMahasiswa => [
                'headers' => ['kode_prodi', 'tahun', 'daya_tampung', 'pendaftar', 'lulus_seleksi', 'mahasiswa_baru', 'mahasiswa_aktif', 'mahasiswa_asing', 'lulusan', 'ipk_rata_rata', 'masa_studi_rata_rata', 'lulus_tepat_waktu', 'waktu_tunggu_bulan', 'kesesuaian_bidang_persen'],
                'contoh' => ['TI', 2026, 60, 110, 58, 52, 185, 0, 38, 3.48, 4.10, 30, 3.2, 84.5],
            ],
            DomainImpor::Publikasi => [
                'headers' => ['kode_prodi', 'nidn_dosen', 'tahun', 'judul', 'penulis', 'jenis', 'nama_penerbit_jurnal', 'jumlah_sitasi', 'melibatkan_mahasiswa', 'url_doi'],
                'contoh' => ['TI', '0712038901', 2026, 'Optimasi Sistem Informasi Mutu Berbasis Web', 'Ahmad Fauzi, Siti Aminah', 'jurnal_sinta_3_4', 'Jurnal Teknologi Informasi', 4, 'ya', 'https://doi.org/10.1234/contoh'],
            ],
            DomainImpor::PenelitianPkm => [
                'headers' => ['kode_prodi', 'nidn_ketua', 'kategori', 'tahun', 'judul', 'sumber_dana', 'jumlah_dana', 'melibatkan_mahasiswa', 'jumlah_mahasiswa', 'diintegrasikan_pembelajaran', 'luaran'],
                'contoh' => ['TI', '0712038901', 'penelitian', 2026, 'Pengembangan Platform Smart Pesantren', 'pemerintah', 45000000, 'ya', 3, 'ya', 'Artikel Sinta 3 & HKI'],
            ],
            DomainImpor::KerjaSama => [
                'headers' => ['kode_prodi', 'mitra', 'tingkat', 'bidang', 'jenis_dokumen', 'nomor_dokumen', 'tanggal_mulai', 'tanggal_berakhir', 'manfaat_implementasi'],
                'contoh' => ['TI', 'PT Digital Nusantara', 'nasional', 'pendidikan', 'MoA', '015/FTTD-UA/2026', '2026-01-15', '2029-01-15', 'Magang MBKM dan dosen praktisi'],
            ],
            DomainImpor::PrestasiMahasiswa => [
                'headers' => ['kode_prodi', 'tahun', 'nama_kegiatan', 'nama_mahasiswa', 'kategori', 'tingkat', 'capaian'],
                'contoh' => ['TI', 2026, 'GEMASTIK Pengembangan Perangkat Lunak', 'Budi Santoso', 'akademik', 'nasional', 'Finalis Nasional'],
            ],
            DomainImpor::KeuanganProdi => [
                'headers' => ['kode_prodi', 'tahun', 'dana_operasional_pendidikan', 'dana_penelitian', 'dana_pkm', 'dana_investasi_sdm', 'dana_investasi_sarpras'],
                'contoh' => ['TI', 2026, 650000000, 95000000, 35000000, 45000000, 120000000],
            ],
        };
    }

    /**
     * Membuat file template .xlsx di storage sementara dan mengembalikan path lengkapnya.
     */
    public function buatFileTemplate(DomainImpor $domain): string
    {
        $dir = storage_path('app/private/templates');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $path = $dir . DIRECTORY_SEPARATOR . "template_{$domain->value}.xlsx";
        $def = $this->definisi($domain);

        $headerStyle = (new Style())->setFontBold();

        $writer = new Writer();
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($def['headers'], $headerStyle));
        $writer->addRow(Row::fromValues($def['contoh']));
        $writer->close();

        return $path;
    }
}
