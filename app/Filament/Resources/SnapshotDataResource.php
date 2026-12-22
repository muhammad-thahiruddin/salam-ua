<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SnapshotDataResource\Pages;
use App\Models\Prodi;
use App\Models\SnapshotData;
use App\Services\MetrikProdiCalculator;
use App\Support\ScopeAksesUnit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SnapshotDataResource extends Resource
{
    protected static ?string $model = SnapshotData::class;

    protected static ?string $slug = 'snapshot-data';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCamera;

    protected static string | UnitEnum | null $navigationGroup = 'Data Induk';

    protected static ?string $navigationLabel = 'Snapshot Data TS';

    protected static ?string $modelLabel = 'Snapshot Data TS';

    protected static ?string $pluralModelLabel = 'Snapshot Data TS';

    protected static ?int $navigationSort = 10;

    public static function getEloquentQuery(): Builder
    {
        return ScopeAksesUnit::terapkanPadaProdi(parent::getEloquentQuery());
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas Snapshot')
                ->columns(3)
                ->schema([
                    TextEntry::make('prodi.nama')->label('Program Studi'),
                    TextEntry::make('tahun_ts')->label('Tahun Sekarang (TS)'),
                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (string $state): string => $state === 'beku' ? 'Beku (Terkunci Akreditasi)' : 'Aktif')
                        ->color(fn (string $state): string => $state === 'beku' ? 'success' : 'warning'),
                    TextEntry::make('nama_snapshot')->label('Nama Snapshot')->columnSpan(2),
                    TextEntry::make('dibekukan_pada')->label('Dibekukan Pada')->dateTime('d M Y H:i')->placeholder('Belum dibekukan'),
                    TextEntry::make('catatan')->label('Catatan')->placeholder('—')->columnSpanFull(),
                ]),
            Section::make('Indikator Kuantitatif Terhitung (Jendela TS-2 s.d. TS)')
                ->schema([
                    KeyValueEntry::make('metrik_json')
                        ->label('')
                        ->keyLabel('Variabel Indikator')
                        ->valueLabel('Nilai Terhitung'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('prodi.kode')->label('Prodi')->badge()->color('gray')->sortable(),
                TextColumn::make('prodi.nama')->label('Program Studi')->searchable(),
                TextColumn::make('tahun_ts')->label('TS')->sortable(),
                TextColumn::make('nama_snapshot')->label('Nama Snapshot')->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'beku' ? 'Beku' : 'Aktif')
                    ->color(fn (string $state): string => $state === 'beku' ? 'success' : 'warning'),
                TextColumn::make('metrik_json.jumlah_dtps')->label('DTPS')->alignCenter(),
                TextColumn::make('metrik_json.persen_dtps_doktor')->label('% S3')->suffix('%')->alignCenter(),
                TextColumn::make('metrik_json.persen_dtps_min_lektor')->label('% ≥Lektor')->suffix('%')->alignCenter(),
                TextColumn::make('metrik_json.rasio_mhs_per_dtps')->label('Rasio Mhs')->alignCenter(),
                TextColumn::make('updated_at')->label('Diperbarui')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('prodi_id')
                    ->label('Program Studi')
                    ->relationship('prodi', 'nama', fn (Builder $query) => ScopeAksesUnit::opsiProdiQuery($query))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')->options(['aktif' => 'Aktif', 'beku' => 'Beku']),
            ])
            ->headerActions([
                Action::make('buat_snapshot')
                    ->label('Buat Snapshot TS Baru')
                    ->icon(Heroicon::OutlinedCamera)
                    ->color('primary')
                    ->form([
                        Select::make('prodi_id')
                            ->label('Program Studi')
                            ->options(fn () => ScopeAksesUnit::opsiProdiQuery(Prodi::query())->orderBy('nama')->pluck('nama', 'id'))
                            ->searchable()
                            ->default(fn () => auth()->user()?->prodi_id)
                            ->required(),
                        TextInput::make('tahun_ts')
                            ->label('Tahun Sekarang (TS)')
                            ->numeric()
                            ->default((int) now()->year)
                            ->required(),
                        TextInput::make('nama_snapshot')
                            ->label('Nama Snapshot')
                            ->placeholder('Contoh: Persiapan Akreditasi LAM INFOKOM 2026')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('catatan')->label('Catatan')->rows(2),
                        Toggle::make('bekukan')->label('Langsung bekukan (kunci angka untuk akreditasi)'),
                    ])
                    ->action(function (array $data, MetrikProdiCalculator $calc): void {
                        $prodi = Prodi::findOrFail($data['prodi_id']);
                        $calc->buatSnapshot(
                            $prodi,
                            (int) $data['tahun_ts'],
                            $data['nama_snapshot'],
                            auth()->user(),
                            $data['catatan'] ?? null,
                            (bool) ($data['bekukan'] ?? false),
                        );

                        Notification::make()
                            ->title('Snapshot Berhasil Dibuat')
                            ->body("Metrik TS {$data['tahun_ts']} untuk {$prodi->nama} telah dihitung.")
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label('Metrik'),
                Action::make('segarkan')
                    ->label('Segarkan')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('info')
                    ->visible(fn (SnapshotData $r): bool => ! $r->isBeku())
                    ->action(function (SnapshotData $record, MetrikProdiCalculator $calc): void {
                        $calc->segarkanSnapshot($record);
                        Notification::make()->title('Metrik Snapshot Diperbarui')->success()->send();
                    }),
                Action::make('bekukan')
                    ->label('Bekukan')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Bekukan Snapshot Data?')
                    ->modalDescription('Setelah dibekukan, angka metrik pada snapshot ini dikunci permanen sebagai acuan akreditasi/asesor.')
                    ->visible(fn (SnapshotData $r): bool => ! $r->isBeku())
                    ->action(function (SnapshotData $record, MetrikProdiCalculator $calc): void {
                        $calc->bekukanSnapshot($record);
                        Notification::make()->title('Snapshot Dibekukan')->success()->send();
                    }),
                DeleteAction::make()->visible(fn (SnapshotData $r): bool => ! $r->isBeku()),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSnapshotData::route('/'),
            'view' => Pages\ViewSnapshotData::route('/{record}'),
        ];
    }
}
