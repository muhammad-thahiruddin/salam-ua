<?php

namespace App\Filament\Resources;

use App\Enums\DomainImpor;
use App\Enums\SumberData;
use App\Filament\Resources\RekapMahasiswaResource\Pages;
use App\Models\RekapMahasiswa;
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

class RekapMahasiswaResource extends Resource
{
    protected static ?string $model = RekapMahasiswa::class;

    protected static ?string $slug = 'rekap-mahasiswa';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string | UnitEnum | null $navigationGroup = 'Data Induk';

    protected static ?string $navigationLabel = 'Mahasiswa & Lulusan (TS)';

    protected static ?string $modelLabel = 'Rekap Mahasiswa';

    protected static ?string $pluralModelLabel = 'Rekap Mahasiswa & Lulusan';

    protected static ?int $navigationSort = 2;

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
            TextInput::make('tahun')
                ->label('Tahun (TS)')
                ->numeric()
                ->minValue(2015)
                ->maxValue(2040)
                ->default((int) now()->year)
                ->required(),
            TextInput::make('daya_tampung')->label('Daya Tampung')->numeric()->default(0),
            TextInput::make('pendaftar')->label('Pendaftar')->numeric()->default(0),
            TextInput::make('lulus_seleksi')->label('Lulus Seleksi')->numeric()->default(0),
            TextInput::make('mahasiswa_baru')->label('Mahasiswa Baru')->numeric()->default(0),
            TextInput::make('mahasiswa_aktif')->label('Mahasiswa Aktif')->numeric()->default(0),
            TextInput::make('mahasiswa_asing')->label('Mahasiswa Asing')->numeric()->default(0),
            TextInput::make('lulusan')->label('Jumlah Lulusan')->numeric()->default(0),
            TextInput::make('lulus_tepat_waktu')->label('Lulus Tepat Waktu')->numeric()->default(0),
            TextInput::make('ipk_rata_rata')->label('IPK Rata-Rata')->numeric()->step(0.01)->minValue(0)->maxValue(4),
            TextInput::make('masa_studi_rata_rata')->label('Masa Studi Rata-Rata (Tahun)')->numeric()->step(0.01),
            TextInput::make('waktu_tunggu_bulan')->label('Waktu Tunggu Kerja (Bulan)')->numeric()->step(0.1),
            TextInput::make('kesesuaian_bidang_persen')->label('Kesesuaian Bidang Kerja (%)')->numeric()->step(0.1)->maxValue(100),
            Select::make('sumber_data')->label('Asal Data')->options(SumberData::class)->default(SumberData::Manual)->native(false),
        ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('prodi.kode')->label('Prodi')->badge()->color('gray')->sortable(),
                TextColumn::make('tahun')->label('TS')->sortable()->weight('semibold'),
                TextColumn::make('pendaftar')->label('Pendaftar')->numeric()->alignEnd(),
                TextColumn::make('mahasiswa_baru')->label('Maba')->numeric()->alignEnd(),
                TextColumn::make('mahasiswa_aktif')->label('Aktif')->numeric()->alignEnd(),
                TextColumn::make('lulusan')->label('Lulusan')->numeric()->alignEnd(),
                TextColumn::make('ipk_rata_rata')->label('IPK')->numeric(2)->alignCenter(),
                TextColumn::make('masa_studi_rata_rata')->label('Masa Studi')->suffix(' th')->alignCenter(),
                TextColumn::make('waktu_tunggu_bulan')->label('Tunggu')->suffix(' bln')->alignCenter(),
                TextColumn::make('kesesuaian_bidang_persen')->label('Sesuai Bidang')->suffix('%')->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('prodi_id')
                    ->label('Program Studi')
                    ->relationship('prodi', 'nama', fn (Builder $query) => ScopeAksesUnit::opsiProdiQuery($query))
                    ->searchable()
                    ->preload(),
            ])
            ->headerActions([
                Action::make('unduh_template')
                    ->label('Unduh Template Excel')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn (ExcelTemplateService $svc) => response()->download($svc->buatFileTemplate(DomainImpor::RekapMahasiswa))),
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
            'index' => Pages\ManageRekapMahasiswas::route('/'),
        ];
    }
}
