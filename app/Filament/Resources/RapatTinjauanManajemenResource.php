<?php

namespace App\Filament\Resources;

use App\Enums\StatusTemuan;
use App\Filament\Resources\RapatTinjauanManajemenResource\Pages;
use App\Models\RapatTinjauanManajemen;
use App\Models\Survei;
use App\Models\TemuanAudit;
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

class RapatTinjauanManajemenResource extends Resource
{
    protected static ?string $model = RapatTinjauanManajemen::class;

    protected static ?string $slug = 'rtm';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string | UnitEnum | null $navigationGroup = 'PPEPP / SPMI';

    protected static ?string $navigationLabel = 'Rapat Tinjauan Manajemen (RTM)';

    protected static ?string $modelLabel = 'RTM';

    protected static ?string $pluralModelLabel = 'Rapat Tinjauan Manajemen (RTM)';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')->label('Kode RTM')->placeholder('Contoh: RTM-2026-01')->required()->maxLength(40)->unique(ignoreRecord: true),
            TextInput::make('tahun')->label('Tahun')->numeric()->default((int) now()->year)->required(),
            TextInput::make('judul')->label('Judul RTM')->required()->maxLength(255)->columnSpanFull(),
            DatePicker::make('tanggal_rapat')->label('Tanggal Pelaksanaan')->required()->native(false),
            TextInput::make('pimpinan_rapat')->label('Pimpinan Rapat')->default('Rektor Universitas Annuqayah'),
            Select::make('siklus_ami_id')->label('Siklus AMI Acuan')->relationship('siklusAmi', 'nama')->preload(),
            Select::make('status')
                ->label('Status')
                ->options(['terjadwal' => 'Terjadwal', 'terlaksana' => 'Terlaksana', 'ditindaklanjuti' => 'Ditindaklanjuti (Peningkatan)'])
                ->default('terjadwal')
                ->required()
                ->native(false),
            Textarea::make('agenda')->label('Agenda RTM')->rows(3)->columnSpanFull(),
            Textarea::make('ringkasan_temuan_dan_survei')->label('Ringkasan Hasil AMI, PTK & Survei Kepuasan')->rows(4)->columnSpanFull(),
            Textarea::make('keputusan_peningkatan')->label('Keputusan Peningkatan Standar / Target Siklus Berikutnya')->rows(4)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')->label('Kode')->badge()->color('gray')->searchable(),
                TextColumn::make('judul')->label('Judul RTM')->searchable()->wrap(),
                TextColumn::make('tanggal_rapat')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('siklusAmi.kode')->label('Siklus AMI')->placeholder('—'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ditindaklanjuti' => 'success',
                        'terlaksana' => 'info',
                        default => 'warning',
                    }),
            ])
            ->recordActions([
                Action::make('tarik_ringkasan')
                    ->label('Tarik Rekap AMI & Survei')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->color('info')
                    ->action(function (RapatTinjauanManajemen $record): void {
                        $temuanQuery = TemuanAudit::query()
                            ->when($record->siklus_ami_id, fn ($q) => $q->whereHas('sesiPenilaian', fn ($sq) => $sq->where('siklus_ami_id', $record->siklus_ami_id)));

                        $totalTemuan = (clone $temuanQuery)->count();
                        $belumSelesai = (clone $temuanQuery)->where('status', '!=', StatusTemuan::Selesai->value)->count();
                        $surveiAktif = Survei::where('tahun', $record->tahun)->withCount('respons')->get();

                        $teks = "Rekap Temuan AMI: total {$totalTemuan} temuan ({$belumSelesai} belum selesai).\n";
                        $teks .= 'Survei Tahun ' . $record->tahun . ': ' . $surveiAktif->map(fn ($s) => "{$s->judul} ({$s->respons_count} respons)")->implode('; ');

                        $record->update(['ringkasan_temuan_dan_survei' => $teks]);
                        Notification::make()->title('Ringkasan AMI & Survei ditarik ke RTM')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('tanggal_rapat', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRapatTinjauanManajemens::route('/')];
    }
}
