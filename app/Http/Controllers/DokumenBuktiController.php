<?php

namespace App\Http\Controllers;

use App\Enums\CakupanBukti;
use App\Enums\TipePenyimpananBukti;
use App\Models\DokumenBukti;
use App\Models\SesiPenilaian;
use App\Models\User;
use App\Models\VersiBukti;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DokumenBuktiController extends Controller
{
    /**
     * Pratinjau (inline) atau unduh berkas privat Bank Bukti untuk pengguna terautentikasi
     * sesuai kewenangan peran & cakupan unit/prodi.
     */
    public function berkas(Request $request, DokumenBukti $bukti): BinaryFileResponse | RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user && $this->bolehMengakses($user, $bukti), 403, 'Anda tidak memiliki izin melihat berkas bukti ini.');

        $versiId = $request->integer('versi');
        $versi = $versiId > 0
            ? VersiBukti::where('dokumen_bukti_id', $bukti->id)->find($versiId)
            : $bukti->versiAktif()->first();

        abort_unless($versi !== null, 404, 'Dokumen ini belum memiliki berkas atau tautan aktif.');

        if ($versi->tipe_penyimpanan === TipePenyimpananBukti::GoogleDrive) {
            abort_unless(filled($versi->url_eksternal), 404, 'Tautan Google Drive belum diisi.');

            return redirect()->away($versi->url_eksternal);
        }

        abort_unless(filled($versi->path_file) && Storage::disk('local')->exists($versi->path_file), 404, 'Berkas fisik tidak ditemukan di penyimpanan privat.');

        $fullPath = Storage::disk('local')->path($versi->path_file);
        $ext = pathinfo($versi->path_file, PATHINFO_EXTENSION) ?: 'pdf';
        $namaUnduh = "{$bukti->kode_bukti}_v{$versi->nomor_versi}.{$ext}";

        if ($request->boolean('download')) {
            return response()->download($fullPath, $namaUnduh);
        }

        return response()->file($fullPath, [
            'Content-Disposition' => 'inline; filename="' . $namaUnduh . '"',
        ]);
    }

    protected function bolehMengakses(User $user, DokumenBukti $bukti): bool
    {
        if ($user->hasAnyRole(['super_admin', 'lpm', 'pimpinan_univ'])) {
            return true;
        }

        if ($bukti->diunggah_oleh !== null && (int) $bukti->diunggah_oleh === (int) $user->id) {
            return true;
        }

        if ($bukti->cakupan === CakupanBukti::Universitas) {
            return true;
        }

        if ($user->hasAnyRole(['auditor', 'asesor_internal'])) {
            $sesiDitugaskan = SesiPenilaian::whereHas('penilai', fn ($q) => $q->where('user_id', $user->id))
                ->with('prodi:id,unit_id')
                ->get();

            $prodiIds = $sesiDitugaskan->pluck('prodi_id')->filter()->map(fn ($id) => (int) $id)->all();
            $unitIds = $sesiDitugaskan->pluck('prodi.unit_id')->filter()->map(fn ($id) => (int) $id)->all();

            if ($bukti->cakupan === CakupanBukti::Prodi && in_array((int) $bukti->prodi_id, $prodiIds, true)) {
                return true;
            }

            if ($bukti->cakupan === CakupanBukti::Fakultas && in_array((int) $bukti->unit_id, $unitIds, true)) {
                return true;
            }
        }

        if ($user->hasAnyRole(['dekan', 'upm', 'kaprodi', 'gpm', 'unit_data'])) {
            if ($user->prodi_id && $user->prodi) {
                if ($bukti->cakupan === CakupanBukti::Prodi && (int) $bukti->prodi_id === (int) $user->prodi_id) {
                    return true;
                }

                if ($bukti->cakupan === CakupanBukti::Fakultas && (int) $bukti->unit_id === (int) $user->prodi->unit_id) {
                    return true;
                }
            }

            if ($user->unit_id && ! $user->prodi_id) {
                if ($bukti->cakupan === CakupanBukti::Fakultas && (int) $bukti->unit_id === (int) $user->unit_id) {
                    return true;
                }

                if ($bukti->cakupan === CakupanBukti::Prodi && $bukti->prodi && (int) $bukti->prodi->unit_id === (int) $user->unit_id) {
                    return true;
                }
            }
        }

        return false;
    }
}
