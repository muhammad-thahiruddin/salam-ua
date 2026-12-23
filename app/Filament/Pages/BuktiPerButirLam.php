<?php

namespace App\Filament\Pages;

use App\Enums\CakupanBukti;
use App\Enums\KategoriBukti;
use App\Enums\StatusValidasiBukti;
use App\Enums\TipePenyimpananBukti;
use App\Models\ButirInstrumen;
use App\Models\DokumenBukti;
use App\Models\KriteriaInstrumen;
use App\Models\Prodi;
use App\Models\TagButirBukti;
use App\Models\VersiInstrumen;
use App\Support\PemetaBuktiButir;
use App\Support\ScopeAksesUnit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use UnitEnum;

class BuktiPerButirLam extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string | UnitEnum | null $navigationGroup = 'Bank Bukti';

    protected static ?string $navigationLabel = 'Bukti per Butir LAM';

    protected static ?string $title = 'Kelengkapan Bukti per Butir Instrumen LAM';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.bukti-per-butir-lam';

    public ?int $prodiId = null;

    /** @var Collection<int, DokumenBukti>|null */
    protected ?Collection $buktiProdiCache = null;

    /** @var array<int, array<int, int>>|null */
    protected ?array $skorBuktiMapCache = null;

    public function mount(): void
    {
        $opsi = $this->getDaftarProdi();
        $userProdi = auth()->user()?->prodi_id;
        $ti = $opsi->firstWhere('kode', 'TI');

        $this->prodiId = $userProdi ?? $ti?->id ?? $opsi->first()?->id;
    }

    public function updatedProdiId(): void
    {
        $this->resetCacheBukti();
        $this->resetTable();
    }

    protected function resetCacheBukti(): void
    {
        $this->buktiProdiCache = null;
        $this->skorBuktiMapCache = null;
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

    public function getVersiAktif(): ?VersiInstrumen
    {
        $prodi = $this->getProdiTerpilih();

        return $prodi ? VersiInstrumen::aktifUntukProdi($prodi) : null;
    }

    /**
     * @return Collection<int, DokumenBukti>
     */
    protected function getSemuaBuktiProdi(): Collection
    {
        if ($this->buktiProdiCache !== null) {
            return $this->buktiProdiCache;
        }

        $prodi = $this->getProdiTerpilih();
        if (! $prodi) {
            return $this->buktiProdiCache = collect();
        }

        return $this->buktiProdiCache = DokumenBukti::berlakuUntukProdi($prodi)
            ->with(['versiAktif', 'standarSpmi:id', 'tagButir'])
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Peta butir_instrumen_id => list<dokumen_bukti_id> dari tautan Lembar Kerja AMI/Simulasi prodi ini.
     *
     * @return array<int, array<int, int>>
     */
    protected function getPetaBuktiSkorButir(): array
    {
        if ($this->skorBuktiMapCache !== null) {
            return $this->skorBuktiMapCache;
        }

        $prodi = $this->getProdiTerpilih();
        if (! $prodi) {
            return $this->skorBuktiMapCache = [];
        }

        $rows = DB::table('skor_butir_dokumen_bukti')
            ->join('skor_butir', 'skor_butir.id', '=', 'skor_butir_dokumen_bukti.skor_butir_id')
            ->join('sesi_penilaian', 'sesi_penilaian.id', '=', 'skor_butir.sesi_penilaian_id')
            ->where('sesi_penilaian.prodi_id', $prodi->id)
            ->select('skor_butir.butir_instrumen_id', 'skor_butir_dokumen_bukti.dokumen_bukti_id')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->butir_instrumen_id][] = (int) $row->dokumen_bukti_id;
        }

        foreach ($map as $k => $ids) {
            $map[$k] = array_values(array_unique($ids));
        }

        return $this->skorBuktiMapCache = $map;
    }

    /**
     * @return Collection<int, DokumenBukti>
     */
    protected function getBuktiUntukButir(ButirInstrumen $butir): Collection
    {
        $prodi = $this->getProdiTerpilih();
        if (! $prodi) {
            return collect();
        }

        $extraIds = $this->getPetaBuktiSkorButir()[(int) $butir->id] ?? [];

        return PemetaBuktiButir::saringUntukButir(
            $this->getSemuaBuktiProdi(),
            $butir,
            (int) $prodi->lembaga_akreditasi_id,
            $extraIds,
        );
    }

    /**
     * @return array{total: int, hijau: int, kuning: int, merah: int, persen_hijau: float}
     */
    public function getRingkasanButir(): array
    {
        $versi = $this->getVersiAktif();
        if (! $versi) {
            return ['total' => 0, 'hijau' => 0, 'kuning' => 0, 'merah' => 0, 'persen_hijau' => 0.0];
        }

        $butirs = ButirInstrumen::query()
            ->whereHas('kriteria', fn (Builder $query) => $query->where('versi_instrumen_id', $versi->id))
            ->with('standarSpmi:id')
            ->get();

        $hijau = 0;
        $kuning = 0;
        $merah = 0;

        foreach ($butirs as $butir) {
            $cocok = $this->getBuktiUntukButir($butir);
            if ($cocok->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)->isNotEmpty()) {
                $hijau++;
            } elseif ($cocok->isNotEmpty()) {
                $kuning++;
            } else {
                $merah++;
            }
        }

        $total = $butirs->count();

        return [
            'total' => $total,
            'hijau' => $hijau,
            'kuning' => $kuning,
            'merah' => $merah,
            'persen_hijau' => $total > 0 ? round(($hijau / $total) * 100, 1) : 0.0,
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $versi = $this->getVersiAktif();

                $query = ButirInstrumen::query()
                    ->with(['kriteria', 'standarSpmi:id,kode,nama'])
                    ->join('kriteria_instrumen', 'kriteria_instrumen.id', '=', 'butir_instrumen.kriteria_instrumen_id')
                    ->select('butir_instrumen.*')
                    ->orderBy('kriteria_instrumen.urutan')
                    ->orderBy('butir_instrumen.urutan');

                if (! $versi) {
                    return $query->whereRaw('1 = 0');
                }

                return $query->where('kriteria_instrumen.versi_instrumen_id', $versi->id);
            })
            ->columns([
                TextColumn::make('kriteria.kode')
                    ->label('Krit.')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('kode')
                    ->label('Butir')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('elemen')
                    ->label('Elemen Penilaian & Crosswalk SPMI')
                    ->wrap()
                    ->searchable()
                    ->description(function (ButirInstrumen $record): ?string {
                        $stds = $record->standarSpmi->pluck('kode')->implode(', ');
                        $bagian = [];
                        if ($stds !== '') {
                            $bagian[] = "Crosswalk SPMI: {$stds}";
                        }
                        if (filled($record->bukti_diharapkan)) {
                            $bagian[] = 'Bukti diharapkan: ' . str($record->bukti_diharapkan)->limit(90)->toString();
                        }

                        return $bagian !== [] ? implode(' · ', $bagian) : null;
                    }),
                IconColumn::make('is_syarat_perlu')
                    ->label('Syarat')
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('status_bukti')
                    ->label('Status Bukti')
                    ->badge()
                    ->state(function (ButirInstrumen $record): string {
                        $cocok = $this->getBuktiUntukButir($record);
                        $verif = $cocok->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)->count();
                        $total = $cocok->count();

                        if ($verif > 0) {
                            return "Terverifikasi ({$verif}/{$total})";
                        }
                        if ($total > 0) {
                            return "Menunggu Verif. ({$total})";
                        }

                        return 'Belum Ada Bukti';
                    })
                    ->color(function (ButirInstrumen $record): string {
                        $cocok = $this->getBuktiUntukButir($record);
                        if ($cocok->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)->isNotEmpty()) {
                            return 'success';
                        }

                        return $cocok->isNotEmpty() ? 'warning' : 'danger';
                    }),
                TextColumn::make('dokumen_terhubung')
                    ->label('Dokumen Terhubung')
                    ->wrap()
                    ->state(function (ButirInstrumen $record): string {
                        $cocok = $this->getBuktiUntukButir($record);
                        if ($cocok->isEmpty()) {
                            return '—';
                        }

                        $ringkas = $cocok->take(3)->map(function (DokumenBukti $doc): string {
                            $warisan = $doc->cakupan !== CakupanBukti::Prodi ? " [{$doc->cakupan->getLabel()}]" : '';

                            return "{$doc->kode_bukti}: " . str($doc->judul)->limit(42)->toString() . $warisan;
                        })->implode(' | ');

                        if ($cocok->count() > 3) {
                            $sisa = $cocok->count() - 3;
                            $ringkas .= " (+{$sisa} lainnya)";
                        }

                        return $ringkas;
                    }),
            ])
            ->filters([
                SelectFilter::make('kriteria_instrumen_id')
                    ->label('Kriteria')
                    ->options(function (): array {
                        $versi = $this->getVersiAktif();
                        if (! $versi) {
                            return [];
                        }

                        return KriteriaInstrumen::where('versi_instrumen_id', $versi->id)
                            ->orderBy('urutan')
                            ->get()
                            ->mapWithKeys(fn (KriteriaInstrumen $k): array => [$k->id => "{$k->kode} — {$k->nama}"])
                            ->all();
                    }),
                TernaryFilter::make('is_syarat_perlu')
                    ->label('Syarat Perlu'),
                SelectFilter::make('status_kelengkapan')
                    ->label('Status Bukti')
                    ->options([
                        'belum' => 'Belum Ada Bukti (Prioritas)',
                        'menunggu' => 'Menunggu Verifikasi LPM',
                        'lengkap' => 'Terverifikasi LPM',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;
                        if (blank($val)) {
                            return $query;
                        }

                        $versi = $this->getVersiAktif();
                        if (! $versi) {
                            return $query;
                        }

                        $semuaButir = ButirInstrumen::query()
                            ->whereHas('kriteria', fn (Builder $q) => $q->where('versi_instrumen_id', $versi->id))
                            ->with('standarSpmi:id')
                            ->get();

                        $cocokIds = [];
                        foreach ($semuaButir as $butir) {
                            $bukti = $this->getBuktiUntukButir($butir);
                            $adaVerif = $bukti->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)->isNotEmpty();

                            $status = $adaVerif ? 'lengkap' : ($bukti->isNotEmpty() ? 'menunggu' : 'belum');
                            if ($status === $val) {
                                $cocokIds[] = $butir->id;
                            }
                        }

                        return $query->whereIn('butir_instrumen.id', $cocokIds === [] ? [0] : $cocokIds);
                    }),
            ])
            ->recordActions([
                Action::make('lihatBukti')
                    ->label('Lihat')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->visible(fn (ButirInstrumen $record): bool => $this->getBuktiUntukButir($record)->isNotEmpty())
                    ->modalHeading(fn (ButirInstrumen $record): string => "Daftar Bukti Terhubung — Butir {$record->kode}")
                    ->modalDescription(fn (ButirInstrumen $record): string => $record->elemen)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->form(function (ButirInstrumen $record): array {
                        $daftar = $this->getBuktiUntukButir($record);
                        $html = '<div style="display:flex;flex-direction:column;gap:0.65rem;">';
                        foreach ($daftar as $doc) {
                            $url = e(route('dokumen-bukti.berkas', ['bukti' => $doc->id]));
                            $kode = e($doc->kode_bukti);
                            $judul = e($doc->judul);
                            $cakupan = e($doc->cakupan->getLabel());
                            $status = e($doc->status_validasi->getLabel());
                            $adaFile = $doc->versiAktif && (filled($doc->versiAktif->path_file) || filled($doc->versiAktif->url_eksternal));
                            $tombol = $adaFile
                                ? '<a href="' . $url . '" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;padding:0.35rem 0.7rem;border-radius:0.45rem;background:#059669;color:#fff;font-size:0.78rem;font-weight:600;text-decoration:none;white-space:nowrap;">Buka Berkas ↗</a>'
                                : '<span style="font-size:0.75rem;opacity:0.65;">Belum ada berkas</span>';

                            $html .= '<div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;padding:0.65rem 0.8rem;border:1px solid rgba(148,163,184,0.3);border-radius:0.55rem;">'
                                . '<div>'
                                . '<div style="font-weight:700;font-size:0.86rem;">' . $kode . ' — ' . $judul . '</div>'
                                . '<div style="font-size:0.76rem;opacity:0.78;margin-top:0.15rem;">Cakupan: ' . $cakupan . ' · Status: ' . $status . '</div>'
                                . '</div>'
                                . $tombol
                                . '</div>';
                        }
                        $html .= '</div>';

                        return [
                            Placeholder::make('daftar_berkas_html')
                                ->hiddenLabel()
                                ->content(new HtmlString($html)),
                        ];
                    }),

                Action::make('unggahBukti')
                    ->label('Unggah')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->color('success')
                    ->modalHeading(fn (ButirInstrumen $record): string => "Unggah Bukti Baru — Butir {$record->kode}")
                    ->modalDescription(fn (ButirInstrumen $record): string => $record->elemen)
                    ->modalSubmitActionLabel('Simpan & Tautkan ke Butir')
                    ->form(fn (ButirInstrumen $record): array => [
                        Placeholder::make('info_crosswalk')
                            ->label('Otomatis Ditautkan ke')
                            ->content(function () use ($record): string {
                                $prodi = $this->getProdiTerpilih();
                                $lam = $prodi?->lembagaAkreditasi?->singkatan ?? 'LAM';
                                $stds = $record->standarSpmi->pluck('kode')->implode(', ');
                                $teks = "Tag Butir: {$lam} · {$record->kode}";
                                if ($stds !== '') {
                                    $teks .= "  |  Standar SPMI: {$stds}";
                                }
                                if (filled($record->bukti_diharapkan)) {
                                    $teks .= "  |  Bukti diharapkan: {$record->bukti_diharapkan}";
                                }

                                return $teks;
                            }),
                        TextInput::make('judul')
                            ->label('Judul Dokumen Bukti')
                            ->placeholder("Contoh: Bukti {$record->kode} — " . str($record->elemen)->limit(45)->toString())
                            ->required()
                            ->maxLength(255),
                        Select::make('kategori')
                            ->label('Kategori Dokumen')
                            ->options(KategoriBukti::class)
                            ->default(KategoriBukti::LaporanMonev)
                            ->required()
                            ->native(false),
                        TextInput::make('tahun')
                            ->label('Tahun / TS')
                            ->numeric()
                            ->default((int) now()->year)
                            ->required(),
                        Select::make('cakupan')
                            ->label('Cakupan Pewarisan Bukti')
                            ->options(function (): array {
                                $user = auth()->user();
                                if ($user?->hasAnyRole(['super_admin', 'lpm'])) {
                                    return collect(CakupanBukti::cases())->mapWithKeys(fn ($c) => [$c->value => $c->getLabel()])->all();
                                }
                                if ($user?->hasAnyRole(['dekan', 'upm'])) {
                                    return [
                                        CakupanBukti::Prodi->value => CakupanBukti::Prodi->getLabel(),
                                        CakupanBukti::Fakultas->value => CakupanBukti::Fakultas->getLabel(),
                                    ];
                                }

                                return [CakupanBukti::Prodi->value => CakupanBukti::Prodi->getLabel()];
                            })
                            ->default(CakupanBukti::Prodi->value)
                            ->required()
                            ->native(false),
                        Select::make('tipe_penyimpanan')
                            ->label('Mode Penyimpanan')
                            ->options(TipePenyimpananBukti::class)
                            ->default(TipePenyimpananBukti::Upload)
                            ->live()
                            ->required()
                            ->native(false),
                        FileUpload::make('path_file')
                            ->label('Unggah Berkas (PDF / DOCX / XLSX / JPG / PNG, maks. 20 MB)')
                            ->disk('local')
                            ->directory('bank-bukti')
                            ->visibility('private')
                            ->acceptedFileTypes([
                                'application/pdf',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'image/jpeg',
                                'image/png',
                            ])
                            ->maxSize(20480)
                            ->visible(fn (Get $get): bool => ($get('tipe_penyimpanan') instanceof TipePenyimpananBukti ? $get('tipe_penyimpanan')->value : $get('tipe_penyimpanan')) === TipePenyimpananBukti::Upload->value)
                            ->required(fn (Get $get): bool => ($get('tipe_penyimpanan') instanceof TipePenyimpananBukti ? $get('tipe_penyimpanan')->value : $get('tipe_penyimpanan')) === TipePenyimpananBukti::Upload->value),
                        TextInput::make('url_eksternal')
                            ->label('Tautan Google Drive / Repositori')
                            ->url()
                            ->placeholder('https://drive.google.com/file/d/...')
                            ->visible(fn (Get $get): bool => ($get('tipe_penyimpanan') instanceof TipePenyimpananBukti ? $get('tipe_penyimpanan')->value : $get('tipe_penyimpanan')) === TipePenyimpananBukti::GoogleDrive->value)
                            ->required(fn (Get $get): bool => ($get('tipe_penyimpanan') instanceof TipePenyimpananBukti ? $get('tipe_penyimpanan')->value : $get('tipe_penyimpanan')) === TipePenyimpananBukti::GoogleDrive->value),
                        TextInput::make('keterangan')
                            ->label('Catatan Relevansi dengan Butir (Opsional)')
                            ->maxLength(255),
                        Toggle::make('ajukan_sekarang')
                            ->label('Langsung ajukan ke UPM untuk validasi (ubah status Draf → Diajukan GPM)')
                            ->default(true),
                    ])
                    ->action(function (ButirInstrumen $record, array $data): void {
                        $prodi = $this->getProdiTerpilih();
                        if (! $prodi) {
                            Notification::make()->title('Pilih Program Studi terlebih dahulu.')->danger()->send();

                            return;
                        }

                        $dokumen = PemetaBuktiButir::unggahDanTautkanUntukButir($prodi, $record, $data);
                        $this->resetCacheBukti();

                        Notification::make()
                            ->title("Bukti {$dokumen->kode_bukti} berhasil diunggah ke butir {$record->kode}")
                            ->body("Tersimpan di Bank Bukti dengan status {$dokumen->status_validasi->getLabel()}.")
                            ->success()
                            ->send();
                    }),

                Action::make('kaitkanBankBukti')
                    ->label('Kaitkan Bank Bukti')
                    ->icon(Heroicon::OutlinedLink)
                    ->color('info')
                    ->modalHeading(fn (ButirInstrumen $record): string => "Kaitkan Dokumen Bank Bukti — Butir {$record->kode}")
                    ->modalDescription(fn (ButirInstrumen $record): string => $record->elemen)
                    ->modalSubmitActionLabel('Simpan Tautan Bukti')
                    ->form(function (ButirInstrumen $record): array {
                        $prodi = $this->getProdiTerpilih();
                        $semuaBukti = $this->getSemuaBuktiProdi();
                        $lamId = (int) ($prodi?->lembaga_akreditasi_id ?? 0);

                        $opsi = $semuaBukti->mapWithKeys(function (DokumenBukti $doc): array {
                            return [
                                $doc->id => "{$doc->kode_bukti} — {$doc->judul} [{$doc->cakupan->getLabel()} · {$doc->status_validasi->getLabel()}]",
                            ];
                        })->all();

                        $tertagLangsung = $semuaBukti
                            ->filter(fn (DokumenBukti $doc): bool => $doc->tagButir->contains(
                                fn ($t): bool => (int) $t->lembaga_akreditasi_id === $lamId
                                    && strcasecmp(trim((string) $t->kode_butir), trim((string) $record->kode)) === 0
                            ))
                            ->pluck('id')
                            ->map(fn ($id): int => (int) $id)
                            ->values()
                            ->all();

                        $stdIds = $record->standarSpmi->pluck('id')->all();
                        $viaSpmi = $semuaBukti
                            ->filter(fn (DokumenBukti $doc): bool => ! in_array((int) $doc->id, $tertagLangsung, true)
                                && $stdIds !== []
                                && $doc->standarSpmi->whereIn('id', $stdIds)->isNotEmpty())
                            ->map(fn (DokumenBukti $doc): string => "{$doc->kode_bukti} ({$doc->judul})")
                            ->values()
                            ->all();

                        return [
                            Select::make('dokumen_bukti_ids')
                                ->label('Pilih Dokumen dari Bank Bukti (Prodi, Warisan Fakultas & Universitas)')
                                ->multiple()
                                ->searchable()
                                ->options($opsi)
                                ->default($tertagLangsung)
                                ->helperText('Anda dapat memilih beberapa dokumen sekaligus atau menghapus centang untuk melepas tautan langsung pada butir ini.'),
                            Placeholder::make('info_crosswalk_otomatis')
                                ->label('Dokumen Terhubung Otomatis via Crosswalk Standar SPMI')
                                ->content($viaSpmi !== [] ? implode('  |  ', $viaSpmi) : 'Belum ada dokumen tambahan lewat crosswalk Standar SPMI.')
                                ->visible($stdIds !== []),
                        ];
                    })
                    ->action(function (ButirInstrumen $record, array $data): void {
                        $prodi = $this->getProdiTerpilih();
                        if (! $prodi) {
                            return;
                        }

                        $lamId = (int) $prodi->lembaga_akreditasi_id;
                        $dipilih = collect($data['dokumen_bukti_ids'] ?? [])->map(fn ($id): int => (int) $id)->unique()->values();
                        $berlakuIds = $this->getSemuaBuktiProdi()->pluck('id')->map(fn ($id): int => (int) $id)->all();

                        DB::transaction(function () use ($dipilih, $berlakuIds, $lamId, $record): void {
                            // Hapus tag langsung yang dilepas pengguna (khusus dokumen berlaku bagi prodi ini)
                            TagButirBukti::whereIn('dokumen_bukti_id', $berlakuIds === [] ? [0] : $berlakuIds)
                                ->where('lembaga_akreditasi_id', $lamId)
                                ->whereRaw('LOWER(kode_butir) = ?', [strtolower(trim($record->kode))])
                                ->when($dipilih->isNotEmpty(), fn (Builder $query) => $query->whereNotIn('dokumen_bukti_id', $dipilih->all()))
                                ->delete();

                            // Tambahkan tag langsung untuk dokumen yang dipilih
                            foreach ($dipilih as $docId) {
                                if (! in_array($docId, $berlakuIds, true)) {
                                    continue;
                                }

                                TagButirBukti::firstOrCreate([
                                    'dokumen_bukti_id' => $docId,
                                    'lembaga_akreditasi_id' => $lamId,
                                    'kode_butir' => $record->kode,
                                ]);
                            }
                        });

                        $this->resetCacheBukti();

                        Notification::make()
                            ->title("Tautan Bank Bukti untuk butir {$record->kode} diperbarui")
                            ->body("{$dipilih->count()} dokumen ditautkan langsung pada butir ini.")
                            ->success()
                            ->send();
                    }),
            ])
            ->paginated([15, 25, 50, 100])
            ->defaultPaginationPageOption(25);
    }
}
