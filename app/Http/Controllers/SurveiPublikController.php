<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Models\Survei;
use App\Models\SurveiPartisipasi;
use App\Services\DokumenPdfService;
use App\Services\SurveiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SurveiPublikController extends Controller
{
    public function __construct(
        private readonly SurveiService $surveiService,
        private readonly DokumenPdfService $pdfService,
    ) {}

    public function daftar(): View
    {
        $surveis = Survei::where('aktif', true)
            ->withCount(['pertanyaan', 'partisipasi'])
            ->orderByDesc('tahun')
            ->orderBy('id')
            ->get();

        return view('survei.daftar', compact('surveis'));
    }

    public function form(string $slug): View
    {
        $survei = Survei::where('slug', $slug)
            ->with(['pertanyaan', 'prodi'])
            ->firstOrFail();

        $prodis = Prodi::orderBy('nama')->get();

        return view('survei.form', compact('survei', 'prodis'));
    }

    public function kirim(Request $request, string $slug): RedirectResponse
    {
        $survei = Survei::where('slug', $slug)->with('pertanyaan')->firstOrFail();

        $rules = [
            'kode_responden' => ['required', 'string', 'max:60'],
            'prodi_id' => ['nullable', 'exists:prodi,id'],
            'konteks_kelompok' => ['nullable', 'string', 'max:120'],
            'jawaban' => ['required', 'array'],
        ];

        foreach ($survei->pertanyaan as $p) {
            if ($p->wajib) {
                $rules["jawaban.{$p->kode}"] = ['required'];
            }
        }

        $validated = $request->validate($rules);

        try {
            $partisipasi = $this->surveiService->kirimResponsAnonim(
                $survei,
                $validated['kode_responden'],
                $validated['prodi_id'] ? (int) $validated['prodi_id'] : null,
                $validated['konteks_kelompok'] ?? null,
                $validated['jawaban'],
            );
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['kode_responden' => $e->getMessage()]);
        }

        return redirect()->route('survei.bukti', ['token' => $partisipasi->token_bukti]);
    }

    public function bukti(string $token): View
    {
        $partisipasi = SurveiPartisipasi::where('token_bukti', $token)
            ->with(['survei', 'prodi'])
            ->firstOrFail();

        $urlBukti = route('survei.bukti', ['token' => $partisipasi->token_bukti]);
        $qrDataUri = $this->pdfService->buatQrDataUri($urlBukti);

        return view('survei.bukti', compact('partisipasi', 'qrDataUri', 'urlBukti'));
    }

    public function ringkasanPublik(string $slug): View
    {
        $survei = Survei::where('slug', $slug)->with('pertanyaan')->firstOrFail();
        $analisis = $this->surveiService->analisis($survei);

        return view('survei.ringkasan-publik', compact('survei', 'analisis'));
    }

    /**
     * Endpoint API untuk integrasi SIAKAD (cek syarat pengisian EDOM/Kepuasan sebelum melihat KHS).
     * GET /api/survei/status?nim=202301001&survei=edom-2026-ganjil (opsional)
     */
    public function statusSiakad(Request $request): JsonResponse
    {
        $apiKeyKonfig = config('services.siakad.api_key');
        if (filled($apiKeyKonfig) && $request->header('X-API-KEY') !== $apiKeyKonfig) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $nim = trim((string) $request->query('nim', ''));
        if ($nim === '') {
            return response()->json(['error' => 'Parameter nim wajib diisi'], 422);
        }

        $hash = hash('sha256', strtolower($nim) . '|' . config('app.key'));
        $slugFilter = $request->query('survei');

        $surveiWajib = Survei::where('aktif', true)
            ->when(filled($slugFilter), fn ($q) => $q->where('slug', $slugFilter), fn ($q) => $q->where('wajib_siakad', true))
            ->get();

        $terisiIds = SurveiPartisipasi::where('identifier_hash', $hash)
            ->whereIn('survei_id', $surveiWajib->pluck('id'))
            ->pluck('survei_id')
            ->all();

        $sudah = [];
        $belum = [];

        foreach ($surveiWajib as $s) {
            $entry = ['slug' => $s->slug, 'judul' => $s->judul, 'url' => route('survei.form', $s->slug)];
            if (in_array($s->id, $terisiIds, true)) {
                $sudah[] = $entry;
            } else {
                $belum[] = $entry;
            }
        }

        return response()->json([
            'nim' => $nim,
            'semua_wajib_terisi' => count($belum) === 0,
            'survei_sudah_diisi' => $sudah,
            'survei_belum_diisi' => $belum,
        ]);
    }
}
