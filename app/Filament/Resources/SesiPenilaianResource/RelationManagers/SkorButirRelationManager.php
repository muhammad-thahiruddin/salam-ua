<?php

namespace App\Filament\Resources\SesiPenilaianResource\RelationManagers;

use App\Enums\CakupanBukti;
use App\Enums\KategoriBukti;
use App\Enums\TipePenyimpananBukti;
use App\Models\DokumenBukti;
use App\Models\KriteriaInstrumen;
use App\Models\SkorButir;
use App\Services\MesinPenilaianService;
use App\Support\PemetaBuktiButir;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class SkorButirRelationManager extends RelationManager
{
    protected static string $relationship = 'skorButir';

    protected static bool $isLazy = false;

    protected static ?string $title = 'Lembar Kerja Penilaian Butir (Evaluasi Diri, Auditor & Simulasi AK 2 Asesor)';

    public function form(Schema $schema): Schema
    {
        $isUnitPanel = Filament::getCurrentPanel()?->getId() === 'unit';

        return $schema->components([
            Placeholder::make('info_butir')
                ->label('Butir Instrumen')
                ->content(fn (SkorButir $r): string => "[{$r->butir?->kode}] {$r->butir?->elemen}")
                ->columnSpanFull(),
            Placeholder::make('info_rubrik')
                ->label('Panduan Rubrik (4 = Sangat Baik · 3 = Baik/Unggul · 2 = Cukup · 1 = Kurang)')
                ->content(function (SkorButir $r): string {
                    $rubrik = $r->butir?->rubrik_json ?? [];
                    if ($rubrik === []) {
                        return 'Skala 1–4 (atau 3–4 untuk Melampaui SN Dikti).';
                    }

                    return collect($rubrik)->map(fn ($v, $k) => "Skor {$k}: {$v}")->implode(' | ');
                })
                ->columnSpanFull(),
            Placeholder::make('info_otomatis')
                ->label('Skor Otomatis dari Data Induk (Snapshot TS)')
                ->content(fn (SkorButir $r): string => $r->skor_otomatis !== null
                    ? (string) $r->skor_otomatis . ' (rumus: ' . ($r->butir?->rumus_kuantitatif ?? '-') . ')'
                    : 'Tidak menggunakan rumus otomatis / Snapshot belum ditautkan')
                ->columnSpanFull(),
            TextInput::make('skor_mandiri')
                ->label('Skor Mandiri (Evaluasi Diri Prodi, 1–4)')
                ->numeric()
                ->minValue(0)
                ->maxValue(4)
                ->step(0.5),
            TextInput::make('skor_auditor')
                ->label('Skor Final Auditor / Hasil Rekonsiliasi (1–4)')
                ->numeric()
                ->minValue(0)
                ->maxValue(4)
                ->step(0.25)
                ->disabled($isUnitPanel),
            Section::make('Simulasi Asesmen Kecukupan (2 Asesor Internal & Rekonsiliasi)')
                ->description('Isi penilaian independen Asesor 1 dan Asesor 2. Selisih >= 1.00 akan ditandai merah untuk direkonsiliasi.')
                ->columns(2)
                ->collapsed()
                ->columnSpanFull()
                ->schema([
                    TextInput::make('skor_asesor_1')
                        ->label('Skor Asesor 1 (0–4)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(4)
                        ->step(0.5)
                        ->disabled($isUnitPanel),
                    TextInput::make('skor_asesor_2')
                        ->label('Skor Asesor 2 (0–4)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(4)
                        ->step(0.5)
                        ->disabled($isUnitPanel),
                    Textarea::make('catatan_asesor_1')->label('Catatan Asesor 1')->rows(2)->disabled($isUnitPanel),
                    Textarea::make('catatan_asesor_2')->label('Catatan Asesor 2')->rows(2)->disabled($isUnitPanel),
                    Textarea::make('catatan_rekonsiliasi')->label('Berita Acara / Catatan Rekonsiliasi')->rows(2)->disabled($isUnitPanel)->columnSpanFull(),
                ]),
            Toggle::make('is_na')
                ->label('Belum Berlaku (N/A — khusus prodi baru tanpa mhs/lulusan)')
                ->live()
                ->columnSpanFull(),
            TextInput::make('alasan_na')
                ->label('Alasan N/A')
                ->visible(fn (Get $get): bool => (bool) $get('is_na'))
                ->required(fn (Get $get): bool => (bool) $get('is_na'))
                ->columnSpanFull(),
            Select::make('dokumenBukti')
                ->label('Tautkan Bukti Sahih dari Bank Bukti (atau klik + untuk unggah bukti baru)')
                ->multiple()
                ->relationship(
                    name: 'dokumenBukti',
                    titleAttribute: 'judul',
                    modifyQueryUsing: fn (Builder $query) => $this->ownerRecord->prodi
                        ? DokumenBukti::berlakuUntukProdi($this->ownerRecord->prodi)
                        : $query
                )
                ->getOptionLabelFromRecordUsing(fn (DokumenBukti $record): string => "{$record->kode_bukti} — {$record->judul} ({$record->status_validasi->getLabel()})")
                ->searchable()
                ->preload()
                ->createOptionAction(fn (Action $action) => $action
                    ->modalHeading('Unggah Bukti Baru ke Bank Bukti')
                    ->modalSubmitActionLabel('Simpan & Tautkan'))
                ->createOptionForm([
                    TextInput::make('judul')
                        ->label('Judul Dokumen Bukti')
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
                    Toggle::make('ajukan_sekarang')
                        ->label('Langsung ajukan ke UPM untuk validasi')
                        ->default(true),
                ])
                ->createOptionUsing(function (array $data, ?SkorButir $record): int {
                    $prodi = $this->ownerRecord->prodi;
                    $butir = $record?->butir;

                    if ($prodi && $butir) {
                        $data['cakupan'] = CakupanBukti::Prodi->value;
                        $dokumen = PemetaBuktiButir::unggahDanTautkanUntukButir($prodi, $butir, $data);

                        return (int) $dokumen->id;
                    }

                    $dokumen = DokumenBukti::create([
                        'judul' => $data['judul'],
                        'kategori' => $data['kategori'],
                        'cakupan' => $prodi ? CakupanBukti::Prodi : CakupanBukti::Universitas,
                        'unit_id' => $prodi?->unit_id,
                        'prodi_id' => $prodi?->id,
                        'tahun' => (int) ($data['tahun'] ?? now()->year),
                        'diunggah_oleh' => auth()->id(),
                    ]);

                    return (int) $dokumen->id;
                })
                ->columnSpanFull(),
            Placeholder::make('pratinjau_bukti_tertaut')
                ->label('Pratinjau Cepat Bukti Tertaut (Klik untuk Membuka di Tab Baru)')
                ->content(function (?SkorButir $record): HtmlString {
                    if (! $record) {
                        return new HtmlString('<span>—</span>');
                    }

                    $record->loadMissing(['dokumenBukti.versiAktif']);
                    if ($record->dokumenBukti->isEmpty()) {
                        return new HtmlString('<span style="opacity:0.7;font-size:0.82rem;">Belum ada dokumen bukti yang ditautkan pada butir ini.</span>');
                    }

                    $chips = $record->dokumenBukti->map(function (DokumenBukti $doc): string {
                        $url = e(route('dokumen-bukti.berkas', ['bukti' => $doc->id]));
                        $label = e("{$doc->kode_bukti} — " . str($doc->judul)->limit(45)->toString());

                        return '<a href="' . $url . '" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:0.3rem;padding:0.28rem 0.65rem;margin:0.2rem 0.3rem 0.2rem 0;border-radius:0.45rem;background:rgba(16,185,129,0.14);border:1px solid rgba(16,185,129,0.35);color:#10b981;font-size:0.78rem;font-weight:600;text-decoration:none;">' . $label . ' ↗</a>';
                    })->implode('');

                    return new HtmlString('<div>' . $chips . '</div>');
                })
                ->columnSpanFull(),
            Textarea::make('catatan_prodi')->label('Penjelasan / Evaluasi Diri Prodi')->rows(2)->columnSpanFull(),
            Textarea::make('daftar_tilik')->label('Daftar Tilik Visitasi (Auditor)')->rows(2)->disabled($isUnitPanel)->columnSpanFull(),
            Textarea::make('catatan_auditor')->label('Catatan Penilaian Auditor')->rows(2)->disabled($isUnitPanel)->columnSpanFull(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        $isUnitPanel = Filament::getCurrentPanel()?->getId() === 'unit';

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['butir.kriteria', 'dokumenBukti']))
            ->columns([
                TextColumn::make('butir.kriteria.kode')->label('Krit.')->badge()->color('gray'),
                TextColumn::make('butir.kode')->label('Butir')->weight('semibold')->searchable(),
                TextColumn::make('butir.elemen')->label('Elemen Penilaian')->limit(50)->wrap()->searchable(),
                IconColumn::make('butir.is_syarat_perlu')->label('Syarat')->boolean()->alignCenter(),
                TextColumn::make('skor_otomatis')->label('Auto')->placeholder('—')->alignCenter()->color('info'),
                TextColumn::make('skor_mandiri')->label('Prodi')->placeholder('—')->alignCenter(),
                TextColumn::make('skor_asesor_1')->label('Asesor 1')->placeholder('—')->alignCenter()->toggleable(),
                TextColumn::make('skor_asesor_2')->label('Asesor 2')->placeholder('—')->alignCenter()->toggleable(),
                TextColumn::make('selisih_asesor')
                    ->label('Selisih')
                    ->state(fn (SkorButir $r): ?float => $r->selisihAsesor())
                    ->formatStateUsing(fn (?float $state): string => $state !== null ? number_format($state, 2) : '—')
                    ->badge()
                    ->color(fn (?float $state): string => match (true) {
                        $state === null => 'gray',
                        $state >= 1.0 => 'danger',
                        $state > 0.0 => 'warning',
                        default => 'success',
                    })
                    ->alignCenter()
                    ->toggleable(),
                TextColumn::make('skor_auditor')
                    ->label('Final')
                    ->placeholder('—')
                    ->badge()
                    ->color(fn (?string $state, SkorButir $r): string => match (true) {
                        $r->is_na => 'gray',
                        $state === null => 'gray',
                        (float) $state >= 3.0 => 'success',
                        (float) $state >= 2.0 => 'warning',
                        default => 'danger',
                    })
                    ->formatStateUsing(fn (?string $state, SkorButir $r): string => $r->is_na ? 'N/A' : ($state ?? '—'))
                    ->alignCenter(),
                TextColumn::make('dokumen_bukti_count')->label('Bukti')->counts('dokumenBukti')->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('kriteria')
                    ->label('Kriteria')
                    ->options(fn () => KriteriaInstrumen::where('versi_instrumen_id', $this->ownerRecord->versi_instrumen_id)->orderBy('urutan')->pluck('nama', 'id'))
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('butir', fn ($bq) => $bq->where('kriteria_instrumen_id', $data['value']))
                        : $query),
                TernaryFilter::make('syarat_perlu')
                    ->label('Syarat Perlu')
                    ->queries(
                        true: fn (Builder $query) => $query->whereHas('butir', fn ($bq) => $bq->where('is_syarat_perlu', true)),
                        false: fn (Builder $query) => $query->whereHas('butir', fn ($bq) => $bq->where('is_syarat_perlu', false)),
                    ),
                TernaryFilter::make('selisih_tinggi')
                    ->label('Selisih Asesor ≥ 1.0')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('skor_asesor_1')
                            ->whereNotNull('skor_asesor_2')
                            ->whereRaw('ABS(skor_asesor_1 - skor_asesor_2) >= 1.0'),
                        false: fn (Builder $query) => $query->where(function (Builder $sub): void {
                            $sub->whereNull('skor_asesor_1')
                                ->orWhereNull('skor_asesor_2')
                                ->orWhereRaw('ABS(skor_asesor_1 - skor_asesor_2) < 1.0');
                        }),
                    ),
                TernaryFilter::make('sudah_dinilai')
                    ->label('Skor Final')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('skor_auditor'),
                        false: fn (Builder $query) => $query->whereNull('skor_auditor')->where('is_na', false),
                    ),
            ])
            ->headerActions([
                Action::make('rekonsiliasi_massal')
                    ->label('Rekonsiliasi Massal (Rerata 2 Asesor)')
                    ->icon(Heroicon::OutlinedScale)
                    ->color('warning')
                    ->visible(! $isUnitPanel)
                    ->requiresConfirmation()
                    ->modalHeading('Rekonsiliasi Massal Skor 2 Asesor')
                    ->modalDescription('Seluruh butir yang telah diisi Asesor 1 dan Asesor 2 akan ditetapkan skor finalnya menggunakan nilai rerata, lalu nilai akhir sesi langsung dihitung ulang.')
                    ->action(function (MesinPenilaianService $mesin): void {
                        $butirs = $this->ownerRecord->skorButir()
                            ->whereNotNull('skor_asesor_1')
                            ->whereNotNull('skor_asesor_2')
                            ->get();

                        $jumlah = 0;
                        foreach ($butirs as $sb) {
                            $sb->rekonsiliasi();
                            $jumlah++;
                        }

                        $hasil = $mesin->hitungDanSimpan($this->ownerRecord->fresh());

                        Notification::make()
                            ->title("{$jumlah} butir direkonsiliasi · Nilai {$hasil['nilai_akhir']}")
                            ->body("Prediksi terbaru: {$hasil['prediksi_peringkat']}.")
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('rekonsiliasi_butir')
                    ->label('Rekonsiliasi')
                    ->icon(Heroicon::OutlinedScale)
                    ->color(fn (SkorButir $r): string => $r->perluRekonsiliasi() ? 'danger' : 'warning')
                    ->visible(fn (SkorButir $r): bool => ! $isUnitPanel && $r->skor_asesor_1 !== null && $r->skor_asesor_2 !== null)
                    ->form(fn (SkorButir $r): array => [
                        Placeholder::make('ringkasan_asesor')
                            ->label('Perbandingan Penilaian 2 Asesor')
                            ->content("Asesor 1: {$r->skor_asesor_1} | Asesor 2: {$r->skor_asesor_2} | Selisih: " . number_format((float) $r->selisihAsesor(), 2)),
                        TextInput::make('skor_final')
                            ->label('Skor Final Disepakati (Default Rerata)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(4)
                            ->step(0.25)
                            ->default(round(((float) $r->skor_asesor_1 + (float) $r->skor_asesor_2) / 2, 2))
                            ->required(),
                        Textarea::make('catatan_rekonsiliasi')
                            ->label('Catatan Kesepakatan Rekonsiliasi')
                            ->default($r->catatan_rekonsiliasi)
                            ->rows(2),
                    ])
                    ->action(function (SkorButir $record, array $data): void {
                        $skor = $record->rekonsiliasi((float) $data['skor_final'], $data['catatan_rekonsiliasi'] ?? null);
                        Notification::make()->title("Skor final butir {$record->butir?->kode} ditetapkan: {$skor}")->success()->send();
                    }),
                EditAction::make()
                    ->label('Nilai')
                    ->mutateFormDataUsing(function (array $data): array {
                        if (Filament::getCurrentPanel()?->getId() !== 'unit') {
                            $data['dinilai_oleh'] = auth()->id();
                        }

                        return $data;
                    }),
            ])
            ->defaultSort('id')
            ->paginated([15, 25, 50, 100]);
    }
}
