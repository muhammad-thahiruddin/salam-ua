<?php

namespace App\Filament\Widgets;

use App\Enums\CakupanBukti;
use App\Enums\StatusTemuan;
use App\Enums\StatusValidasiBukti;
use App\Models\DokumenBukti;
use App\Models\Prodi;
use App\Models\StandarSpmi;
use App\Models\TemuanAudit;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class PetaKesiapanProdiWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Heatmap Kesiapan Mutu & Akreditasi — 23 Program Studi Universitas Annuqayah';

    /** @var array<int, int>|null */
    private ?array $persenBuktiCache = null;

    /** @var array<int, int>|null */
    private ?array $ptkTerbukaCache = null;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Prodi::query()->with(['unit', 'lembagaAkreditasi', 'akreditasiTerbaru', 'sesiTerakhir'])
            )
            ->columns([
                TextColumn::make('unit.kode')
                    ->label('UPPS')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('nama')
                    ->label('Program Studi')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn (Prodi $r): string => "{$r->kode} · {$r->jenjang->value}" . ($r->status->value === 'baru' ? ' · Prodi Baru' : '')),
                TextColumn::make('lembagaAkreditasi.singkatan')
                    ->label('LAM')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('status_sk')
                    ->label('Status & Masa SK')
                    ->state(function (Prodi $r): string {
                        $sk = $r->akreditasiTerbaru;
                        if (! $sk) {
                            return 'Belum ada SK';
                        }

                        return $sk->peringkat->getLabel() . ' (' . $sk->labelPeringatan() . ')';
                    })
                    ->badge()
                    ->color(fn (Prodi $r): string => $r->akreditasiTerbaru?->warnaPeringatan() ?? 'gray')
                    ->description(fn (Prodi $r): string => $r->akreditasiTerbaru?->berlaku_sampai?->format('d M Y') ?? '—'),
                TextColumn::make('kelengkapan_bukti')
                    ->label('Bukti 16 Standar')
                    ->state(fn (Prodi $r): int => $this->persenBuktiProdi($r))
                    ->formatStateUsing(fn (int $state): string => "{$state}%")
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state >= 75 => 'success',
                        $state >= 40 => 'warning',
                        default => 'danger',
                    })
                    ->alignCenter(),
                TextColumn::make('sesiTerakhir.nilai_akhir')
                    ->label('Nilai AMI / Simulasi')
                    ->numeric(2)
                    ->placeholder('—')
                    ->badge()
                    ->color(function (Prodi $r): string {
                        $pred = $r->sesiTerakhir?->prediksi_peringkat;
                        if (! $pred) {
                            return 'gray';
                        }

                        return match (true) {
                            str_contains($pred, 'Unggul') => 'success',
                            str_contains($pred, 'Tidak') => 'danger',
                            default => 'warning',
                        };
                    })
                    ->description(fn (Prodi $r): string => $r->sesiTerakhir?->prediksi_peringkat ?? 'Belum disimulasikan')
                    ->alignCenter(),
                TextColumn::make('ptk_terbuka')
                    ->label('PTK Aktif')
                    ->state(fn (Prodi $r): int => $this->jumlahPtkTerbuka($r->id))
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state === 0 => 'success',
                        $state <= 2 => 'warning',
                        default => 'danger',
                    })
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('unit_id')
                    ->label('UPPS / Fakultas')
                    ->relationship('unit', 'nama')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('lembaga_akreditasi_id')
                    ->label('Lembaga Akreditasi')
                    ->relationship('lembagaAkreditasi', 'singkatan')
                    ->searchable()
                    ->preload(),
            ])
            ->defaultSort('unit_id')
            ->defaultPaginationPageOption(25)
            ->paginated([10, 25, 50]);
    }

    private function persenBuktiProdi(Prodi $prodi): int
    {
        if ($this->persenBuktiCache === null) {
            $this->muatCacheBukti();
        }

        return $this->persenBuktiCache[$prodi->id] ?? 0;
    }

    private function jumlahPtkTerbuka(int $prodiId): int
    {
        if ($this->ptkTerbukaCache === null) {
            $this->ptkTerbukaCache = TemuanAudit::query()
                ->join('sesi_penilaian', 'sesi_penilaian.id', '=', 'temuan_audit.sesi_penilaian_id')
                ->where('temuan_audit.status', '!=', StatusTemuan::Selesai->value)
                ->selectRaw('sesi_penilaian.prodi_id as prodi_id, COUNT(*) as jml')
                ->groupBy('sesi_penilaian.prodi_id')
                ->pluck('jml', 'prodi_id')
                ->map(fn ($v) => (int) $v)
                ->all();
        }

        return $this->ptkTerbukaCache[$prodiId] ?? 0;
    }

    private function muatCacheBukti(): void
    {
        $totalStandar = max(1, StandarSpmi::where('aktif', true)->count());
        $buktis = DokumenBukti::query()
            ->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm->value)
            ->with('standarSpmi:id')
            ->get(['id', 'cakupan', 'unit_id', 'prodi_id']);

        $univStd = [];
        $unitStd = [];
        $prodiStd = [];

        foreach ($buktis as $b) {
            $stdIds = $b->standarSpmi->pluck('id')->all();
            if ($stdIds === []) {
                continue;
            }

            if ($b->cakupan === CakupanBukti::Universitas) {
                $univStd = array_merge($univStd, $stdIds);
            } elseif ($b->cakupan === CakupanBukti::Fakultas && $b->unit_id) {
                $unitStd[$b->unit_id] = array_merge($unitStd[$b->unit_id] ?? [], $stdIds);
            } elseif ($b->cakupan === CakupanBukti::Prodi && $b->prodi_id) {
                $prodiStd[$b->prodi_id] = array_merge($prodiStd[$b->prodi_id] ?? [], $stdIds);
            }
        }

        $this->persenBuktiCache = [];
        foreach (Prodi::all(['id', 'unit_id']) as $p) {
            $gabung = array_unique(array_merge(
                $univStd,
                $unitStd[$p->unit_id] ?? [],
                $prodiStd[$p->id] ?? [],
            ));
            $this->persenBuktiCache[$p->id] = (int) round((count($gabung) / $totalStandar) * 100);
        }
    }
}
