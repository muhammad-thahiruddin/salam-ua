<?php

namespace App\Filament\Resources;

use App\Enums\JenisSesiPenilaian;
use App\Enums\StatusSesiPenilaian;
use App\Filament\Resources\SesiPenilaianResource\Pages;
use App\Filament\Resources\SesiPenilaianResource\RelationManagers\PenilaiRelationManager;
use App\Filament\Resources\SesiPenilaianResource\RelationManagers\SkorButirRelationManager;
use App\Filament\Resources\SesiPenilaianResource\RelationManagers\TemuanRelationManager;
use App\Models\Prodi;
use App\Models\SesiPenilaian;
use App\Models\SnapshotData;
use App\Models\VersiInstrumen;
use App\Services\AsistenMutuService;
use App\Services\DokumenPdfService;
use App\Services\MesinPenilaianService;
use App\Support\ScopeAksesUnit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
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

class SesiPenilaianResource extends Resource
{
    protected static ?string $model = SesiPenilaian::class;

    protected static ?string $slug = 'sesi-penilaian';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string | UnitEnum | null $navigationGroup = 'Audit Mutu Internal';

    protected static ?string $navigationLabel = 'Sesi AMI & Lembar Kerja';

    protected static ?string $modelLabel = 'Sesi Penilaian';

    protected static ?string $pluralModelLabel = 'Sesi AMI & Penilaian';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['prodi.unit', 'versiInstrumen.lembagaAkreditasi', 'siklusAmi']);
        $panelId = Filament::getCurrentPanel()?->getId();
        $user = auth()->user();

        if ($panelId === 'audit' && $user && ! $user->hasAnyRole(['super_admin', 'lpm'])) {
            return $query->whereHas('penilai', fn (Builder $q) => $q->where('user_id', $user->id));
        }

        if ($panelId === 'unit') {
            return ScopeAksesUnit::terapkanPadaProdi($query);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas Sesi Penilaian / AMI')
                ->columns(2)
                ->schema([
                    Select::make('siklus_ami_id')
                        ->label('Siklus AMI (Opsional untuk Simulasi)')
                        ->relationship('siklusAmi', 'nama')
                        ->searchable()
                        ->preload(),
                    Select::make('jenis')
                        ->label('Jenis Sesi')
                        ->options(JenisSesiPenilaian::class)
                        ->default(JenisSesiPenilaian::Ami)
                        ->required()
                        ->native(false),
                    Select::make('prodi_id')
                        ->label('Program Studi')
                        ->relationship('prodi', 'nama', fn (Builder $query) => ScopeAksesUnit::opsiProdiQuery($query))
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
                            $versi = VersiInstrumen::where('lembaga_akreditasi_id', $prodi->lembaga_akreditasi_id)
                                ->where('aktif', true)
                                ->latest('id')
                                ->first();
                            if ($versi) {
                                $set('versi_instrumen_id', $versi->id);
                            }
                        })
                        ->required(),
                    Select::make('versi_instrumen_id')
                        ->label('Versi Instrumen LAM')
                        ->relationship('versiInstrumen', 'nama')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('snapshot_data_id')
                        ->label('Snapshot Data TS (Untuk Rumus Otomatis)')
                        ->options(fn (Get $get) => $get('prodi_id')
                            ? SnapshotData::where('prodi_id', $get('prodi_id'))->orderByDesc('tahun_ts')->pluck('nama_snapshot', 'id')
                            : SnapshotData::orderByDesc('id')->pluck('nama_snapshot', 'id'))
                        ->searchable()
                        ->placeholder('Pilih Snapshot TS (opsional)'),
                    Select::make('status')
                        ->label('Tahap Sesi')
                        ->options(StatusSesiPenilaian::class)
                        ->default(StatusSesiPenilaian::EvaluasiDiri)
                        ->required()
                        ->native(false),
                ]),
            Section::make('Jadwal Visitasi & Hasil Evaluasi')
                ->columns(3)
                ->schema([
                    DatePicker::make('tanggal_visitasi')->label('Tanggal Visitasi')->native(false),
                    Select::make('sesi_waktu')
                        ->label('Sesi Waktu')
                        ->options(['pagi' => 'Sesi Pagi (07.30–12.00)', 'siang' => 'Sesi Siang (13.00–17.30)'])
                        ->native(false),
                    TextInput::make('lokasi')->label('Lokasi / Ruang Visitasi')->maxLength(255),
                    Placeholder::make('ringkasan_nilai')
                        ->label('Nilai Akhir & Prediksi Peringkat')
                        ->content(fn (?SesiPenilaian $record): string => $record && $record->nilai_akhir !== null
                            ? "{$record->nilai_akhir} — {$record->prediksi_peringkat}"
                            : 'Belum dihitung (klik tombol "Hitung Skor & Prediksi")')
                        ->visibleOn('edit')
                        ->columnSpan(2),
                    Placeholder::make('ringkasan_syarat')
                        ->label('Status Syarat Perlu')
                        ->content(function (?SesiPenilaian $record): string {
                            $h = $record?->hasil_evaluasi_json;
                            if (! is_array($h)) {
                                return '—';
                            }
                            $g1 = count($h['gagal_syarat_perlu'] ?? []);
                            $g2 = count($h['gagal_kriteria_kunci'] ?? []);

                            return ($g1 === 0 && $g2 === 0)
                                ? 'LULUS semua syarat perlu & kriteria kunci'
                                : "{$g1} butir syarat perlu & {$g2} kriteria kunci belum lulus";
                        })
                        ->visibleOn('edit'),
                    Textarea::make('catatan_umum')->label('Catatan Umum / Rekomendasi')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('siklusAmi.kode')->label('Siklus')->badge()->color('gray')->placeholder('Simulasi')->sortable(),
                TextColumn::make('prodi.nama')
                    ->label('Program Studi')
                    ->searchable()
                    ->sortable()
                    ->description(fn (SesiPenilaian $r): string => ($r->prodi?->unit?->kode ?? '') . ' · ' . ($r->versiInstrumen?->lembagaAkreditasi?->singkatan ?? '')),
                TextColumn::make('jenis')->label('Jenis')->badge(),
                TextColumn::make('tanggal_visitasi')
                    ->label('Visitasi')
                    ->date('d M Y')
                    ->placeholder('Belum dijadwal')
                    ->description(fn (SesiPenilaian $r): ?string => $r->sesi_waktu ? 'Sesi ' . ucfirst($r->sesi_waktu) : null)
                    ->sortable(),
                TextColumn::make('status')->label('Tahap')->badge()->sortable(),
                TextColumn::make('nilai_akhir')->label('Nilai')->numeric(2)->placeholder('—')->alignCenter()->weight('bold'),
                TextColumn::make('prediksi_peringkat')
                    ->label('Prediksi Peringkat')
                    ->badge()
                    ->placeholder('Belum dihitung')
                    ->color(fn (?string $state): string => match (true) {
                        $state === null => 'gray',
                        str_contains($state, 'Unggul') => 'success',
                        str_contains($state, 'Tidak') => 'danger',
                        default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('siklus_ami_id')->label('Siklus AMI')->relationship('siklusAmi', 'nama')->preload(),
                SelectFilter::make('jenis')->label('Jenis')->options(JenisSesiPenilaian::class),
                SelectFilter::make('status')->label('Tahap')->options(StatusSesiPenilaian::class),
            ])
            ->recordActions([
                EditAction::make()->label('Lembar Kerja'),
                Action::make('hitung')
                    ->label('Hitung')
                    ->icon(Heroicon::OutlinedCalculator)
                    ->color('info')
                    ->action(function (SesiPenilaian $record, MesinPenilaianService $mesin): void {
                        $hasil = $mesin->hitungDanSimpan($record);
                        Notification::make()
                            ->title("Nilai: {$hasil['nilai_akhir']} · {$hasil['prediksi_peringkat']}")
                            ->body("Terisi {$hasil['butir_terisi']}/{$hasil['butir_aktif']} butir. Gagal syarat perlu: " . count($hasil['gagal_syarat_perlu']) . ', gagal kriteria kunci: ' . count($hasil['gagal_kriteria_kunci']) . '.')
                            ->color(str_contains($hasil['prediksi_peringkat'], 'Unggul') ? 'success' : 'warning')
                            ->send();
                    }),
                Action::make('asisten_mutu')
                    ->label('Asisten Mutu')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->color('primary')
                    ->modalHeading('Analisis Kesenjangan & Saran RTL (Asisten Mutu)')
                    ->modalSubmitActionLabel('Simpan Ringkasan ke Catatan Sesi')
                    ->form(function (SesiPenilaian $record, AsistenMutuService $asisten): array {
                        $analisis = $asisten->analisisKesenjanganSesi($record);
                        $rtl = $asisten->ringkasTemuanDanSaranRtl($record);
                        $modeLabel = $analisis['mode'] === 'gemini_ai' ? 'Gemini AI' : 'Analisis Heuristik Lokal (Offline-Ready)';

                        return [
                            Placeholder::make('mode_info')
                                ->label('Mode Analisis')
                                ->content($modeLabel),
                            Textarea::make('ringkasan_analisis')
                                ->label('Analisis Kesenjangan & Prioritas Perbaikan')
                                ->default($analisis['ringkasan_teks'])
                                ->rows(8)
                                ->required(),
                            Textarea::make('ringkasan_rtl')
                                ->label('Ringkasan Temuan & Usulan RTL/PTK')
                                ->default($rtl)
                                ->rows(6),
                        ];
                    })
                    ->action(function (SesiPenilaian $record, array $data): void {
                        $gabungan = trim(($data['ringkasan_analisis'] ?? '') . "\n\n" . ($data['ringkasan_rtl'] ?? ''));
                        $record->update(['catatan_umum' => $gabungan]);
                        Notification::make()->title('Ringkasan Asisten Mutu disimpan ke Catatan Sesi')->success()->send();
                    }),
                Action::make('pdf_ba')
                    ->label('BA PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('success')
                    ->action(fn (SesiPenilaian $record, DokumenPdfService $pdf) => $pdf->beritaAcaraAmi($record)),
                Action::make('pdf_temuan')
                    ->label('Temuan PDF')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->color('gray')
                    ->action(fn (SesiPenilaian $record, DokumenPdfService $pdf) => $pdf->formulirTemuan($record)),
                DeleteAction::make()->visible(fn (): bool => Filament::getCurrentPanel()?->getId() === 'admin'),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            SkorButirRelationManager::class,
            PenilaiRelationManager::class,
            TemuanRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSesiPenilaians::route('/'),
            'create' => Pages\CreateSesiPenilaian::route('/create'),
            'edit' => Pages\EditSesiPenilaian::route('/{record}/edit'),
        ];
    }
}
