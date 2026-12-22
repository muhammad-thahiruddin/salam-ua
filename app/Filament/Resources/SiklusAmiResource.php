<?php

namespace App\Filament\Resources;

use App\Enums\JenisSesiPenilaian;
use App\Enums\StatusSesiPenilaian;
use App\Filament\Resources\SiklusAmiResource\Pages;
use App\Models\Prodi;
use App\Models\SesiPenilaian;
use App\Models\SiklusAmi;
use App\Models\VersiInstrumen;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SiklusAmiResource extends Resource
{
    protected static ?string $model = SiklusAmi::class;

    protected static ?string $slug = 'siklus-ami';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string | UnitEnum | null $navigationGroup = 'Audit Mutu Internal';

    protected static ?string $navigationLabel = 'Siklus AMI';

    protected static ?string $modelLabel = 'Siklus AMI';

    protected static ?string $pluralModelLabel = 'Siklus AMI';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')
                ->label('Kode Siklus')
                ->placeholder('Contoh: AMI-2026')
                ->required()
                ->maxLength(30)
                ->unique(ignoreRecord: true),
            TextInput::make('tahun_ts')
                ->label('Tahun Sekarang (TS)')
                ->numeric()
                ->default((int) now()->year)
                ->required(),
            TextInput::make('nama')
                ->label('Nama Siklus AMI')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            DatePicker::make('tanggal_mulai')->label('Tanggal Mulai')->required()->native(false),
            DatePicker::make('tanggal_selesai')->label('Tanggal Selesai')->required()->afterOrEqual('tanggal_mulai')->native(false),
            Select::make('status')
                ->label('Status Siklus')
                ->options([
                    'perencanaan' => 'Perencanaan',
                    'berjalan' => 'Berjalan',
                    'selesai' => 'Selesai',
                ])
                ->default('perencanaan')
                ->required()
                ->native(false),
            TextInput::make('nomor_surat_edaran')->label('Nomor Surat Edaran')->maxLength(255),
            Textarea::make('catatan')->label('Catatan Pelaksanaan')->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')->label('Kode')->badge()->color('gray')->searchable()->sortable(),
                TextColumn::make('nama')->label('Nama Siklus')->searchable()->wrap(),
                TextColumn::make('tahun_ts')->label('TS')->sortable(),
                TextColumn::make('tanggal_mulai')->label('Mulai')->date('d M Y'),
                TextColumn::make('tanggal_selesai')->label('Selesai')->date('d M Y'),
                TextColumn::make('sesi_penilaian_count')->label('Sesi Prodi')->counts('sesiPenilaian')->alignCenter(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'berjalan' => 'info',
                        'selesai' => 'success',
                        default => 'gray',
                    }),
            ])
            ->recordActions([
                Action::make('buat_sesi_massal')
                    ->label('Buat Sesi AMI Massal')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Buat Sesi AMI Otomatis per LAM?')
                    ->modalDescription('Sistem akan membuat sesi AMI untuk setiap prodi yang lembaga akreditasinya sudah memiliki Versi Instrumen aktif.')
                    ->action(function (SiklusAmi $record): void {
                        $dibuat = 0;
                        $dilewati = [];

                        foreach (Prodi::with('lembagaAkreditasi')->get() as $prodi) {
                            $sudahAda = SesiPenilaian::where('siklus_ami_id', $record->id)
                                ->where('prodi_id', $prodi->id)
                                ->exists();
                            if ($sudahAda) {
                                continue;
                            }

                            $versi = VersiInstrumen::where('lembaga_akreditasi_id', $prodi->lembaga_akreditasi_id)
                                ->where('aktif', true)
                                ->orderByDesc('id')
                                ->first();

                            if (! $versi) {
                                $dilewati[] = "{$prodi->kode} ({$prodi->lembagaAkreditasi?->singkatan})";
                                continue;
                            }

                            $snapshot = $prodi->snapshots()
                                ->where('tahun_ts', $record->tahun_ts)
                                ->latest('id')
                                ->first();

                            SesiPenilaian::create([
                                'siklus_ami_id' => $record->id,
                                'jenis' => JenisSesiPenilaian::Ami,
                                'prodi_id' => $prodi->id,
                                'versi_instrumen_id' => $versi->id,
                                'snapshot_data_id' => $snapshot?->id,
                                'status' => StatusSesiPenilaian::EvaluasiDiri,
                            ]);
                            $dibuat++;
                        }

                        $pesan = "{$dibuat} sesi AMI baru berhasil dibuat sesuai instrumen LAM masing-masing.";
                        if ($dilewati !== []) {
                            $pesan .= ' Dilewati (belum ada instrumen aktif): ' . implode(', ', array_slice($dilewati, 0, 6)) . (count($dilewati) > 6 ? ' ...' : '');
                        }

                        Notification::make()
                            ->title('Pembuatan Sesi Massal Selesai')
                            ->body($pesan)
                            ->color($dibuat > 0 ? 'success' : 'warning')
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('tahun_ts', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageSiklusAmis::route('/'),
        ];
    }
}
