<?php

namespace App\Http\Controllers;

use App\Enums\StatusValidasiBukti;
use App\Enums\TipePenyimpananBukti;
use App\Models\AksesAsesor;
use App\Models\DokumenBukti;
use App\Models\KlarifikasiAsesor;
use App\Models\LogAksesAsesor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PortalAsesorController extends Controller
{
    public function portal(Request $request, string $token): View
    {
        $akses = $this->validasiAkses($token);

        if (! $this->apakahSesiTerverifikasi($request, $akses)) {
            return view('asesor.verifikasi-pin', compact('akses'));
        }

        $this->catatLog($request, $akses, 'buka_portal');

        $pengajuan = $akses->pengajuan()->with([
            'prodi.unit',
            'lembagaAkreditasi',
            'versiInstrumen.kriteria.butir.standarSpmi',
            'snapshotData',
            'sesiPenilaian.skorButir',
            'klarifikasi' => fn ($q) => $q->with('butir')->latest(),
        ])->firstOrFail();

        // Hanya bukti terverifikasi LPM (termasuk warisan Univ & Fakultas) yang tampil di Portal Asesor
        $semuaBukti = $pengajuan->prodi
            ? DokumenBukti::berlakuUntukProdi($pengajuan->prodi)
                ->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)
                ->with(['versiAktif', 'standarSpmi', 'tagButir'])
                ->get()
            : DokumenBukti::where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)
                ->with(['versiAktif', 'standarSpmi', 'tagButir'])
                ->get();

        // Petakan bukti per butir LAM (lewat tag langsung kode butir LAM ATAU crosswalk standar SPMI)
        $buktiPerButir = [];
        foreach ($pengajuan->versiInstrumen->kriteria as $krit) {
            foreach ($krit->butir as $butir) {
                $stdIds = $butir->standarSpmi->pluck('id')->all();
                $buktiPerButir[$butir->id] = $semuaBukti->filter(function (DokumenBukti $b) use ($butir, $pengajuan, $stdIds): bool {
                    $viaTag = $b->tagButir->contains(fn ($t) => (int) $t->lembaga_akreditasi_id === (int) $pengajuan->lembaga_akreditasi_id && strcasecmp($t->kode_butir, $butir->kode) === 0);
                    $viaSpmi = $stdIds !== [] && $b->standarSpmi->whereIn('id', $stdIds)->isNotEmpty();

                    return $viaTag || $viaSpmi;
                })->values();
            }
        }

        $skorPerButir = $pengajuan->sesiPenilaian
            ? $pengajuan->sesiPenilaian->skorButir->keyBy('butir_instrumen_id')
            : collect();

        return view('asesor.portal', compact('akses', 'pengajuan', 'buktiPerButir', 'skorPerButir'));
    }

    public function masuk(Request $request, string $token): RedirectResponse
    {
        $akses = $this->validasiAkses($token);

        $validated = $request->validate([
            'kode_pin' => ['required', 'string'],
            'setuju_nda' => ['accepted'],
        ], [
            'setuju_nda.accepted' => 'Asesor wajib menyetujui pernyataan kerahasiaan sebelum mengakses bukti.',
        ]);

        if (! hash_equals($akses->kode_pin, trim($validated['kode_pin']))) {
            return back()->withErrors(['kode_pin' => 'Kode PIN akses tidak sesuai.']);
        }

        if ($akses->setuju_kerahasiaan_pada === null) {
            $akses->update(['setuju_kerahasiaan_pada' => now()]);
        }

        $request->session()->put("asesor_ok_{$akses->id}", true);
        $this->catatLog($request, $akses, 'setuju_nda');

        return redirect()->route('asesor.portal', ['token' => $akses->token]);
    }

    public function lihatDokumen(Request $request, string $token, DokumenBukti $bukti): View
    {
        $akses = $this->validasiAkses($token);
        abort_unless($this->apakahSesiTerverifikasi($request, $akses), 403, 'Silakan verifikasi PIN terlebih dahulu.');
        abort_unless($bukti->status_validasi === StatusValidasiBukti::TerverifikasiLpm, 403, 'Dokumen belum terverifikasi LPM.');

        $bukti->loadMissing(['versiAktif', 'standarSpmi']);
        $kodeButir = $request->query('butir');

        $this->catatLog($request, $akses, 'buka_dokumen', $bukti->id, is_string($kodeButir) ? $kodeButir : null);

        $watermark = "{$akses->nama_asesor} · " . now()->format('d/m/Y H:i') . ' WIB · RAHASIA AKREDITASI UA';

        return view('asesor.penampil-dokumen', compact('akses', 'bukti', 'watermark', 'kodeButir'));
    }

    public function streamBerkas(Request $request, string $token, DokumenBukti $bukti): BinaryFileResponse
    {
        $akses = $this->validasiAkses($token);
        abort_unless($this->apakahSesiTerverifikasi($request, $akses), 403);
        abort_unless($bukti->status_validasi === StatusValidasiBukti::TerverifikasiLpm, 403);

        $versi = $bukti->versiAktif;
        abort_unless($versi && $versi->tipe_penyimpanan === TipePenyimpananBukti::Upload && $versi->path_file, 404);
        abort_unless(Storage::disk('local')->exists($versi->path_file), 404);

        $unduh = (bool) $request->boolean('download');
        if ($unduh) {
            abort_unless($akses->izinkan_unduh, 403, 'Unduhan dinonaktifkan untuk sesi asesor ini.');
            $this->catatLog($request, $akses, 'unduh_dokumen', $bukti->id);

            return response()->download(Storage::disk('local')->path($versi->path_file));
        }

        return response()->file(Storage::disk('local')->path($versi->path_file), [
            'Content-Disposition' => 'inline; filename="' . basename($versi->path_file) . '"',
        ]);
    }

    public function kirimKlarifikasi(Request $request, string $token): RedirectResponse
    {
        $akses = $this->validasiAkses($token);
        abort_unless($this->apakahSesiTerverifikasi($request, $akses), 403);

        $validated = $request->validate([
            'butir_instrumen_id' => ['nullable', 'exists:butir_instrumen,id'],
            'kode_butir' => ['nullable', 'string', 'max:50'],
            'pertanyaan_asesor' => ['required', 'string', 'min:5'],
        ]);

        KlarifikasiAsesor::create([
            'pengajuan_akreditasi_id' => $akses->pengajuan_akreditasi_id,
            'akses_asesor_id' => $akses->id,
            'butir_instrumen_id' => $validated['butir_instrumen_id'] ?? null,
            'kode_butir' => $validated['kode_butir'] ?? null,
            'pertanyaan_asesor' => $validated['pertanyaan_asesor'],
        ]);

        $this->catatLog($request, $akses, 'kirim_klarifikasi', null, $validated['kode_butir'] ?? null);

        return back()->with('status', 'Pertanyaan klarifikasi telah dikirim ke tim prodi dan LPM.');
    }

    private function validasiAkses(string $token): AksesAsesor
    {
        $akses = AksesAsesor::where('token', $token)->firstOrFail();
        abort_unless($akses->masihBerlaku(), 403, 'Masa berlaku tautan Portal Asesor telah berakhir atau dinonaktifkan.');

        return $akses;
    }

    private function apakahSesiTerverifikasi(Request $request, AksesAsesor $akses): bool
    {
        return (bool) $request->session()->get("asesor_ok_{$akses->id}") && $akses->setuju_kerahasiaan_pada !== null;
    }

    private function catatLog(Request $request, AksesAsesor $akses, string $aksi, ?int $buktiId = null, ?string $kodeButir = null): void
    {
        LogAksesAsesor::create([
            'akses_asesor_id' => $akses->id,
            'aksi' => $aksi,
            'dokumen_bukti_id' => $buktiId,
            'kode_butir' => $kodeButir,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'diakses_pada' => now(),
        ]);
    }
}
