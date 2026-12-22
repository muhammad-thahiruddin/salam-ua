<?php

namespace App\Filament\Resources;

use App\Enums\DomainImpor;
use App\Enums\SumberData;
use App\Filament\Resources\KeuanganProdiResource\Pages;
use App\Models\KeuanganProdi;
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

class KeuanganProdiResource extends Resource
{
    protected static ?string $model = KeuanganProdi::class;

    protected static ?string $slug = 'keuangan-prodi';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string | UnitEnum | null $navigationGroup = 'Data Induk';

    protected static ?string $navigationLabel = 'Keuangan Prodi';

    protected static ?string $modelLabel = 'Keuangan Prodi';

    protected static ?string $pluralModelLabel = 'Keuangan Program Studi';

    protected static ?int $navigationSort = 7;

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
            TextInput::make('tahun')->label('Tahun (TS)')->numeric()->default((int) now()->year)->required(),
            TextInput::make('dana_operasional_pendidikan')->label('Dana Operasional Pendidikan (Rp)')->numeric()->prefix('Rp')->default(0),
            TextInput::make('dana_penelitian')->label('Dana Penelitian (Rp)')->numeric()->prefix('Rp')->default(0),
            TextInput::make('dana_pkm')->label('Dana PkM (Rp)')->numeric()->prefix('Rp')->default(0),
            TextInput::make('dana_investasi_sdm')->label('Dana Investasi SDM (Rp)')->numeric()->prefix('Rp')->default(0),
            TextInput::make('dana_investasi_sarpras')->label('Dana Investasi Sarpras (Rp)')->numeric()->prefix('Rp')->default(0),
            Select::make('sumber_data')->label('Asal Data')->options(SumberData::class)->default(SumberData::Manual)->native(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('prodi.kode')->label('Prodi')->badge()->color('gray')->sortable(),
                TextColumn::make('tahun')->label('TS')->sortable()->weight('semibold'),
                TextColumn::make('dana_operasional_pendidikan')->label('Operasional')->money('IDR', locale: 'id')->alignEnd(),
                TextColumn::make('dana_penelitian')->label('Penelitian')->money('IDR', locale: 'id')->alignEnd(),
                TextColumn::make('dana_pkm')->label('PkM')->money('IDR', locale: 'id')->alignEnd(),
                TextColumn::make('dana_investasi_sdm')->label('Inv. SDM')->money('IDR', locale: 'id')->alignEnd()->toggleable(),
                TextColumn::make('dana_investasi_sarpras')->label('Inv. Sarpras')->money('IDR', locale: 'id')->alignEnd()->toggleable(),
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
                    ->action(fn (ExcelTemplateService $svc) => response()->download($svc->buatFileTemplate(DomainImpor::KeuanganProdi))),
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
            'index' => Pages\ManageKeuanganProdis::route('/'),
        ];
    }
}
