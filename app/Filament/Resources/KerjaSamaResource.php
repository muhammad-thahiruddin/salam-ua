<?php

namespace App\Filament\Resources;

use App\Enums\BidangKerjaSama;
use App\Enums\DomainImpor;
use App\Enums\SumberData;
use App\Enums\TingkatKegiatan;
use App\Filament\Resources\KerjaSamaResource\Pages;
use App\Models\KerjaSama;
use App\Services\ExcelTemplateService;
use App\Support\ScopeAksesUnit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class KerjaSamaResource extends Resource
{
    protected static ?string $model = KerjaSama::class;

    protected static ?string $slug = 'kerja-sama';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string | UnitEnum | null $navigationGroup = 'Data Induk';

    protected static ?string $navigationLabel = 'Kerja Sama (MoU/MoA/IA)';

    protected static ?string $modelLabel = 'Kerja Sama';

    protected static ?string $pluralModelLabel = 'Kerja Sama';

    protected static ?int $navigationSort = 5;

    public static function getEloquentQuery(): Builder
    {
        return ScopeAksesUnit::terapkanPadaProdi(parent::getEloquentQuery());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('unit_id')
                ->label('Unit / Fakultas')
                ->relationship('unit', 'nama')
                ->searchable()
                ->preload()
                ->default(fn () => auth()->user()?->unit_id),
            Select::make('prodi_id')
                ->label('Program Studi (Kosongkan jika tingkat Fakultas)')
                ->relationship('prodi', 'nama', fn (Builder $query) => ScopeAksesUnit::opsiProdiQuery($query))
                ->searchable()
                ->preload()
                ->default(fn () => auth()->user()?->prodi_id),
            TextInput::make('mitra')->label('Nama Instansi Mitra')->required()->maxLength(255)->columnSpanFull(),
            Select::make('tingkat')->label('Tingkat')->options(TingkatKegiatan::class)->required()->native(false),
            Select::make('bidang')->label('Bidang')->options(BidangKerjaSama::class)->required()->native(false),
            Select::make('jenis_dokumen')
                ->label('Jenis Dokumen')
                ->options(['MoU' => 'MoU', 'MoA' => 'MoA', 'IA' => 'IA (Implementation Arrangement)'])
                ->default('MoA')
                ->required()
                ->native(false),
            TextInput::make('nomor_dokumen')->label('Nomor Dokumen')->maxLength(255),
            DatePicker::make('tanggal_mulai')->label('Tanggal Mulai')->required()->native(false),
            DatePicker::make('tanggal_berakhir')->label('Tanggal Berakhir')->afterOrEqual('tanggal_mulai')->native(false),
            Textarea::make('manfaat_implementasi')->label('Manfaat & Bukti Implementasi')->rows(3)->columnSpanFull(),
            Select::make('sumber_data')->label('Asal Data')->options(SumberData::class)->default(SumberData::Manual)->native(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('prodi.kode')->label('Prodi')->placeholder('Fakultas')->badge()->color('gray')->sortable(),
                TextColumn::make('mitra')->label('Mitra')->searchable()->sortable()->wrap(),
                TextColumn::make('tingkat')->label('Tingkat')->badge()->sortable(),
                TextColumn::make('bidang')->label('Bidang')->sortable(),
                TextColumn::make('jenis_dokumen')->label('Dokumen')->badge()->color('gray'),
                TextColumn::make('tanggal_mulai')->label('Mulai')->date('d M Y')->sortable(),
                TextColumn::make('tanggal_berakhir')->label('Berakhir')->date('d M Y')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('tingkat')->options(TingkatKegiatan::class),
                SelectFilter::make('bidang')->options(BidangKerjaSama::class),
            ])
            ->headerActions([
                Action::make('unduh_template')
                    ->label('Unduh Template Excel')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn (ExcelTemplateService $svc) => response()->download($svc->buatFileTemplate(DomainImpor::KerjaSama))),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ])
            ->defaultSort('tanggal_mulai', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageKerjaSamas::route('/'),
        ];
    }
}
