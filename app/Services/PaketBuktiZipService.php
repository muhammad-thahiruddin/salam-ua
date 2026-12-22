<?php

namespace App\Services;

use App\Enums\StatusValidasiBukti;
use App\Enums\TipePenyimpananBukti;
use App\Models\DokumenBukti;
use App\Models\PengajuanAkreditasi;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class PaketBuktiZipService
{
    /**
     * Menyusun paket bukti terverifikasi berindeks (ZIP) tersusun per Kriteria/Butir LAM
     * sebagai cadangan bila asesor atau sistem LAM meminta unggahan berkas fisik.
     */
    public function buatPaketZip(PengajuanAkreditasi $pengajuan): string
    {
        $pengajuan->loadMissing([
            'prodi.unit',
            'lembagaAkreditasi',
            'versiInstrumen.kriteria.butir.standarSpmi',
            'snapshotData',
        ]);

        $dir = storage_path('app/private/paket-akreditasi');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $zipPath = $dir . DIRECTORY_SEPARATOR . "Paket_Bukti_{$pengajuan->kode}.zip";
        if (is_file($zipPath)) {
            unlink($zipPath);
        }

        $buktiTerverifikasi = $pengajuan->prodi
            ? DokumenBukti::berlakuUntukProdi($pengajuan->prodi)
                ->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)
                ->with(['versiAktif', 'standarSpmi', 'tagButir'])
                ->get()
            : DokumenBukti::where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)
                ->with(['versiAktif', 'standarSpmi', 'tagButir'])
                ->get();

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat arsip ZIP paket bukti.');
        }

        $indeksBaris = [];

        foreach ($pengajuan->versiInstrumen->kriteria as $kriteria) {
            $folderKrit = Str::slug("{$kriteria->kode}_{$kriteria->nama}", '_');
            foreach ($kriteria->butir as $butir) {
                $stdIds = $butir->standarSpmi->pluck('id')->all();

                $cocok = $buktiTerverifikasi->filter(function (DokumenBukti $b) use ($butir, $pengajuan, $stdIds): bool {
                    $viaTag = $b->tagButir->contains(fn ($t) => (int) $t->lembaga_akreditasi_id === (int) $pengajuan->lembaga_akreditasi_id && strcasecmp($t->kode_butir, $butir->kode) === 0);
                    $viaSpmi = $stdIds !== [] && $b->standarSpmi->whereIn('id', $stdIds)->isNotEmpty();

                    return $viaTag || $viaSpmi;
                });

                foreach ($cocok as $b) {
                    $v = $b->versiAktif;
                    $tautan = 'Tidak ada berkas';

                    if ($v && $v->tipe_penyimpanan === TipePenyimpananBukti::Upload && $v->path_file && Storage::disk('local')->exists($v->path_file)) {
                        $ext = pathinfo($v->path_file, PATHINFO_EXTENSION) ?: 'pdf';
                        $entryName = "{$folderKrit}/" . Str::slug($butir->kode, '_') . "_{$b->kode_bukti}.{$ext}";
                        $zip->addFile(Storage::disk('local')->path($v->path_file), $entryName);
                        $tautan = $entryName;
                    } elseif ($v && $v->url_eksternal) {
                        $tautan = $v->url_eksternal;
                    }

                    $indeksBaris[] = [
                        'kriteria' => "{$kriteria->kode} — {$kriteria->nama}",
                        'butir' => $butir->kode,
                        'kode_bukti' => $b->kode_bukti,
                        'judul' => $b->judul,
                        'tautan' => $tautan,
                    ];
                }
            }
        }

        $html = view('pdf.indeks-paket-bukti', [
            'pengajuan' => $pengajuan,
            'indeksBaris' => $indeksBaris,
        ])->render();

        $zip->addFromString('00_DAFTAR_ISI.html', $html);
        $zip->close();

        return $zipPath;
    }
}
