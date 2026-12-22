<?php

namespace App\Filament\Pages;

use App\Enums\TipeButir;
use App\Models\Prodi;
use App\Models\VersiInstrumen;
use App\Services\MetrikProdiCalculator;
use App\Services\RumusEvaluatorService;
use App\Support\ScopeAksesUnit;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class SimulasiWhatIf extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string | UnitEnum | null $navigationGroup = 'Akreditasi & Simulasi';

    protected static ?string $navigationLabel = 'Simulasi What-If';

    protected static ?string $title = 'Simulasi "Bagaimana Jika" (What-If Akreditasi)';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.simulasi-what-if';

    public ?int $prodiId = null;

    public int $tahunTs = 2026;

    public int $tambahDoktor = 0;

    public int $tambahLektor = 0;

    public float $tambahPersenPublikasi = 0.0;

    public int $tambahDanaPenelitianJuta = 0;

    public int $tambahDanaPkmJuta = 0;

    public float $targetIpk = 0.0;

    public float $targetPersenKtw = 0.0;

    public function mount(): void
    {
        $opsi = $this->getDaftarProdi();
        $ti = $opsi->firstWhere('kode', 'TI');
        $this->prodiId = auth()->user()?->prodi_id ?? $ti?->id ?? $opsi->first()?->id;
        $this->tahunTs = (int) now()->year;
    }

    /** @return Collection<int, Prodi> */
    public function getDaftarProdi(): Collection
    {
        return ScopeAksesUnit::opsiProdiQuery(Prodi::query()->with('lembagaAkreditasi'))
            ->orderBy('nama')
            ->get();
    }

    /**
     * Menghitung perbandingan metrik & skor rumus kuantitatif: Kondisi Saat Ini vs Skenario What-If.
     *
     * @return array<string, mixed>
     */
    public function getHasilSimulasi(): array
    {
        $prodi = $this->prodiId ? Prodi::with('lembagaAkreditasi')->find($this->prodiId) : null;
        if (! $prodi) {
            return ['prodi' => null, 'versi' => null, 'awal' => [], 'simulasi' => [], 'butir' => []];
        }

        $calc = app(MetrikProdiCalculator::class);
        $eval = app(RumusEvaluatorService::class);
        $awal = $calc->hitung($prodi, $this->tahunTs);
        $sim = $awal;

        $dtps = max(1, (int) ($awal['jumlah_dtps'] ?: 6));
        $sim['jumlah_dtps'] = max((int) $awal['jumlah_dtps'], $dtps);
        $sim['jumlah_dtps_doktor'] = (int) $awal['jumlah_dtps_doktor'] + max(0, $this->tambahDoktor);
        $sim['persen_dtps_doktor'] = round(min(100, ($sim['jumlah_dtps_doktor'] / $sim['jumlah_dtps']) * 100), 2);
        $sim['jumlah_dtps_min_lektor'] = (int) $awal['jumlah_dtps_min_lektor'] + max(0, $this->tambahLektor);
        $sim['persen_dtps_min_lektor'] = round(min(100, ($sim['jumlah_dtps_min_lektor'] / $sim['jumlah_dtps']) * 100), 2);
        $sim['persen_dtps_publikasi_min_sinta4_3th'] = round(min(100, (float) $awal['persen_dtps_publikasi_min_sinta4_3th'] + max(0, $this->tambahPersenPublikasi)), 2);
        $sim['rata_dana_penelitian_per_dtps_per_tahun'] = (int) $awal['rata_dana_penelitian_per_dtps_per_tahun'] + (max(0, $this->tambahDanaPenelitianJuta) * 1000000);
        $sim['rata_dana_pkm_per_dtps_per_tahun'] = (int) $awal['rata_dana_pkm_per_dtps_per_tahun'] + (max(0, $this->tambahDanaPkmJuta) * 1000000);

        if ($this->targetIpk > 0) {
            $sim['ipk_rata_rata_3th'] = min(4.0, $this->targetIpk);
        }
        if ($this->targetPersenKtw > 0) {
            $sim['persen_lulus_tepat_waktu'] = min(100.0, $this->targetPersenKtw);
        }

        $versi = VersiInstrumen::where('lembaga_akreditasi_id', $prodi->lembaga_akreditasi_id)
            ->where('aktif', true)
            ->with('kriteria.butir')
            ->latest('id')
            ->first();

        $perbandingan = [];
        if ($versi) {
            foreach ($versi->kriteria as $krit) {
                foreach ($krit->butir as $b) {
                    if ($b->tipe_butir === TipeButir::KuantitatifOtomatis && filled($b->rumus_kuantitatif)) {
                        $skorAwal = $eval->evaluasiSkor($b->rumus_kuantitatif, $awal);
                        $skorSim = $eval->evaluasiSkor($b->rumus_kuantitatif, $sim);
                        $perbandingan[] = [
                            'kode' => $b->kode,
                            'elemen' => $b->elemen,
                            'bobot' => (float) $b->bobot,
                            'skor_awal' => $skorAwal,
                            'skor_simulasi' => $skorSim,
                            'selisih_poin' => ($skorAwal !== null && $skorSim !== null)
                                ? round((($skorSim - $skorAwal) / 4.0) * (float) $b->bobot, 2)
                                : 0.0,
                        ];
                    }
                }
            }
        }

        return [
            'prodi' => $prodi,
            'versi' => $versi,
            'awal' => $awal,
            'simulasi' => $sim,
            'butir' => $perbandingan,
            'total_kenaikan_poin' => round(collect($perbandingan)->sum('selisih_poin'), 2),
        ];
    }
}
