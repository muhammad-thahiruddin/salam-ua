<?php

namespace App\Filament\Resources;

use App\Enums\TahapAkreditasi;
use App\Filament\Resources\PengajuanAkreditasiResource\Pages;
use App\Filament\Resources\PengajuanAkreditasiResource\RelationManagers\AksesAsesorRelationManager;
use App\Filament\Resources\PengajuanAkreditasiResource\RelationManagers\KlarifikasiRelationManager;
use App\Models\PengajuanAkreditasi;
use App\Models\Prodi;
use App\Models\SesiPenilaian;
use App\Models\SnapshotData;
use App\Models\VersiInstrumen;
use App\Services\AsistenMutuService;
use App\Services\DrafLedService;
use App\Services\LkpsExcelService;
use App\Services\PaketBuktiZipService;
use App\Support\ScopeAksesUnit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PengajuanAkreditasiResource extends Resource
{
    protected static ?string $model = PengajuanAkreditasi::class;

    protected static ?string $slug = 'pengajuan-akreditasi';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedStar;

    protected static string | UnitEnum | null $navigationGroup = 'Akreditasi & Simulasi';

    protected static ?string $navigationLabel = 'Akreditasi & Portal Asesor';

    protected static ?string $modelLabel = 'Pengajuan Akreditasi';

    protected static ?string $pluralModelLabel = 'Akreditasi & Portal Asesor';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['prodi', 'lembagaAkreditasi', 'versiInstrumen', 'snapshotData']);

        if (Filament::getCurrentPanel()?->getId() === 'unit') {
            return ScopeAksesUnit::terapkanPadaProdi($query);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Pengajuan Akreditasi')
                ->columns(2)
                ->schema([
                    TextInput::make('kode')
                        ->label('Kode Pengajuan')
                        ->placeholder('Otomatis (mis. AKR-TI-2026-01)')
                        ->maxLength(40)
                        ->unique(ignoreRecord: true),
                    TextInput::make('tahun_ts')->label('Tahun Sekarang (TS)')->numeric()->default((int) now()->year)->required(),
                    Select::make('prodi_id')
                        ->label('Program Studi (Kosongkan untuk APT Institusi)')
                        ->relationship('prodi', 'nama', fn (Builder $q) => ScopeAksesUnit::opsiProdiQuery($q))
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function ($state, Set $set): void {
                            if (! $state) {
                                return;
                            }
                            $prodi = Prodi::find($state);
                            if (! $prodi) {
                                return;
                            }
                            $set('lembaga_akreditasi_id', $prodi->lembaga_akreditasi_id);
                            $versi = VersiInstrumen::where('lembaga_akreditasi_id', $prodi->lembaga_akreditasi_id)
                                ->where('aktif', true)
                                ->latest('id')
                                ->first();
                            if ($versi) {
                                $set('versi_instrumen_id', $versi->id);
                            }
                        }),
                    Select::make('lembaga_akreditasi_id')
                        ->label('Lembaga Akreditasi')
                        ->relationship('lembagaAkreditasi', 'singkatan')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('versi_instrumen_id')
                        ->label('Versi Instrumen LAM')
                        ->relationship('versiInstrumen', 'nama')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('tahap')
                        ->label('Tahap Akreditasi')
                        ->options(TahapAkreditasi::class)
                        ->default(TahapAkreditasi::Persiapan)
                        ->required()
                        ->native(false),
                    Select::make('snapshot_data_id')
                        ->label('Snapshot Data TS (Disarankan berstatus Beku)')
                        ->options(fn (Get $get) => $get('prodi_id')
                            ? SnapshotData::where('prodi_id', $get('prodi_id'))->orderByDesc('tahun_ts')->pluck('nama_snapshot', 'id')
                            : SnapshotData::orderByDesc('id')->pluck('nama_snapshot', 'id'))
                        ->searchable(),
                    Select::make('sesi_penilaian_id')
                        ->label('Sesi AMI / Simulasi Acuan (Opsional)')
                        ->options(fn (Get $get) => $get('prodi_id')
                            ? SesiPenilaian::where('prodi_id', $get('prodi_id'))->latest('id')->get()->mapWithKeys(fn ($s) => [$s->id => "{$s->jenis->getLabel()} #{$s->id} ({$s->prediksi_peringkat})"])
                            : [])
                        ->searchable(),
                    DatePicker::make('target_submit')->label('Target Submit ke LAM')->native(false),
                    DatePicker::make('tanggal_al')->label('Tanggal Asesmen Lapangan (AL)')->native(false),
                    Textarea::make('catatan')->label('Catatan Strategi / Syarat Unggul')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')->label('Kode')->badge()->color('gray')->searchable(),
                TextColumn::make('prodi.nama')->label('Prodi / Institusi')->default('Universitas Annuqayah (APT)')->searchable(),
                TextColumn::make('lembagaAkreditasi.singkatan')->label('LAM')->badge()->color('info'),
                TextColumn::make('tahun_ts')->label('TS')->sortable(),
                TextColumn::make('tahap')->label('Tahap')->badge()->sortable(),
                TextColumn::make('akses_asesor_count')->label('Asesor')->counts('aksesAsesor')->alignCenter(),
                TextColumn::make('klarifikasi_count')->label('Klarifikasi')->counts('klarifikasi')->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('tahap')->options(TahapAkreditasi::class),
                SelectFilter::make('lembaga_akreditasi_id')->label('LAM')->relationship('lembagaAkreditasi', 'singkatan')->preload(),
            ])
            ->recordActions([
                EditAction::make()->label('Kelola & Asesor'),
                Action::make('unduh_lkps')
                    ->label('LKPS Excel')
                    ->icon(Heroicon::OutlinedTableCells)
                    ->color('info')
                    ->visible(fn (PengajuanAkreditasi $r): bool => $r->prodi_id !== null)
                    ->action(fn (PengajuanAkreditasi $record, LkpsExcelService $svc) => response()->download($svc->buatFileLkps($record->prodi, $record->tahun_ts))),
                Action::make('draf_led_pdf')
                    ->label('Draf LED PDF')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->color('primary')
                    ->action(fn (PengajuanAkreditasi $record, DrafLedService $svc) => $svc->unduhPdf($record)),
                Action::make('draf_led_word')
                    ->label('LED Word')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('gray')
                    ->action(fn (PengajuanAkreditasi $record, DrafLedService $svc) => $svc->unduhWord($record)),
                Action::make('perkaya_led_ai')
                    ->label('Perkaya LED')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->color('warning')
                    ->action(function (PengajuanAkreditasi $record, AsistenMutuService $asisten): void {
                        $hasil = $asisten->perkayaNarasiLed($record);
                        Notification::make()
                            ->title('Draf LED berhasil diperbarui')
                            ->body($hasil['ringkasan'] . ' Narasi otomatis tampil di Portal Asesor & siap diunduh PDF/Word.')
                            ->success()
                            ->send();
                    }),
                Action::make('unduh_zip')
                    ->label('Paket ZIP')
                    ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
                    ->color('success')
                    ->action(fn (PengajuanAkreditasi $record, PaketBuktiZipService $svc) => response()->download($svc->buatPaketZip($record))),
                DeleteAction::make()->visible(fn (): bool => Filament::getCurrentPanel()?->getId() === 'admin'),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            AksesAsesorRelationManager::class,
            KlarifikasiRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPengajuanAkreditasis::route('/'),
            'create' => Pages\CreatePengajuanAkreditasi::route('/create'),
            'edit' => Pages\EditPengajuanAkreditasi::route('/{record}/edit'),
        ];
    }
}
