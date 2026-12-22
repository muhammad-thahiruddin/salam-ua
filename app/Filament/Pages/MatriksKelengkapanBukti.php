<?php

namespace App\Filament\Pages;

use App\Enums\StatusValidasiBukti;
use App\Models\DokumenBukti;
use App\Models\Prodi;
use App\Models\StandarSpmi;
use App\Support\ScopeAksesUnit;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class MatriksKelengkapanBukti extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string | UnitEnum | null $navigationGroup = 'Bank Bukti';

    protected static ?string $navigationLabel = 'Matriks Kelengkapan Bukti';

    protected static ?string $title = 'Matriks Kelengkapan Bank Bukti (16 Standar SPMI)';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.matriks-kelengkapan-bukti';

    public ?int $prodiId = null;

    public function mount(): void
    {
        $opsi = $this->getDaftarProdi();
        $userProdi = auth()->user()?->prodi_id;
        $ti = $opsi->firstWhere('kode', 'TI');

        $this->prodiId = $userProdi ?? $ti?->id ?? $opsi->first()?->id;
    }

    /**
     * @return Collection<int, Prodi>
     */
    public function getDaftarProdi(): Collection
    {
        return ScopeAksesUnit::opsiProdiQuery(Prodi::query()->with(['unit', 'lembagaAkreditasi']))
            ->orderBy('nama')
            ->get();
    }

    public function getProdiTerpilih(): ?Prodi
    {
        if (! $this->prodiId) {
            return null;
        }

        return Prodi::with(['unit', 'lembagaAkreditasi'])->find($this->prodiId);
    }

    /**
     * @return array{
     *     ringkasan: array{total_standar: int, hijau: int, kuning: int, merah: int, persen_hijau: float, total_bukti: int, terverifikasi: int},
     *     baris: list<array{standar: StandarSpmi, status: string, label: string, total: int, terverifikasi: int, contoh_judul: list<string>}>,
     *     tag_lam: Collection
     * }
     */
    public function getDataMatriks(): array
    {
        $prodi = $this->getProdiTerpilih();
        $standars = StandarSpmi::where('aktif', true)->orderBy('urutan')->get();

        if (! $prodi) {
            return [
                'ringkasan' => ['total_standar' => $standars->count(), 'hijau' => 0, 'kuning' => 0, 'merah' => $standars->count(), 'persen_hijau' => 0.0, 'total_bukti' => 0, 'terverifikasi' => 0],
                'baris' => [],
                'tag_lam' => collect(),
            ];
        }

        $semuaBukti = DokumenBukti::berlakuUntukProdi($prodi)
            ->with(['standarSpmi:id', 'tagButir.lembagaAkreditasi'])
            ->get();

        $hijau = 0;
        $kuning = 0;
        $merah = 0;
        $baris = [];

        foreach ($standars as $std) {
            $buktiStd = $semuaBukti->filter(fn (DokumenBukti $b) => $b->standarSpmi->contains('id', $std->id));
            $terverif = $buktiStd->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm);

            if ($terverif->isNotEmpty()) {
                $status = 'hijau';
                $label = 'Lengkap (Terverifikasi LPM)';
                $hijau++;
            } elseif ($buktiStd->isNotEmpty()) {
                $status = 'kuning';
                $label = 'Ada Bukti (Belum Terverifikasi LPM)';
                $kuning++;
            } else {
                $status = 'merah';
                $label = 'Belum Ada Bukti';
                $merah++;
            }

            $baris[] = [
                'standar' => $std,
                'status' => $status,
                'label' => $label,
                'total' => $buktiStd->count(),
                'terverifikasi' => $terverif->count(),
                'contoh_judul' => $buktiStd->take(3)->pluck('judul')->all(),
            ];
        }

        $tagLam = $semuaBukti
            ->flatMap(fn (DokumenBukti $b) => $b->tagButir->map(fn ($t) => [
                'lembaga' => $t->lembagaAkreditasi?->singkatan ?? '—',
                'kode_butir' => $t->kode_butir,
                'kode_bukti' => $b->kode_bukti,
                'judul' => $b->judul,
                'status' => $b->status_validasi->getLabel(),
            ]))
            ->sortBy('kode_butir')
            ->values();

        $totalStd = $standars->count();

        return [
            'ringkasan' => [
                'total_standar' => $totalStd,
                'hijau' => $hijau,
                'kuning' => $kuning,
                'merah' => $merah,
                'persen_hijau' => $totalStd > 0 ? round(($hijau / $totalStd) * 100, 1) : 0.0,
                'total_bukti' => $semuaBukti->count(),
                'terverifikasi' => $semuaBukti->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)->count(),
            ],
            'baris' => $baris,
            'tag_lam' => $tagLam,
        ];
    }
}
