<?php

namespace App\Filament\Resources;

use App\Enums\DomainImpor;
use App\Enums\JabatanAkademik;
use App\Enums\PendidikanDosen;
use App\Enums\StatusDosen;
use App\Enums\SumberData;
use App\Filament\Resources\DosenResource\Pages;
use App\Models\Dosen;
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
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class DosenResource extends Resource
{
    protected static ?string $model = Dosen::class;

    protected static ?string $slug = 'dosen';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string | UnitEnum | null $navigationGroup = 'Data Induk';

    protected static ?string $navigationLabel = 'Dosen (DTPS / DTPR)';

    protected static ?string $modelLabel = 'Dosen';

    protected static ?string $pluralModelLabel = 'Data Dosen';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        return ScopeAksesUnit::terapkanPadaProdi(parent::getEloquentQuery());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('prodi_id')
                ->label('Program Studi (Homebase)')
                ->relationship('prodi', 'nama', fn (Builder $query) => ScopeAksesUnit::opsiProdiQuery($query))
                ->searchable()
                ->preload()
                ->default(fn () => auth()->user()?->prodi_id)
                ->required(),
            TextInput::make('nidn')
                ->label('NIDN / NUPTK')
                ->maxLength(30)
                ->unique(ignoreRecord: true),
            TextInput::make('nama')
                ->label('Nama Lengkap & Gelar')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            Select::make('pendidikan_terakhir')
                ->label('Pendidikan Terakhir')
                ->options(PendidikanDosen::class)
                ->default(PendidikanDosen::S2)
                ->required()
                ->native(false),
            Select::make('jabatan_akademik')
                ->label('Jabatan Akademik')
                ->options(JabatanAkademik::class)
                ->default(JabatanAkademik::AsistenAhli)
                ->required()
                ->native(false),
            Select::make('status_kepegawaian')
                ->label('Status Dosen')
                ->options(StatusDosen::class)
                ->default(StatusDosen::Dtps)
                ->required()
                ->native(false),
            TextInput::make('ewmp')
                ->label('Beban Kerja (EWMP / SKS)')
                ->numeric()
                ->step(0.5),
            TextInput::make('bidang_keahlian')
                ->label('Bidang Keahlian')
                ->maxLength(255)
                ->columnSpanFull(),
            Toggle::make('sertifikat_pendidik')->label('Bersertifikat Pendidik (Serdos)'),
            Toggle::make('sertifikat_profesi')->label('Bersertifikat Profesi / Kompetensi'),
            Toggle::make('aktif')->label('Status Aktif')->default(true),
            Select::make('sumber_data')
                ->label('Asal Data')
                ->options(SumberData::class)
                ->default(SumberData::Manual)
                ->native(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('prodi.kode')->label('Prodi')->badge()->color('gray')->sortable(),
                TextColumn::make('nama')
                    ->label('Nama Dosen')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Dosen $r): string => $r->nidn ? "NIDN: {$r->nidn}" : 'Tanpa NIDN'),
                TextColumn::make('pendidikan_terakhir')->label('Pend.')->badge()->alignCenter()->sortable(),
                TextColumn::make('jabatan_akademik')->label('Jafung')->badge()->sortable(),
                TextColumn::make('status_kepegawaian')->label('Status')->sortable(),
                IconColumn::make('sertifikat_pendidik')->label('Serdos')->boolean()->alignCenter(),
                TextColumn::make('ewmp')->label('EWMP')->numeric(1)->alignCenter(),
                TextColumn::make('sumber_data')->label('Sumber')->badge()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('prodi_id')
                    ->label('Program Studi')
                    ->relationship('prodi', 'nama', fn (Builder $query) => ScopeAksesUnit::opsiProdiQuery($query))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('pendidikan_terakhir')->label('Pendidikan')->options(PendidikanDosen::class),
                SelectFilter::make('jabatan_akademik')->label('Jabatan Akademik')->options(JabatanAkademik::class),
                SelectFilter::make('status_kepegawaian')->label('Status')->options(StatusDosen::class),
                TernaryFilter::make('sertifikat_pendidik')->label('Serdos'),
            ])
            ->headerActions([
                Action::make('unduh_template')
                    ->label('Unduh Template Excel')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn (ExcelTemplateService $svc) => response()->download($svc->buatFileTemplate(DomainImpor::Dosen))),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ])
            ->defaultSort('nama');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageDosens::route('/'),
        ];
    }
}
