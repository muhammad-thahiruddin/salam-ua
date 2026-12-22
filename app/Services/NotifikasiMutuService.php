<?php

namespace App\Services;

use App\Models\LogNotifikasi;
use App\Models\Prodi;
use App\Models\StatusAkreditasi;
use App\Models\TemuanAudit;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class NotifikasiMutuService
{
    /**
     * Mengirim notifikasi In-App (Database Notification Filament) dan opsional WhatsApp Gateway.
     *
     * @return array{in_app: LogNotifikasi, whatsapp: ?LogNotifikasi}
     */
    public function kirimKeUser(
        User $penerima,
        string $judul,
        string $pesan,
        bool $kirimWa = true,
        ?string $konteksTipe = null,
        ?int $konteksId = null,
        string $warna = 'warning',
    ): array {
        Notification::make()
            ->title($judul)
            ->body($pesan)
            ->color($warna)
            ->sendToDatabase($penerima);

        $logInApp = LogNotifikasi::create([
            'user_id' => $penerima->id,
            'kanal' => 'in_app',
            'tujuan' => $penerima->email,
            'judul' => $judul,
            'pesan' => $pesan,
            'status' => 'terkirim',
            'respon_gateway' => 'Tersimpan ke kotak notifikasi Filament.',
            'konteks_tipe' => $konteksTipe,
            'konteks_id' => $konteksId,
        ]);

        $logWa = null;
        if ($kirimWa && filled($penerima->no_wa)) {
            $logWa = $this->kirimWhatsapp(
                $penerima->no_wa,
                "*[SIMUTU-UA]* {$judul}\n\n{$pesan}",
                $penerima->id,
                $konteksTipe,
                $konteksId,
                $judul,
            );
        }

        return [
            'in_app' => $logInApp,
            'whatsapp' => $logWa,
        ];
    }

    /**
     * Mengirim pesan ke WhatsApp Gateway (Fonnte / Wablas / WAHA compatible).
     * Bila WA_GATEWAY_URL / WA_GATEWAY_TOKEN belum diisi, dicatat aman sebagai simulasi_lokal.
     */
    public function kirimWhatsapp(
        string $nomorWa,
        string $pesan,
        ?int $userId = null,
        ?string $konteksTipe = null,
        ?int $konteksId = null,
        ?string $judul = null,
    ): LogNotifikasi {
        $nomorBersih = $this->normalisasiNomorWa($nomorWa);
        $url = config('services.whatsapp.url');
        $token = config('services.whatsapp.token');
        $judulLog = $judul ?: 'Pesan WhatsApp SIMUTU-UA';

        if (blank($url) || blank($token)) {
            return LogNotifikasi::create([
                'user_id' => $userId,
                'kanal' => 'whatsapp',
                'tujuan' => $nomorBersih,
                'judul' => $judulLog,
                'pesan' => $pesan,
                'status' => 'simulasi_lokal',
                'respon_gateway' => 'WA_GATEWAY_URL / WA_GATEWAY_TOKEN belum diatur di .env (dicatat sebagai simulasi lokal).',
                'konteks_tipe' => $konteksTipe,
                'konteks_id' => $konteksId,
            ]);
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders(['Authorization' => $token])
                ->post($url, [
                    'target' => $nomorBersih,
                    'phone' => $nomorBersih,
                    'message' => $pesan,
                    'sender' => config('services.whatsapp.sender'),
                ]);

            $status = $response->successful() ? 'terkirim' : 'gagal';
            $responBody = mb_substr($response->body(), 0, 1000);
        } catch (\Throwable $e) {
            $status = 'gagal';
            $responBody = $e->getMessage();
        }

        return LogNotifikasi::create([
            'user_id' => $userId,
            'kanal' => 'whatsapp',
            'tujuan' => $nomorBersih,
            'judul' => $judulLog,
            'pesan' => $pesan,
            'status' => $status,
            'respon_gateway' => $responBody,
            'konteks_tipe' => $konteksTipe,
            'konteks_id' => $konteksId,
        ]);
    }

    /**
     * Mengirim pengingat tenggat perbaikan temuan / PTK ke GPM, Kaprodi, dan UPM terkait.
     */
    public function kirimPengingatTemuan(TemuanAudit $temuan): int
    {
        $temuan->loadMissing(['sesiPenilaian.prodi.unit']);
        $prodi = $temuan->sesiPenilaian?->prodi;
        $penerima = $this->cariPengelolaProdi($prodi);

        $tenggat = $temuan->tenggat_perbaikan?->format('d M Y') ?? 'Segera ditetapkan';
        $kategoriLbl = $temuan->kategori?->getLabel() ?? 'Temuan';
        $statusLbl = $temuan->status?->getLabel() ?? 'Draf';
        $judul = "Pengingat PTK {$temuan->kode_temuan} ({$prodi?->kode})";
        $pesan = "Temuan {$kategoriLbl} pada {$prodi?->nama}: "
            . str($temuan->uraian_temuan)->limit(160)->toString()
            . " | Status: {$statusLbl} | Tenggat: {$tenggat}.";

        foreach ($penerima as $user) {
            $this->kirimKeUser($user, $judul, $pesan, true, 'temuan_audit', $temuan->id, 'warning');
        }

        return $penerima->count();
    }

    /**
     * Mengirim peringatan masa berlaku SK Akreditasi ke pengelola prodi/UPPS dan LPM.
     */
    public function kirimPeringatanSk(StatusAkreditasi $sk): int
    {
        $sk->loadMissing(['prodi.unit', 'lembagaAkreditasi']);
        $penerima = $this->cariPengelolaProdi($sk->prodi, sertakanLpm: true);

        $namaObjek = $sk->prodi?->nama ?? 'Universitas Annuqayah (APT)';
        $sisa = $sk->labelPeringatan();
        $judul = "Peringatan Masa Berlaku SK Akreditasi — {$namaObjek}";
        $pesan = "SK {$sk->lembagaAkreditasi?->singkatan} Nomor {$sk->nomor_sk} (Peringkat {$sk->peringkat->getLabel()}) "
            . "berlaku sampai {$sk->berlaku_sampai->format('d M Y')} ({$sisa}). Mohon percepat persiapan dokumen & bukti re-akreditasi di SIMUTU-UA.";

        $warna = $sk->warnaPeringatan() === 'danger' ? 'danger' : 'warning';

        foreach ($penerima as $user) {
            $this->kirimKeUser($user, $judul, $pesan, true, 'status_akreditasi', $sk->id, $warna);
        }

        return $penerima->count();
    }

    /**
     * @return Collection<int, User>
     */
    private function cariPengelolaProdi(?Prodi $prodi, bool $sertakanLpm = false): Collection
    {
        $users = collect();

        if ($prodi) {
            $users = User::query()
                ->where(function ($q) use ($prodi): void {
                    $q->where('prodi_id', $prodi->id)
                        ->orWhere(function ($q2) use ($prodi): void {
                            $q2->where('unit_id', $prodi->unit_id)->whereNull('prodi_id');
                        });
                })
                ->get();
        }

        if ($sertakanLpm || $users->isEmpty()) {
            $lpm = User::role(['super_admin', 'lpm'])->get();
            $users = $users->merge($lpm);
        }

        return $users->unique('id')->values();
    }

    private function normalisasiNomorWa(string $nomor): string
    {
        $digit = preg_replace('/\D+/', '', $nomor) ?? '';
        if (str_starts_with($digit, '0')) {
            return '62' . substr($digit, 1);
        }

        return $digit;
    }
}
