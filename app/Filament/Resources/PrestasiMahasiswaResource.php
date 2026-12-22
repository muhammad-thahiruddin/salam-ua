<?php

namespace App\Filament\Resources;

use App\Enums\DomainImpor;
use App\Enums\SumberData;
use App\Enums\TingkatKegiatan;
use App\Filament\Resources\PrestasiMahasiswaResource\Pages;
use App\Models\PrestasiMahasiswa;
use App\Services\ExcelTemplateService;
use App\Support\ScopeAksesUnit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PrestasiMahasiswaResource extends Resource
{
    protected static ?string $model = PrestasiMahasiswa::class;

    protected static ?string $slug = 'prestasi-mahasiswa';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string | UnitEnum | null $navigationGroup = 'Data Induk';

    protected static ?string $navigationLabel = 'Prestasi Mahasiswa';

    protected static ?string $modelLabel = 'Prestasi Mahasiswa';

    protected static ?string $pluralModelLabel = 'Prestasi Mahasiswa';

    protected static ?int $navigationSort = 6;

    public static function getEloquentQuery(): Builder
    {
        return ScopeAksesUnit::terapkanPadaProdi(parent::getEloquentQuery());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('prodi_id')
                ->label('Program Studi')
                ->relationship('prodi', 'nama', fn (Builder $query) => ScopeAksesUnit::opsiProdiQuery($query))
                ->searchable()
                ->preload()
                ->default(fn () => auth()->user()?->prodi_id)
                ->required(),
            TextInput::make('tahun')->label('Tahun')->numeric()->default((int) now()->year)->required(),
            TextInput::make('nama_kegiatan')->label('Nama Kompetisi / Kegiatan')->required()->maxLength(255)->columnSpanFull(),
            TextInput::make('nama_mahasiswa')->label('Nama Mahasiswa / Tim')->required()->maxLength(255),
            TextInput::make('capaian')->label('Capaian (Juara / Sertifikasi)')->required()->maxLength(255),
            Select::make('kategori')
                ->label('Kategori')
                ->options(['akademik' => 'Akademik', 'non_akademik' => 'Non-Akademik'])
                ->default('akademik')
                ->required()
                ->native(false),
            Select::make('tingkat')->label('Tingkat')->options(TingkatKegiatan::class)->required()->native(false),
            Select::make('sumber_data')->label('Asal Data')->options(SumberData::class)->default(SumberData::Manual)->native(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('prodi.kode')->label('Prodi')->badge()->color('gray')->sortable(),
                TextColumn::make('tahun')->label('Tahun')->sortable(),
                TextColumn::make('nama_kegiatan')->label('Kegiatan')->searchable()->wrap(),
                TextColumn::make('nama_mahasiswa')->label('Mahasiswa')->searchable(),
                TextColumn::make('tingkat')->label('Tingkat')->badge()->sortable(),
                TextColumn::make('capaian')->label('Capaian')->weight('semibold'),
            ])
            ->filters([
                SelectFilter::make('prodi_id')
                    ->label('Program Studi')
                    ->relationship('prodi', 'nama', fn (Builder $query) => ScopeAksesUnit::opsiProdiQuery($query))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('tingkat')->options(TingkatKegiatan::class),
            ])
            ->headerActions([
                Action::make('unduh_template')
                    ->label('Unduh Template Excel')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn (ExcelTemplateService $svc) => response()->download($svc->buatFileTemplate(DomainImpor::PrestasiMahasiswa))),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ])
            ->defaultSort('tahun', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePrestasiMahasiswas::route('/'),
        ];
    }
}
