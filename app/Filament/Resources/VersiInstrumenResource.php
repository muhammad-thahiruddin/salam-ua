<?php

namespace App\Filament\Resources;

use App\Enums\TipeSkoring;
use App\Filament\Resources\VersiInstrumenResource\Pages;
use App\Filament\Resources\VersiInstrumenResource\RelationManagers\KriteriaRelationManager;
use App\Models\VersiInstrumen;
use App\Services\InstrumenExcelService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class VersiInstrumenResource extends Resource
{
    protected static ?string $model = VersiInstrumen::class;

    protected static ?string $slug = 'versi-instrumen';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string | UnitEnum | null $navigationGroup = 'Mesin Instrumen';

    protected static ?string $navigationLabel = 'Versi Instrumen LAM';

    protected static ?string $modelLabel = 'Versi Instrumen';

    protected static ?string $pluralModelLabel = 'Versi Instrumen Multi-LAM';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas Versi Instrumen')
                ->columns(2)
                ->schema([
                    Select::make('lembaga_akreditasi_id')
                        ->label('Lembaga Akreditasi')
                        ->relationship('lembagaAkreditasi', 'singkatan')
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('kode')
                        ->label('Kode Versi')
                        ->required()
                        ->maxLength(60)
                        ->unique(ignoreRecord: true)
                        ->placeholder('Contoh: LAMINFOKOM-IAPS-2.1-S1'),
                    TextInput::make('nama')
                        ->label('Nama Instrumen')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Select::make('jenjang')
                        ->label('Jenjang')
                        ->options(['D3' => 'D3', 'S1' => 'S1', 'S2' => 'S2', 'S3' => 'S3', 'APT' => 'Institusi (APT)'])
                        ->default('S1')
                        ->required()
                        ->native(false),
                    TextInput::make('versi')
                        ->label('Nomor Versi')
                        ->default('1.0')
                        ->required()
                        ->maxLength(30),
                    Select::make('tipe_skoring')
                        ->label('Model Skoring')
                        ->options(TipeSkoring::class)
                        ->default(TipeSkoring::Berbobot400)
                        ->required()
                        ->native(false),
                    TextInput::make('skala_maks')
                        ->label('Skala Maksimal')
                        ->numeric()
                        ->default(400)
                        ->required(),
                    DatePicker::make('berlaku_mulai')->label('Berlaku Mulai')->native(false),
                    Toggle::make('aktif')->label('Versi Aktif')->default(true),
                    Textarea::make('keterangan')->label('Keterangan & Catatan Regulasi')->rows(2)->columnSpanFull(),
                ]),
            Section::make('Aturan Penentuan Peringkat (JSON Rule Engine)')
                ->collapsed()
                ->schema([
                    Textarea::make('aturan_peringkat_json')
                        ->label('Konfigurasi JSON Peringkat')
                        ->rows(10)
                        ->formatStateUsing(fn ($state): string => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : (string) $state)
                        ->dehydrateStateUsing(function (?string $state): ?array {
                            if (blank($state)) {
                                return null;
                            }
                            $decoded = json_decode($state, true);

                            return is_array($decoded) ? $decoded : null;
                        })
                        ->helperText('Variabel tersedia: nilai_akhir, persen_melampaui, rerata_keseluruhan, semua_syarat_perlu_lulus, semua_kriteria_kunci_lulus.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('lembagaAkreditasi.singkatan')->label('LAM')->badge()->color('info')->sortable(),
                TextColumn::make('kode')->label('Kode')->badge()->color('gray')->searchable(),
                TextColumn::make('nama')->label('Nama Instrumen')->searchable()->wrap(),
                TextColumn::make('jenjang')->label('Jenjang')->badge()->color('gray')->alignCenter(),
                TextColumn::make('tipe_skoring')->label('Model Skoring')->wrap(),
                TextColumn::make('butir_count')->label('Butir')->counts('butir')->alignCenter(),
                IconColumn::make('aktif')->label('Aktif')->boolean()->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('lembaga_akreditasi_id')
                    ->label('Lembaga Akreditasi')
                    ->relationship('lembagaAkreditasi', 'singkatan')
                    ->preload(),
                SelectFilter::make('tipe_skoring')->label('Model Skoring')->options(TipeSkoring::class),
            ])
            ->headerActions([
                Action::make('unduh_template')
                    ->label('Unduh Template Excel Instrumen')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn (InstrumenExcelService $svc) => response()->download($svc->buatTemplate())),
            ])
            ->recordActions([
                Action::make('impor_excel')
                    ->label('Impor Butir Excel')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->color('info')
                    ->form([
                        FileUpload::make('berkas')
                            ->label('Berkas Template Instrumen (.xlsx)')
                            ->disk('local')
                            ->directory('impor-instrumen')
                            ->visibility('private')
                            ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                            ->required(),
                    ])
                    ->action(function (VersiInstrumen $record, array $data, InstrumenExcelService $svc): void {
                        $jumlah = $svc->imporKeVersi($record, $data['berkas']);
                        Notification::make()
                            ->title('Impor Instrumen Berhasil')
                            ->body("{$jumlah} butir instrumen berhasil dimasukkan/diperbarui pada {$record->kode}.")
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('id');
    }

    public static function getRelations(): array
    {
        return [
            KriteriaRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVersiInstrumens::route('/'),
            'create' => Pages\CreateVersiInstrumen::route('/create'),
            'edit' => Pages\EditVersiInstrumen::route('/{record}/edit'),
        ];
    }
}
