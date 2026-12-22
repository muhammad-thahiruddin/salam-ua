<?php

namespace App\Filament\Resources;

use App\Enums\JenisSurvei;
use App\Filament\Resources\SurveiResource\Pages;
use App\Filament\Resources\SurveiResource\RelationManagers\PartisipasiRelationManager;
use App\Filament\Resources\SurveiResource\RelationManagers\PertanyaanRelationManager;
use App\Models\Prodi;
use App\Models\SesiPenilaian;
use App\Models\Survei;
use App\Services\SurveiService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class SurveiResource extends Resource
{
    protected static ?string $model = Survei::class;

    protected static ?string $slug = 'survei';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static string | UnitEnum | null $navigationGroup = 'Kuesioner & Survei';

    protected static ?string $navigationLabel = 'Kuesioner & Survei Anonim';

    protected static ?string $modelLabel = 'Survei';

    protected static ?string $pluralModelLabel = 'Kuesioner & Survei Anonim';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Konfigurasi Survei Anonim')
                ->columns(2)
                ->schema([
                    TextInput::make('judul')->label('Judul Survei')->required()->maxLength(255)->columnSpanFull(),
                    TextInput::make('slug')->label('Slug URL (/survei/...)')->maxLength(80)->unique(ignoreRecord: true)->placeholder('Otomatis jika kosong'),
                    Select::make('jenis')->label('Jenis Survei')->options(JenisSurvei::class)->required()->native(false),
                    TextInput::make('tahun')->label('Tahun')->numeric()->default((int) now()->year)->required(),
                    Select::make('semester')
                        ->label('Periode')
                        ->options(['Ganjil' => 'Ganjil', 'Genap' => 'Genap', 'Tahunan' => 'Tahunan'])
                        ->default('Tahunan')
                        ->native(false),
                    Select::make('prodi_id')
                        ->label('Khusus Prodi (Kosongkan jika seluruh UA)')
                        ->relationship('prodi', 'nama')
                        ->searchable()
                        ->preload(),
                    TextInput::make('ambang_anonimitas')->label('Min. Respons Anonimitas')->numeric()->default(5)->minValue(1)->required(),
                    TextInput::make('ambang_ptk')->label('Ambang Skor Usulan PTK')->numeric()->step(0.1)->default(3.0)->required(),
                    DatePicker::make('tanggal_buka')->label('Tanggal Buka')->native(false),
                    DatePicker::make('tanggal_tutup')->label('Tanggal Tutup')->native(false),
                    Toggle::make('wajib_siakad')->label('Wajib Syarat SIAKAD (KHS)'),
                    Toggle::make('aktif')->label('Survei Aktif')->default(true),
                    Textarea::make('deskripsi')->label('Deskripsi & Panduan Responden')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('jenis')->label('Jenis')->badge()->sortable(),
                TextColumn::make('judul')
                    ->label('Judul Survei')
                    ->searchable()
                    ->wrap()
                    ->description(fn (Survei $r): string => "/survei/{$r->slug}"),
                TextColumn::make('tahun')->label('Tahun')->sortable(),
                TextColumn::make('pertanyaan_count')->label('Soal')->counts('pertanyaan')->alignCenter(),
                TextColumn::make('respons_count')->label('Respons')->counts('respons')->badge()->color('success')->alignCenter(),
                IconColumn::make('wajib_siakad')->label('SIAKAD')->boolean()->alignCenter(),
                IconColumn::make('aktif')->label('Aktif')->boolean()->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('jenis')->label('Jenis')->options(JenisSurvei::class),
            ])
            ->recordActions([
                Action::make('buka_form')
                    ->label('Form')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (Survei $r): string => route('survei.form', $r->slug), shouldOpenInNewTab: true),
                Action::make('ringkasan')
                    ->label('Analisis')
                    ->icon(Heroicon::OutlinedChartBar)
                    ->color('info')
                    ->action(function (Survei $record, SurveiService $svc): void {
                        $a = $svc->analisis($record);
                        $idx = $a['indeks_kepuasan_persen'] !== null ? "{$a['indeks_kepuasan_persen']}%" : 'Belum ada data';
                        Notification::make()
                            ->title("Indeks Kepuasan: {$idx} ({$a['jumlah_respons']} respons)")
                            ->body('Rerata: ' . ($a['rerata_keseluruhan'] ?? '—') . ' · Butir di bawah ambang PTK: ' . count($a['butir_rendah']) . '.')
                            ->info()
                            ->persistent()
                            ->send();
                    }),
                Action::make('usulan_ptk')
                    ->label('Buat PTK')
                    ->icon(Heroicon::OutlinedWrenchScrewdriver)
                    ->color('warning')
                    ->form([
                        Select::make('sesi_penilaian_id')
                            ->label('Masukkan ke Sesi Penilaian / AMI')
                            ->options(fn () => SesiPenilaian::with('prodi')->latest('id')->get()->mapWithKeys(fn ($s) => [$s->id => ($s->siklusAmi?->kode ?? 'Sesi') . ' · ' . ($s->prodi?->nama ?? '')]))
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (Survei $record, array $data, SurveiService $svc): void {
                        $sesi = SesiPenilaian::findOrFail($data['sesi_penilaian_id']);
                        $n = $svc->buatUsulanPtkDariSurvei($record, $sesi);
                        Notification::make()
                            ->title($n > 0 ? "{$n} Usulan PTK Dibuat" : 'Tidak Ada Butir di Bawah Ambang')
                            ->color($n > 0 ? 'success' : 'gray')
                            ->send();
                    }),
                Action::make('sinkron_tracer')
                    ->label('Sinkron Tracer')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('success')
                    ->visible(fn (Survei $r): bool => $r->jenis === JenisSurvei::TracerStudy)
                    ->form([
                        Select::make('prodi_id')
                            ->label('Program Studi')
                            ->options(fn () => Prodi::orderBy('nama')->pluck('nama', 'id'))
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (Survei $record, array $data, SurveiService $svc): void {
                        $prodi = Prodi::findOrFail($data['prodi_id']);
                        $rekap = $svc->sinkronkanTracerKeDataInduk($record, $prodi);
                        Notification::make()
                            ->title($rekap ? 'Data Tracer Disinkronkan ke Rekap Mahasiswa' : 'Belum cukup respons (terlindungi ambang anonimitas)')
                            ->color($rekap ? 'success' : 'warning')
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('id');
    }

    public static function getRelations(): array
    {
        return [
            PertanyaanRelationManager::class,
            PartisipasiRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSurveis::route('/'),
            'create' => Pages\CreateSurvei::route('/create'),
            'edit' => Pages\EditSurvei::route('/{record}/edit'),
        ];
    }
}
