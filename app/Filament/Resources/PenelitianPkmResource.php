<?php

namespace App\Filament\Resources;

use App\Enums\DomainImpor;
use App\Enums\KategoriTridharma;
use App\Enums\SumberDana;
use App\Enums\SumberData;
use App\Filament\Resources\PenelitianPkmResource\Pages;
use App\Models\PenelitianPkm;
use App\Services\ExcelTemplateService;
use App\Support\ScopeAksesUnit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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

class PenelitianPkmResource extends Resource
{
    protected static ?string $model = PenelitianPkm::class;

    protected static ?string $slug = 'penelitian-pkm';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string | UnitEnum | null $navigationGroup = 'Data Induk';

    protected static ?string $navigationLabel = 'Penelitian & PkM';

    protected static ?string $modelLabel = 'Penelitian / PkM';

    protected static ?string $pluralModelLabel = 'Penelitian & PkM';

    protected static ?int $navigationSort = 4;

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
            Select::make('ketua_dosen_id')
                ->label('Ketua Peneliti / Pelaksana')
                ->relationship('ketuaDosen', 'nama')
                ->searchable()
                ->preload(),
            Select::make('kategori')->label('Kategori')->options(KategoriTridharma::class)->required()->native(false),
            TextInput::make('tahun')->label('Tahun')->numeric()->default((int) now()->year)->required(),
            TextInput::make('judul')->label('Judul Kegiatan')->required()->maxLength(500)->columnSpanFull(),
            Select::make('sumber_dana')->label('Sumber Dana')->options(SumberDana::class)->default(SumberDana::InternalPt)->required()->native(false),
            TextInput::make('jumlah_dana')->label('Jumlah Dana (Rp)')->numeric()->prefix('Rp')->default(0),
            Toggle::make('melibatkan_mahasiswa')->label('Melibatkan Mahasiswa'),
            TextInput::make('jumlah_mahasiswa')->label('Jumlah Mahasiswa Terlibat')->numeric()->default(0),
            Toggle::make('diintegrasikan_pembelajaran')->label('Diintegrasikan ke Pembelajaran (RPS)'),
            Select::make('sumber_data')->label('Asal Data')->options(SumberData::class)->default(SumberData::Manual)->native(false),
            Textarea::make('luaran')->label('Ringkasan Luaran')->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('prodi.kode')->label('Prodi')->badge()->color('gray')->sortable(),
                TextColumn::make('kategori')->label('Kategori')->badge()->sortable(),
                TextColumn::make('tahun')->label('Tahun')->sortable(),
                TextColumn::make('judul')->label('Judul')->searchable()->limit(50)->tooltip(fn (PenelitianPkm $r): string => $r->judul),
                TextColumn::make('sumber_dana')->label('Sumber Dana')->sortable(),
                TextColumn::make('jumlah_dana')->label('Dana')->money('IDR', locale: 'id')->alignEnd()->sortable(),
                IconColumn::make('melibatkan_mahasiswa')->label('Mhs')->boolean()->alignCenter(),
                IconColumn::make('diintegrasikan_pembelajaran')->label('Integrasi')->boolean()->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('prodi_id')
                    ->label('Program Studi')
                    ->relationship('prodi', 'nama', fn (Builder $query) => ScopeAksesUnit::opsiProdiQuery($query))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('kategori')->label('Kategori')->options(KategoriTridharma::class),
                SelectFilter::make('sumber_dana')->label('Sumber Dana')->options(SumberDana::class),
            ])
            ->headerActions([
                Action::make('unduh_template')
                    ->label('Unduh Template Excel')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn (ExcelTemplateService $svc) => response()->download($svc->buatFileTemplate(DomainImpor::PenelitianPkm))),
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
            'index' => Pages\ManagePenelitianPkms::route('/'),
        ];
    }
}
