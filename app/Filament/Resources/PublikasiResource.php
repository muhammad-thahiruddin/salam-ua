<?php

namespace App\Filament\Resources;

use App\Enums\DomainImpor;
use App\Enums\JenisPublikasi;
use App\Enums\SumberData;
use App\Filament\Resources\PublikasiResource\Pages;
use App\Models\Publikasi;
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
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PublikasiResource extends Resource
{
    protected static ?string $model = Publikasi::class;

    protected static ?string $slug = 'publikasi';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string | UnitEnum | null $navigationGroup = 'Data Induk';

    protected static ?string $navigationLabel = 'Publikasi, Sitasi & HKI';

    protected static ?string $modelLabel = 'Publikasi / HKI';

    protected static ?string $pluralModelLabel = 'Publikasi, Sitasi & HKI';

    protected static ?int $navigationSort = 3;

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
            Select::make('dosen_id')
                ->label('Dosen Penulis (Opsional)')
                ->relationship('dosen', 'nama')
                ->searchable()
                ->preload(),
            TextInput::make('tahun')->label('Tahun Terbit')->numeric()->default((int) now()->year)->required(),
            Select::make('jenis')->label('Jenis Luaran')->options(JenisPublikasi::class)->required()->native(false),
            TextInput::make('judul')->label('Judul Karya / Artikel / HKI')->required()->maxLength(500)->columnSpanFull(),
            TextInput::make('penulis')->label('Daftar Penulis')->maxLength(255),
            TextInput::make('nama_penerbit_jurnal')->label('Nama Jurnal / Penerbit / Nomor HKI')->maxLength(255),
            TextInput::make('jumlah_sitasi')->label('Jumlah Sitasi')->numeric()->default(0),
            TextInput::make('url_doi')->label('URL / DOI')->url()->maxLength(500),
            Toggle::make('melibatkan_mahasiswa')->label('Melibatkan Mahasiswa'),
            Select::make('sumber_data')->label('Asal Data')->options(SumberData::class)->default(SumberData::Manual)->native(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('prodi.kode')->label('Prodi')->badge()->color('gray')->sortable(),
                TextColumn::make('tahun')->label('Tahun')->sortable(),
                TextColumn::make('judul')->label('Judul')->searchable()->limit(55)->tooltip(fn (Publikasi $r): string => $r->judul),
                TextColumn::make('jenis')->label('Jenis')->badge()->color('info')->sortable(),
                TextColumn::make('dosen.nama')->label('Dosen')->placeholder('—')->toggleable(),
                TextColumn::make('jumlah_sitasi')->label('Sitasi')->numeric()->alignCenter()->sortable(),
                IconColumn::make('melibatkan_mahasiswa')->label('Mhs')->boolean()->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('prodi_id')
                    ->label('Program Studi')
                    ->relationship('prodi', 'nama', fn (Builder $query) => ScopeAksesUnit::opsiProdiQuery($query))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('jenis')->label('Jenis')->options(JenisPublikasi::class),
            ])
            ->headerActions([
                Action::make('unduh_template')
                    ->label('Unduh Template Excel')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn (ExcelTemplateService $svc) => response()->download($svc->buatFileTemplate(DomainImpor::Publikasi))),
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
            'index' => Pages\ManagePublikasis::route('/'),
        ];
    }
}
