<?php

namespace App\Filament\Resources;

use App\Enums\JenisAkreditasi;
use App\Enums\PeringkatAkreditasi;
use App\Filament\Resources\StatusAkreditasiResource\Pages;
use App\Models\StatusAkreditasi;
use App\Services\NotifikasiMutuService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class StatusAkreditasiResource extends Resource
{
    protected static ?string $model = StatusAkreditasi::class;

    protected static ?string $slug = 'status-akreditasis';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string | UnitEnum | null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Status Akreditasi';

    protected static ?string $modelLabel = 'Status Akreditasi';

    protected static ?string $pluralModelLabel = 'Status Akreditasi';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'nomor_sk';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Surat Keputusan Akreditasi')
                    ->columns(2)
                    ->schema([
                        Select::make('jenis')
                            ->label('Jenis Akreditasi')
                            ->options(JenisAkreditasi::class)
                            ->default(JenisAkreditasi::Prodi)
                            ->required()
                            ->live()
                            ->native(false),
                        Select::make('lembaga_akreditasi_id')
                            ->label('Lembaga Akreditasi')
                            ->relationship('lembagaAkreditasi', 'singkatan')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('prodi_id')
                            ->label('Program Studi')
                            ->relationship('prodi', 'nama')
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => ($get('jenis') instanceof JenisAkreditasi ? $get('jenis')->value : $get('jenis')) !== JenisAkreditasi::Institusi->value)
                            ->required(fn (Get $get): bool => ($get('jenis') instanceof JenisAkreditasi ? $get('jenis')->value : $get('jenis')) === JenisAkreditasi::Prodi->value)
                            ->columnSpanFull(),
                        Select::make('peringkat')
                            ->label('Peringkat Akreditasi')
                            ->options(PeringkatAkreditasi::class)
                            ->required()
                            ->native(false),
                        TextInput::make('nomor_sk')
                            ->label('Nomor SK')
                            ->required()
                            ->maxLength(255),
                        DatePicker::make('tanggal_sk')
                            ->label('Tanggal SK')
                            ->required()
                            ->native(false),
                        DatePicker::make('berlaku_sampai')
                            ->label('Berlaku Sampai')
                            ->required()
                            ->afterOrEqual('tanggal_sk')
                            ->native(false),
                        FileUpload::make('file_sk')
                            ->label('Berkas SK (PDF)')
                            ->disk('local')
                            ->directory('sk-akreditasi')
                            ->visibility('private')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(10240)
                            ->openable()
                            ->downloadable()
                            ->helperText('Format PDF, maksimal 10 MB. Disimpan pada penyimpanan privat.')
                            ->columnSpanFull(),
                        Textarea::make('catatan')
                            ->label('Catatan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('jenis')
                    ->label('Jenis')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('prodi.nama')
                    ->label('Program Studi / Institusi')
                    ->default('Universitas Annuqayah (APT)')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('lembagaAkreditasi.singkatan')
                    ->label('Lembaga')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('peringkat')
                    ->label('Peringkat')
                    ->badge()
                    ->sortable(),
                TextColumn::make('nomor_sk')
                    ->label('Nomor SK')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn (StatusAkreditasi $record): string => $record->nomor_sk),
                TextColumn::make('berlaku_sampai')
                    ->label('Berlaku Sampai')
                    ->date('d M Y')
                    ->badge()
                    ->color(fn (StatusAkreditasi $record): string => $record->warnaPeringatan())
                    ->description(fn (StatusAkreditasi $record): string => $record->labelPeringatan())
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('jenis')
                    ->label('Jenis')
                    ->options(JenisAkreditasi::class),
                SelectFilter::make('lembaga_akreditasi_id')
                    ->label('Lembaga Akreditasi')
                    ->relationship('lembagaAkreditasi', 'singkatan')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('peringkat')
                    ->label('Peringkat')
                    ->options(PeringkatAkreditasi::class),
            ])
            ->recordActions([
                Action::make('kirim_peringatan_sk')
                    ->label('Kirim Peringatan')
                    ->icon(Heroicon::OutlinedBellAlert)
                    ->color('warning')
                    ->action(function (StatusAkreditasi $record, NotifikasiMutuService $notif): void {
                        $jumlah = $notif->kirimPeringatanSk($record);
                        Notification::make()
                            ->title("Peringatan SK dikirim ke {$jumlah} pengelola")
                            ->body('Tersimpan di Notifikasi In-App & Log WhatsApp Gateway.')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('berlaku_sampai');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStatusAkreditasis::route('/'),
            'create' => Pages\CreateStatusAkreditasi::route('/create'),
            'edit' => Pages\EditStatusAkreditasi::route('/{record}/edit'),
        ];
    }
}
