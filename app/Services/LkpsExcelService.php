<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\KerjaSama;
use App\Models\KeuanganProdi;
use App\Models\PenelitianPkm;
use App\Models\PrestasiMahasiswa;
use App\Models\Prodi;
use App\Models\Publikasi;
use App\Models\RekapMahasiswa;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class LkpsExcelService
{
    public function __construct(private readonly MetrikProdiCalculator $calculator) {}

    /**
     * Menghasilkan berkas Excel LKPS multi-sheet otomatis langsung dari Data Induk Prodi (TS-2..TS).
     */
    public function buatFileLkps(Prodi $prodi, int $tahunTs): string
    {
        $dir = storage_path('app/private/lkps');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $path = $dir . DIRECTORY_SEPARATOR . "LKPS_{$prodi->kode}_TS{$tahunTs}.xlsx";
        $rentang = [$tahunTs - 2, $tahunTs - 1, $tahunTs];
        $metrik = $this->calculator->hitung($prodi, $tahunTs);

        $bold = (new Style())->setFontBold();
        $writer = new Writer();
        $writer->openToFile($path);

        // Sheet 1: Ringkasan Metrik TS
        $sheet1 = $writer->getCurrentSheet();
        $sheet1->setName('Ringkasan_TS');
        $writer->addRow(Row::fromValues(['Variabel Indikator LKPS', 'Nilai'], $bold));
        foreach ($metrik as $k => $v) {
            $writer->addRow(Row::fromValues([(string) $k, is_array($v) ? implode(', ', $v) : $v]));
        }

        // Sheet 2: DTPS & Dosen
        $s2 = $writer->addNewSheetAndMakeItCurrent();
        $s2->setName('DTPS_Dosen');
        $writer->addRow(Row::fromValues(['NIDN', 'Nama', 'Pendidikan', 'Jabatan Akademik', 'Status', 'Serdos', 'Bidang Keahlian', 'EWMP'], $bold));
        foreach (Dosen::where('prodi_id', $prodi->id)->where('aktif', true)->orderBy('nama')->get() as $d) {
            $writer->addRow(Row::fromValues([
                $d->nidn, $d->nama, $d->pendidikan_terakhir->value, $d->jabatan_akademik->getLabel(),
                $d->status_kepegawaian->getLabel(), $d->sertifikat_pendidik ? 'Ya' : 'Tidak',
                $d->bidang_keahlian, $d->ewmp !== null ? (float) $d->ewmp : null,
            ]));
        }

        // Sheet 3: Mahasiswa & Lulusan
        $s3 = $writer->addNewSheetAndMakeItCurrent();
        $s3->setName('Mahasiswa_Lulusan');
        $writer->addRow(Row::fromValues(['Tahun', 'Daya Tampung', 'Pendaftar', 'Maba', 'Aktif', 'Lulusan', 'IPK', 'Masa Studi (th)', 'Lulus Tepat Waktu', 'Waktu Tunggu (bln)', 'Sesuai Bidang (%)'], $bold));
        foreach (RekapMahasiswa::where('prodi_id', $prodi->id)->whereIn('tahun', $rentang)->orderBy('tahun')->get() as $r) {
            $writer->addRow(Row::fromValues([
                $r->tahun, $r->daya_tampung, $r->pendaftar, $r->mahasiswa_baru, $r->mahasiswa_aktif,
                $r->lulusan, $r->ipk_rata_rata !== null ? (float) $r->ipk_rata_rata : null,
                $r->masa_studi_rata_rata !== null ? (float) $r->masa_studi_rata_rata : null,
                $r->lulus_tepat_waktu, $r->waktu_tunggu_bulan !== null ? (float) $r->waktu_tunggu_bulan : null,
                $r->kesesuaian_bidang_persen !== null ? (float) $r->kesesuaian_bidang_persen : null,
            ]));
        }

        // Sheet 4: Publikasi & HKI
        $s4 = $writer->addNewSheetAndMakeItCurrent();
        $s4->setName('Publikasi_HKI');
        $writer->addRow(Row::fromValues(['Tahun', 'Judul', 'Penulis', 'Jenis', 'Penerbit/Jurnal', 'Sitasi', 'Libatkan Mhs'], $bold));
        foreach (Publikasi::where('prodi_id', $prodi->id)->whereIn('tahun', $rentang)->orderByDesc('tahun')->get() as $p) {
            $writer->addRow(Row::fromValues([$p->tahun, $p->judul, $p->penulis, $p->jenis->getLabel(), $p->nama_penerbit_jurnal, $p->jumlah_sitasi, $p->melibatkan_mahasiswa ? 'Ya' : 'Tidak']));
        }

        // Sheet 5: Penelitian & PkM
        $s5 = $writer->addNewSheetAndMakeItCurrent();
        $s5->setName('Penelitian_PkM');
        $writer->addRow(Row::fromValues(['Kategori', 'Tahun', 'Judul', 'Sumber Dana', 'Jumlah Dana (Rp)', 'Mhs Terlibat', 'Integrasi RPS'], $bold));
        foreach (PenelitianPkm::where('prodi_id', $prodi->id)->whereIn('tahun', $rentang)->orderByDesc('tahun')->get() as $t) {
            $writer->addRow(Row::fromValues([$t->kategori->getLabel(), $t->tahun, $t->judul, $t->sumber_dana->getLabel(), $t->jumlah_dana, $t->jumlah_mahasiswa, $t->diintegrasikan_pembelajaran ? 'Ya' : 'Tidak']));
        }

        // Sheet 6: Kerja Sama, Prestasi & Keuangan
        $s6 = $writer->addNewSheetAndMakeItCurrent();
        $s6->setName('KerjaSama_Prestasi');
        $writer->addRow(Row::fromValues(['Tipe', 'Tahun/Mulai', 'Mitra / Kegiatan', 'Tingkat', 'Bidang / Capaian'], $bold));
        foreach (KerjaSama::where('prodi_id', $prodi->id)->get() as $ks) {
            $writer->addRow(Row::fromValues(['Kerja Sama', $ks->tanggal_mulai?->format('Y-m-d'), $ks->mitra, $ks->tingkat->getLabel(), $ks->bidang->getLabel()]));
        }
        foreach (PrestasiMahasiswa::where('prodi_id', $prodi->id)->whereIn('tahun', $rentang)->get() as $pm) {
            $writer->addRow(Row::fromValues(['Prestasi Mhs', $pm->tahun, "{$pm->nama_kegiatan} ({$pm->nama_mahasiswa})", $pm->tingkat->getLabel(), $pm->capaian]));
        }

        // Sheet 7: Keuangan
        $s7 = $writer->addNewSheetAndMakeItCurrent();
        $s7->setName('Keuangan');
        $writer->addRow(Row::fromValues(['Tahun', 'Operasional Pendidikan', 'Penelitian', 'PkM', 'Investasi SDM', 'Investasi Sarpras'], $bold));
        foreach (KeuanganProdi::where('prodi_id', $prodi->id)->whereIn('tahun', $rentang)->orderBy('tahun')->get() as $k) {
            $writer->addRow(Row::fromValues([$k->tahun, $k->dana_operasional_pendidikan, $k->dana_penelitian, $k->dana_pkm, $k->dana_investasi_sdm, $k->dana_investasi_sarpras]));
        }

        $writer->close();

        return $path;
    }
}
