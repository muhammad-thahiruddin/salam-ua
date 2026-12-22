<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DokumenSpmiResource\Pages;
use App\Models\DokumenSpmi;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class DokumenSpmiResource extends Resource
{
    protected static ?string $model = DokumenSpmi::class;

    protected static ?string $slug = 'dokumen-spmi';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string | UnitEnum | null $navigationGroup = 'PPEPP / SPMI';

    protected static ?string $navigationLabel = '4 Perangkat SPMI';

    protected static ?string $modelLabel = 'Perangkat SPMI';

    protected static ?string $pluralModelLabel = '4 Perangkat SPMI (Berversi)';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('jenis')
                ->label('Jenis Perangkat SPMI')
                ->options([
                    'kebijakan' => '1. Kebijakan SPMI',
                    'manual' => '2. Manual SPMI (PPEPP)',
                    'standar' => '3. Standar SPMI',
                    'formulir' => '4. Formulir SPMI',
                ])
                ->required()
                ->native(false),
            TextInput::make('kode')->label('Kode Dokumen')->required()->maxLength(40)->unique(ignoreRecord: true),
            TextInput::make('judul')->label('Judul Dokumen')->required()->maxLength(255)->columnSpanFull(),
            TextInput::make('versi')->label('Versi')->default('1.0')->required()->maxLength(20),
            TextInput::make('nomor_sk')->label('Nomor SK Penetapan')->maxLength(255),
            DatePicker::make('tanggal_penetapan')->label('Tanggal Penetapan')->native(false),
            Select::make('status')
                ->label('Status Berlaku')
                ->options(['draf' => 'Draf', 'berlaku' => 'Berlaku', 'digantikan' => 'Digantikan (Arsip)'])
                ->default('berlaku')
                ->required()
                ->native(false),
            FileUpload::make('path_file')
                ->label('Unggah Dokumen PDF')
                ->disk('local')
                ->directory('dokumen-spmi')
                ->visibility('private')
                ->acceptedFileTypes(['application/pdf'])
                ->maxSize(20480)
                ->columnSpanFull(),
            TextInput::make('url_eksternal')->label('Atau Tautan Google Drive')->url()->columnSpanFull(),
            Textarea::make('catatan_peningkatan')->label('Riwayat Peningkatan dari Siklus Sebelumnya (Bukti PPEPP)')->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')->label('Kode')->badge()->color('gray')->searchable(),
                TextColumn::make('jenis')->label('Perangkat')->badge()->color('info')->sortable(),
                TextColumn::make('judul')->label('Judul Dokumen')->searchable()->wrap(),
                TextColumn::make('versi')->label('Versi')->badge()->color('primary'),
                TextColumn::make('nomor_sk')->label('Nomor SK')->placeholder('—'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'berlaku' => 'success',
                        'draf' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('jenis')->options(['kebijakan' => 'Kebijakan', 'manual' => 'Manual', 'standar' => 'Standar', 'formulir' => 'Formulir']),
                SelectFilter::make('status')->options(['draf' => 'Draf', 'berlaku' => 'Berlaku', 'digantikan' => 'Digantikan']),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageDokumenSpmis::route('/')];
    }
}
