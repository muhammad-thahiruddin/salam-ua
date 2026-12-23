<?php

namespace App\Filament\Resources;

use App\Enums\KategoriTemuan;
use App\Enums\StatusTemuan;
use App\Filament\Resources\TemuanAuditResource\Pages;
use App\Models\DokumenBukti;
use App\Models\TemuanAudit;
use App\Services\NotifikasiMutuService;
use App\Support\ScopeAksesUnit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class TemuanAuditResource extends Resource
{
    protected static ?string $model = TemuanAudit::class;

    protected static ?string $slug = 'temuan-audit';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string | UnitEnum | null $navigationGroup = 'Audit Mutu Internal';

    protected static ?string $navigationLabel = 'Register Temuan & PTK';

    protected static ?string $modelLabel = 'Temuan & PTK';

    protected static ?string $pluralModelLabel = 'Register Temuan & PTK';

    protected static ?int $navigationSort = 3;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['sesiPenilaian.prodi', 'butir', 'standarSpmi']);
        $panelId = Filament::getCurrentPanel()?->getId();
        $user = auth()->user();

        if ($panelId === 'audit' && $user && ! $user->hasAnyRole(['super_admin', 'lpm'])) {
            return $query->whereHas('sesiPenilaian.penilai', fn (Builder $q) => $q->where('user_id', $user->id));
        }

        if ($panelId === 'unit') {
            return $query->whereHas('sesiPenilaian', fn (Builder $q) => ScopeAksesUnit::terapkanPadaProdi($q));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('sesi_penilaian_id')
                ->label('Sesi Penilaian')
                ->relationship('sesiPenilaian', 'id')
                ->getOptionLabelFromRecordUsing(fn ($record): string => ($record->siklusAmi?->kode ?? 'Simulasi') . ' · ' . ($record->prodi?->nama ?? ''))
                ->searchable()
                ->preload()
                ->required(),
            Select::make('kategori')->label('Kategori')->options(KategoriTemuan::class)->required()->native(false),
            Select::make('standar_spmi_id')
                ->label('Standar SPMI')
                ->relationship('standarSpmi', 'nama')
                ->getOptionLabelFromRecordUsing(fn ($record): string => "{$record->kode} — {$record->nama}")
                ->searchable()
                ->preload(),
            Select::make('status')->label('Status')->options(StatusTemuan::class)->default(StatusTemuan::Draf)->required()->native(false),
            Textarea::make('uraian_temuan')->label('Uraian Temuan')->required()->rows(3)->columnSpanFull(),
            Textarea::make('akar_masalah')->label('Akar Masalah')->rows(2)->columnSpanFull(),
            Textarea::make('rencana_perbaikan')->label('Rencana Tindakan Koreksi (PTK)')->rows(2)->columnSpanFull(),
            Textarea::make('rencana_pencegahan')->label('Rencana Pencegahan')->rows(2)->columnSpanFull(),
            TextInput::make('penanggung_jawab')->label('Penanggung Jawab'),
            DatePicker::make('tenggat_perbaikan')->label('Tenggat Perbaikan')->native(false),
            Select::make('bukti_penyelesaian_id')
                ->label('Bukti Penyelesaian (dari Bank Bukti)')
                ->relationship('buktiPenyelesaian', 'judul')
                ->getOptionLabelFromRecordUsing(fn (DokumenBukti $record): string => "{$record->kode_bukti} — {$record->judul}")
                ->searchable()
                ->preload()
                ->columnSpanFull(),
            Textarea::make('catatan_verifikasi')->label('Catatan Verifikasi Auditor')->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        $isUnit = Filament::getCurrentPanel()?->getId() === 'unit';

        return $table
            ->columns([
                TextColumn::make('kode_temuan')->label('Kode')->badge()->color('gray')->searchable()->sortable(),
                TextColumn::make('sesiPenilaian.prodi.kode')->label('Prodi')->badge()->color('info'),
                TextColumn::make('kategori')->label('Kategori')->badge()->sortable(),
                TextColumn::make('uraian_temuan')->label('Uraian Temuan')->searchable()->limit(55)->wrap(),
                TextColumn::make('tenggat_perbaikan')->label('Tenggat')->date('d M Y')->placeholder('—')->sortable(),
                TextColumn::make('status')->label('Status')->badge()->sortable(),
            ])
            ->filters([
                SelectFilter::make('kategori')->label('Kategori')->options(KategoriTemuan::class),
                SelectFilter::make('status')->label('Status')->options(StatusTemuan::class),
            ])
            ->recordActions([
                Action::make('konfirmasi')
                    ->label('Konfirmasi')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('info')
                    ->visible(fn (TemuanAudit $r): bool => $r->status === StatusTemuan::Draf)
                    ->action(function (TemuanAudit $record): void {
                        $record->konfirmasi();
                        Notification::make()->title('Temuan dikonfirmasi')->success()->send();
                    }),
                Action::make('isi_ptk')
                    ->label('Susun PTK')
                    ->icon(Heroicon::OutlinedWrenchScrewdriver)
                    ->color('warning')
                    ->form([
                        Textarea::make('akar_masalah')->label('Akar Masalah')->required()->rows(2),
                        Textarea::make('rencana_perbaikan')->label('Rencana Tindakan Koreksi')->required()->rows(2),
                        Textarea::make('rencana_pencegahan')->label('Rencana Pencegahan')->rows(2),
                        TextInput::make('penanggung_jawab')->label('Penanggung Jawab')->required(),
                        DatePicker::make('tenggat_perbaikan')->label('Tenggat Perbaikan')->required()->native(false),
                    ])
                    ->visible(fn (TemuanAudit $r): bool => in_array($r->status, [StatusTemuan::Dikonfirmasi, StatusTemuan::DalamPerbaikan, StatusTemuan::Terlambat], true))
                    ->action(function (TemuanAudit $record, array $data): void {
                        $record->simpanPtk(
                            $data['akar_masalah'],
                            $data['rencana_perbaikan'],
                            $data['rencana_pencegahan'] ?? null,
                            $data['penanggung_jawab'],
                            $data['tenggat_perbaikan'],
                        );
                        Notification::make()->title('PTK tersimpan')->success()->send();
                    }),
                Action::make('ajukan_verifikasi')
                    ->label('Ajukan Verifikasi')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->color('primary')
                    ->form([
                        Select::make('bukti_penyelesaian_id')
                            ->label('Pilih Bukti Penyelesaian dari Bank Bukti')
                            ->options(fn (TemuanAudit $r) => $r->sesiPenilaian?->prodi
                                ? DokumenBukti::berlakuUntukProdi($r->sesiPenilaian->prodi)->pluck('judul', 'id')
                                : DokumenBukti::pluck('judul', 'id'))
                            ->searchable()
                            ->required(),
                    ])
                    ->visible(fn (TemuanAudit $r): bool => in_array($r->status, [StatusTemuan::PtkDisusun, StatusTemuan::DalamPerbaikan, StatusTemuan::Terlambat], true))
                    ->action(function (TemuanAudit $record, array $data): void {
                        $record->ajukanVerifikasi((int) $data['bukti_penyelesaian_id']);
                        Notification::make()->title('Diajukan untuk verifikasi auditor')->success()->send();
                    }),
                Action::make('verifikasi_selesai')
                    ->label('Verifikasi Selesai')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->form([
                        Textarea::make('catatan')->label('Catatan Verifikasi Auditor')->rows(2),
                    ])
                    ->visible(fn (TemuanAudit $r): bool => ! $isUnit && $r->status === StatusTemuan::MenungguVerifikasi)
                    ->action(function (TemuanAudit $record, array $data): void {
                        $record->verifikasiSelesai(auth()->user(), $data['catatan'] ?? null);
                        Notification::make()->title('PTK dinyatakan Selesai')->success()->send();
                    }),
                Action::make('kirim_pengingat')
                    ->label('Ingatkan')
                    ->icon(Heroicon::OutlinedBellAlert)
                    ->color('warning')
                    ->visible(fn (TemuanAudit $r): bool => ! $isUnit && $r->status !== StatusTemuan::Selesai)
                    ->action(function (TemuanAudit $record, NotifikasiMutuService $notif): void {
                        $jumlah = $notif->kirimPengingatTemuan($record);
                        Notification::make()
                            ->title("Pengingat PTK dikirim ke {$jumlah} akun terkait")
                            ->body('Notifikasi tersimpan ke kotak masuk In-App & dicatat pada Log Notifikasi / WA.')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make()->visible(fn (): bool => Filament::getCurrentPanel()?->getId() === 'admin'),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageTemuanAudits::route('/'),
        ];
    }
}
