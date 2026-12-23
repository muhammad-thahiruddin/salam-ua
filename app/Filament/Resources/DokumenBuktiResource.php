<?php

namespace App\Filament\Resources;

use App\Enums\CakupanBukti;
use App\Enums\KategoriBukti;
use App\Enums\KerahasiaanBukti;
use App\Enums\StatusValidasiBukti;
use App\Enums\TipePenyimpananBukti;
use App\Filament\Resources\DokumenBuktiResource\Pages;
use App\Filament\Resources\DokumenBuktiResource\RelationManagers\VersiRelationManager;
use App\Models\ButirInstrumen;
use App\Models\DokumenBukti;
use App\Models\LembagaAkreditasi;
use App\Models\Prodi;
use App\Services\CekTautanBuktiService;
use App\Support\ScopeAksesUnit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class DokumenBuktiResource extends Resource
{
    protected static ?string $model = DokumenBukti::class;

    protected static ?string $slug = 'bank-bukti';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedFolderOpen;

    protected static string | UnitEnum | null $navigationGroup = 'Bank Bukti';

    protected static ?string $navigationLabel = 'Dokumen Bukti (Eviden)';

    protected static ?string $modelLabel = 'Dokumen Bukti';

    protected static ?string $pluralModelLabel = 'Bank Bukti';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'judul';

    public static function getEloquentQuery(): Builder
    {
        return ScopeAksesUnit::terapkanPadaBukti(
            parent::getEloquentQuery()->with(['versiAktif', 'standarSpmi', 'tagButir.lembagaAkreditasi'])
        );
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Metadata Dokumen Bukti')
                ->columns(2)
                ->schema([
                    TextInput::make('kode_bukti')
                        ->label('Kode Bukti')
                        ->placeholder('Otomatis (contoh: BKT-2026-0001)')
                        ->maxLength(40)
                        ->unique(ignoreRecord: true),
                    TextInput::make('tahun')
                        ->label('Tahun / TS')
                        ->numeric()
                        ->default((int) now()->year)
                        ->required(),
                    TextInput::make('judul')
                        ->label('Judul Dokumen Bukti')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Select::make('kategori')
                        ->label('Kategori Dokumen')
                        ->options(KategoriBukti::class)
                        ->required()
                        ->native(false),
                    Select::make('kerahasiaan')
                        ->label('Tingkat Kerahasiaan')
                        ->options(KerahasiaanBukti::class)
                        ->default(KerahasiaanBukti::Asesor)
                        ->required()
                        ->native(false),
                    Select::make('cakupan')
                        ->label('Cakupan Pewarisan Bukti')
                        ->options(CakupanBukti::class)
                        ->default(fn (): CakupanBukti => auth()->user()?->prodi_id ? CakupanBukti::Prodi : CakupanBukti::Universitas)
                        ->required()
                        ->live()
                        ->native(false),
                    Select::make('unit_id')
                        ->label('Unit / Fakultas Pemilik')
                        ->relationship('unit', 'nama')
                        ->searchable()
                        ->preload()
                        ->default(fn () => auth()->user()?->unit_id),
                    Select::make('prodi_id')
                        ->label('Program Studi')
                        ->relationship('prodi', 'nama', fn (Builder $query) => ScopeAksesUnit::opsiProdiQuery($query))
                        ->searchable()
                        ->preload()
                        ->default(fn () => auth()->user()?->prodi_id)
                        ->visible(fn (Get $get): bool => ($get('cakupan') instanceof CakupanBukti ? $get('cakupan')->value : $get('cakupan')) === CakupanBukti::Prodi->value)
                        ->required(fn (Get $get): bool => ($get('cakupan') instanceof CakupanBukti ? $get('cakupan')->value : $get('cakupan')) === CakupanBukti::Prodi->value)
                        ->columnSpanFull(),
                    DatePicker::make('tanggal_terbit')->label('Tanggal Terbit')->native(false),
                    DatePicker::make('berlaku_sampai')->label('Berlaku Sampai')->native(false),
                    Textarea::make('deskripsi')->label('Keterangan Singkat')->rows(2)->columnSpanFull(),
                ]),

            Section::make('Penandaan Banyak-ke-Banyak (Standar SPMI & Butir LAM)')
                ->description('Satu dokumen bukti dapat ditautkan ke beberapa Standar SPMI sekaligus butir lintas LAM.')
                ->schema([
                    Select::make('standarSpmi')
                        ->label('Standar SPMI Terkait (Permen 39/2025 + Tambahan)')
                        ->multiple()
                        ->relationship('standarSpmi', 'nama')
                        ->getOptionLabelFromRecordUsing(fn ($record): string => "{$record->kode} — {$record->nama}")
                        ->searchable()
                        ->preload(),
                    Repeater::make('tagButir')
                        ->label('Tag Kode Butir LAM (Opsional)')
                        ->relationship()
                        ->columns(3)
                        ->schema([
                            Select::make('lembaga_akreditasi_id')
                                ->label('Lembaga Akreditasi')
                                ->options(fn () => LembagaAkreditasi::orderBy('singkatan')->pluck('singkatan', 'id'))
                                ->searchable()
                                ->live()
                                ->required(),
                            Select::make('kode_butir')
                                ->label('Kode Butir / Elemen')
                                ->options(function (Get $get): array {
                                    $lamId = $get('lembaga_akreditasi_id');
                                    if (! $lamId) {
                                        return [];
                                    }

                                    return ButirInstrumen::query()
                                        ->whereHas('kriteria.versiInstrumen', fn (Builder $query) => $query
                                            ->where('lembaga_akreditasi_id', $lamId)
                                            ->where('aktif', true))
                                        ->with('kriteria')
                                        ->orderBy('kriteria_instrumen_id')
                                        ->orderBy('urutan')
                                        ->get()
                                        ->unique('kode')
                                        ->mapWithKeys(fn (ButirInstrumen $butir): array => [
                                            $butir->kode => "{$butir->kode} — " . str($butir->elemen)->limit(65)->toString(),
                                        ])
                                        ->all();
                                })
                                ->searchable()
                                ->placeholder('Pilih lembaga dulu, lalu cari kode butir (mis. 1.2.A)')
                                ->required(),
                            TextInput::make('keterangan')
                                ->label('Catatan Singkat')
                                ->maxLength(255),
                        ])
                        ->addActionLabel('Tambah Tag Butir LAM')
                        ->defaultItems(0),
                ]),

            Section::make('Berkas / Tautan Versi Awal (Penyimpanan Hybrid)')
                ->description('Unggah berkas inti ke server (maks. 20 MB) atau tempel tautan Google Drive untuk berkas besar. Revisi berikutnya dapat ditambahkan lewat tab Riwayat Versi.')
                ->visibleOn('create')
                ->columns(2)
                ->schema([
                    Select::make('v1_tipe_penyimpanan')
                        ->label('Mode Penyimpanan')
                        ->options(TipePenyimpananBukti::class)
                        ->default(TipePenyimpananBukti::Upload)
                        ->live()
                        ->required()
                        ->native(false)
                        ->columnSpanFull(),
                    FileUpload::make('v1_path_file')
                        ->label('Unggah Berkas (PDF / Dokumen / Gambar, maks. 20 MB)')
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
                        ->visible(fn (Get $get): bool => ($get('v1_tipe_penyimpanan') instanceof TipePenyimpananBukti ? $get('v1_tipe_penyimpanan')->value : $get('v1_tipe_penyimpanan')) === TipePenyimpananBukti::Upload->value)
                        ->required(fn (Get $get): bool => ($get('v1_tipe_penyimpanan') instanceof TipePenyimpananBukti ? $get('v1_tipe_penyimpanan')->value : $get('v1_tipe_penyimpanan')) === TipePenyimpananBukti::Upload->value)
                        ->columnSpanFull(),
                    TextInput::make('v1_url_eksternal')
                        ->label('Tautan Google Drive / Repositori')
                        ->url()
                        ->placeholder('https://drive.google.com/file/d/...')
                        ->visible(fn (Get $get): bool => ($get('v1_tipe_penyimpanan') instanceof TipePenyimpananBukti ? $get('v1_tipe_penyimpanan')->value : $get('v1_tipe_penyimpanan')) === TipePenyimpananBukti::GoogleDrive->value)
                        ->required(fn (Get $get): bool => ($get('v1_tipe_penyimpanan') instanceof TipePenyimpananBukti ? $get('v1_tipe_penyimpanan')->value : $get('v1_tipe_penyimpanan')) === TipePenyimpananBukti::GoogleDrive->value)
                        ->columnSpanFull(),
                    TextInput::make('v1_catatan_perubahan')
                        ->label('Catatan Versi 1')
                        ->default('Unggahan awal')
                        ->maxLength(255)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode_bukti')
                    ->label('Kode')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('judul')
                    ->label('Judul Dokumen')
                    ->searchable()
                    ->wrap()
                    ->description(fn (DokumenBukti $r): string => $r->kategori->getLabel() . ' · Tahun ' . $r->tahun),
                TextColumn::make('cakupan')
                    ->label('Cakupan')
                    ->badge()
                    ->formatStateUsing(fn (CakupanBukti $state, DokumenBukti $r): string => match ($state) {
                        CakupanBukti::Universitas => 'Universitas',
                        CakupanBukti::Fakultas => 'UPPS: ' . ($r->unit?->kode ?? '—'),
                        CakupanBukti::Prodi => 'Prodi: ' . ($r->prodi?->kode ?? '—'),
                    })
                    ->sortable(),
                TextColumn::make('standarSpmi.kode')
                    ->label('Tag SPMI')
                    ->badge()
                    ->color('info')
                    ->placeholder('Belum ditag'),
                TextColumn::make('versiAktif.tipe_penyimpanan')
                    ->label('Penyimpanan')
                    ->badge()
                    ->formatStateUsing(fn (?TipePenyimpananBukti $state, DokumenBukti $r): string => match ($state) {
                        TipePenyimpananBukti::Upload => 'Server (v' . ($r->versiAktif?->nomor_versi ?? 1) . ')',
                        TipePenyimpananBukti::GoogleDrive => 'Drive (v' . ($r->versiAktif?->nomor_versi ?? 1) . ')',
                        default => 'Belum ada file',
                    })
                    ->color(fn (?TipePenyimpananBukti $state, DokumenBukti $r): string => $r->versiAktif?->status_tautan === 'rusak' ? 'danger' : ($state ? 'primary' : 'gray')),
                TextColumn::make('status_validasi')
                    ->label('Status Validasi')
                    ->badge()
                    ->description(fn (DokumenBukti $r): ?string => $r->catatan_validasi ? str($r->catatan_validasi)->limit(45)->toString() : null)
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status_validasi')->label('Status Validasi')->options(StatusValidasiBukti::class),
                SelectFilter::make('cakupan')->label('Cakupan')->options(CakupanBukti::class),
                SelectFilter::make('kategori')->label('Kategori')->options(KategoriBukti::class),
                SelectFilter::make('prodi_id')
                    ->label('Program Studi')
                    ->options(fn () => ScopeAksesUnit::opsiProdiQuery(Prodi::query())->orderBy('nama')->pluck('nama', 'id'))
                    ->searchable(),
                SelectFilter::make('standarSpmi')
                    ->label('Standar SPMI')
                    ->relationship('standarSpmi', 'kode')
                    ->preload(),
            ])
            ->recordActions([
                Action::make('lihat_berkas')
                    ->label('Lihat Berkas')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->visible(fn (DokumenBukti $record): bool => $record->versiAktif !== null && (filled($record->versiAktif->path_file) || filled($record->versiAktif->url_eksternal)))
                    ->url(fn (DokumenBukti $record): string => route('dokumen-bukti.berkas', ['bukti' => $record->id]))
                    ->openUrlInNewTab(),
                Action::make('ajukan')
                    ->label('Ajukan')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (DokumenBukti $r): bool => in_array($r->status_validasi, [StatusValidasiBukti::Draf, StatusValidasiBukti::Ditolak], true))
                    ->action(function (DokumenBukti $record): void {
                        $record->ajukanKeUpm();
                        Notification::make()->title('Bukti diajukan untuk validasi UPM')->success()->send();
                    }),
                Action::make('validasi_upm')
                    ->label('Validasi UPM')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('info')
                    ->form([
                        Textarea::make('catatan')->label('Catatan Validasi (Opsional)')->rows(2),
                    ])
                    ->visible(fn (DokumenBukti $r): bool => $r->status_validasi === StatusValidasiBukti::DiajukanGpm && auth()->user() !== null && $r->dapatDivalidasiOleh(auth()->user()))
                    ->action(function (DokumenBukti $record, array $data): void {
                        $record->validasiUpm(auth()->user(), $data['catatan'] ?? null);
                        Notification::make()->title('Bukti divalidasi UPM')->success()->send();
                    }),
                Action::make('verifikasi_lpm')
                    ->label('Verifikasi LPM')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->color('success')
                    ->form([
                        Textarea::make('catatan')->label('Catatan Verifikasi (Opsional)')->rows(2),
                    ])
                    ->visible(fn (DokumenBukti $r): bool => $r->status_validasi === StatusValidasiBukti::DivalidasiUpm && auth()->user() !== null && $r->dapatDivalidasiOleh(auth()->user()))
                    ->action(function (DokumenBukti $record, array $data): void {
                        $record->verifikasiLpm(auth()->user(), $data['catatan'] ?? null);
                        Notification::make()->title('Bukti terverifikasi LPM (siap Portal Asesor)')->success()->send();
                    }),
                Action::make('tolak')
                    ->label('Revisi')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->form([
                        Textarea::make('alasan')->label('Alasan / Catatan Perbaikan')->required()->rows(3),
                    ])
                    ->visible(fn (DokumenBukti $r): bool => in_array($r->status_validasi, [StatusValidasiBukti::DiajukanGpm, StatusValidasiBukti::DivalidasiUpm], true) && auth()->user() !== null && $r->dapatDivalidasiOleh(auth()->user()))
                    ->action(function (DokumenBukti $record, array $data): void {
                        $record->tolak(auth()->user(), $data['alasan']);
                        Notification::make()->title('Bukti dikembalikan untuk revisi')->warning()->send();
                    }),
                Action::make('cek_tautan')
                    ->label('Cek Tautan')
                    ->icon(Heroicon::OutlinedLink)
                    ->color('gray')
                    ->visible(fn (DokumenBukti $r): bool => $r->versiAktif?->tipe_penyimpanan === TipePenyimpananBukti::GoogleDrive)
                    ->action(function (DokumenBukti $record, CekTautanBuktiService $svc): void {
                        $status = $svc->periksa($record->versiAktif);
                        Notification::make()
                            ->title($status === 'aktif' ? 'Tautan Aktif' : 'Tautan Rusak / Tidak Dapat Diakses')
                            ->color($status === 'aktif' ? 'success' : 'danger')
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            VersiRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDokumenBuktis::route('/'),
            'create' => Pages\CreateDokumenBukti::route('/create'),
            'edit' => Pages\EditDokumenBukti::route('/{record}/edit'),
        ];
    }
}
