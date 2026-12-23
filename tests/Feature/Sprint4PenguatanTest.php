<?php

namespace Tests\Feature;

use App\Enums\JenisAkreditasi;
use App\Enums\JenisSesiPenilaian;
use App\Enums\KategoriTemuan;
use App\Enums\PeringkatAkreditasi;
use App\Enums\StatusSesiPenilaian;
use App\Enums\TahapAkreditasi;
use App\Models\AksesAsesor;
use App\Models\ButirInstrumen;
use App\Models\LembagaAkreditasi;
use App\Models\LogNotifikasi;
use App\Models\PengajuanAkreditasi;
use App\Models\Prodi;
use App\Models\SesiPenilaian;
use App\Models\StatusAkreditasi;
use App\Models\TemuanAudit;
use App\Models\User;
use App\Models\VersiInstrumen;
use App\Services\AsistenMutuService;
use App\Services\DrafLedService;
use App\Services\MesinPenilaianService;
use App\Services\NotifikasiMutuService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PilotTiDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Sprint4PenguatanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_empat_instrumen_resmi_penuh_240_butir_dan_aturan_skoring_lamdik_lamemba_lamsama(): void
    {
        $infokom = VersiInstrumen::where('kode', 'LAMINFOKOM-IAPS-2.1-S1')->firstOrFail();
        $lamdik = VersiInstrumen::where('kode', 'LAMDIK-IAPSK-3.0-S1')->firstOrFail();
        $lamemba = VersiInstrumen::where('kode', 'LAMEMBA-IAU-S1')->firstOrFail();
        $lamsama = VersiInstrumen::where('kode', 'LAMSAMA-IAPS-3.1-S1')->firstOrFail();

        $this->assertSame(82, $infokom->butir()->count());
        $this->assertSame(65, $lamdik->butir()->count());
        $this->assertSame(58, $lamemba->butir()->count());
        $this->assertSame(35, $lamsama->butir()->count());
        $this->assertSame(500, ButirInstrumen::count());

        $this->assertEquals(400.0, round((float) $lamdik->butir()->sum('bobot'), 2));
        $this->assertSame(6, $lamdik->butir()->where('is_syarat_perlu', true)->count());
        $this->assertSame(8, $lamemba->butir()->where('is_syarat_perlu', true)->count());
        $this->assertSame(10, $lamsama->butir()->where('is_syarat_perlu', true)->count());

        $mesin = app(MesinPenilaianService::class);

        // Uji skoring LAMDIK (PAI)
        $pai = Prodi::where('kode', 'PAI')->firstOrFail();
        $sesiLamdik = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::SimulasiAk,
            'prodi_id' => $pai->id,
            'versi_instrumen_id' => $lamdik->id,
        ]);
        $sesiLamdik->skorButir()->update(['skor_auditor' => 3.5]);
        $hLamdik3 = $mesin->hitungDanSimpan($sesiLamdik->fresh());
        $this->assertEquals(350.0, $hLamdik3['nilai_akhir']);
        $this->assertSame('Unggul (Berlaku 3 Tahun)', $hLamdik3['prediksi_peringkat']);

        // Jatuhkan Syarat Perlu E.15 -> tertahan di Terakreditasi
        $sesiLamdik->skorButir()->whereHas('butir', fn ($q) => $q->where('kode', 'E.15'))->update(['skor_auditor' => 2.0]);
        $hLamdikGagalSp = $mesin->hitungDanSimpan($sesiLamdik->fresh());
        $this->assertSame('Terakreditasi', $hLamdikGagalSp['prediksi_peringkat']);
        $this->assertFalse($hLamdikGagalSp['semua_syarat_perlu_lulus']);

        // Uji skoring kualitatif LAMSAMA (BIO)
        $bio = Prodi::where('kode', 'BIO')->firstOrFail();
        $sesiLamsama = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::SimulasiAk,
            'prodi_id' => $bio->id,
            'versi_instrumen_id' => $lamsama->id,
        ]);
        $sesiLamsama->skorButir()->update(['skor_auditor' => 3.6]);
        $hLamsama5 = $mesin->hitungDanSimpan($sesiLamsama->fresh());
        $this->assertEquals(3.6, $hLamsama5['nilai_akhir']);
        $this->assertSame('Unggul (Berlaku 5 Tahun)', $hLamsama5['prediksi_peringkat']);

        $sesiLamsama->skorButir()->whereHas('butir', fn ($q) => $q->where('kode', 'B.8'))->update(['skor_auditor' => 2.0]);
        $hLamsamaTertahan = $mesin->hitungDanSimpan($sesiLamsama->fresh());
        $this->assertSame('Terakreditasi', $hLamsamaTertahan['prediksi_peringkat']);
    }

    public function test_simulasi_ak_dua_asesor_deteksi_selisih_dan_rekonsiliasi(): void
    {
        $ti = Prodi::where('kode', 'TI')->firstOrFail();
        $infokom = VersiInstrumen::where('kode', 'LAMINFOKOM-IAPS-2.1-S1')->firstOrFail();

        $sesi = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::SimulasiAk,
            'prodi_id' => $ti->id,
            'versi_instrumen_id' => $infokom->id,
            'status' => StatusSesiPenilaian::DeskEvaluation,
        ]);

        $sb = $sesi->skorButir()->firstOrFail();
        $sb->update([
            'skor_asesor_1' => 4.0,
            'skor_asesor_2' => 2.5,
            'catatan_asesor_1' => 'Bukti kurikulum OBE lengkap.',
            'catatan_asesor_2' => 'Perlu penguatan asesmen CPL.',
        ]);
        $sb->refresh();

        $this->assertEquals(1.5, $sb->selisihAsesor());
        $this->assertTrue($sb->perluRekonsiliasi());
        $this->assertEquals(3.25, $sb->skorEfektif());

        $skorFinal = $sb->rekonsiliasi(null, 'Disepakati rerata setelah verifikasi dokumen RPS.');
        $this->assertEquals(3.25, $skorFinal);
        $this->assertEquals(3.25, (float) $sb->fresh()->skor_auditor);
        $this->assertStringContainsString('RPS', (string) $sb->fresh()->catatan_rekonsiliasi);

        // Pastikan RelationManager Lembar Kerja Penilaian Butir dapat dirender tanpa galat query Filament v4
        $admin = User::where('email', 'admin@annuqayah.ac.id')->firstOrFail();
        $this->actingAs($admin)
            ->get("/admin/sesi-penilaian/{$sesi->id}/edit")
            ->assertOk()
            ->assertSee('Lembar Kerja Penilaian Butir');
    }

    public function test_generator_draf_led_otomatis_pdf_word_dan_tampil_di_portal_asesor(): void
    {
        $this->seed(PilotTiDemoSeeder::class);

        $ti = Prodi::where('kode', 'TI')->firstOrFail();
        $infokom = VersiInstrumen::where('kode', 'LAMINFOKOM-IAPS-2.1-S1')->firstOrFail();
        $snapshot = $ti->snapshots()->where('tahun_ts', 2026)->firstOrFail();

        $sesi = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::SimulasiAk,
            'prodi_id' => $ti->id,
            'versi_instrumen_id' => $infokom->id,
            'snapshot_data_id' => $snapshot->id,
        ]);
        $sesi->skorButir()->update(['skor_auditor' => 3.5]);
        app(MesinPenilaianService::class)->hitungDanSimpan($sesi);

        $pengajuan = PengajuanAkreditasi::create([
            'prodi_id' => $ti->id,
            'lembaga_akreditasi_id' => $ti->lembaga_akreditasi_id,
            'versi_instrumen_id' => $infokom->id,
            'snapshot_data_id' => $snapshot->id,
            'sesi_penilaian_id' => $sesi->id,
            'tahun_ts' => 2026,
            'tahap' => TahapAkreditasi::Simulasi,
        ]);

        $ledSvc = app(DrafLedService::class);
        $draf = $ledSvc->bangunDanSimpan($pengajuan);

        $this->assertArrayHasKey('ringkasan_eksekutif', $draf);
        $this->assertArrayHasKey('C1', $draf['kriteria']);
        $this->assertGreaterThan(0, $draf['total_bukti_terverifikasi']);
        $this->assertNotNull($pengajuan->fresh()->draf_led_json);

        // Ekspor PDF & Word
        $pdfResp = $ledSvc->unduhPdf($pengajuan->fresh());
        $this->assertStringStartsWith('%PDF', (string) $pdfResp->getContent());

        $wordResp = $ledSvc->unduhWord($pengajuan->fresh());
        $this->assertStringContainsString('application/msword', (string) $wordResp->headers->get('Content-Type'));
        $this->assertStringContainsString('RINGKASAN EKSEKUTIF', (string) $wordResp->getContent());

        // Tampil di Portal Asesor
        $akses = AksesAsesor::create([
            'pengajuan_akreditasi_id' => $pengajuan->id,
            'nama_asesor' => 'Prof. Dr. Asesor LED',
            'kode_pin' => '654321',
            'berlaku_mulai' => now()->subHour(),
            'berlaku_sampai' => now()->addDays(7),
            'aktif' => true,
        ]);

        $this->post("/asesor/{$akses->token}/masuk", [
            'kode_pin' => '654321',
            'setuju_nda' => '1',
        ])->assertRedirect("/asesor/{$akses->token}");

        $this->get("/asesor/{$akses->token}")
            ->assertOk()
            ->assertSee('Ringkasan Eksekutif Laporan Evaluasi Diri (LED)')
            ->assertSee('Narasi Evaluasi Diri (LED) — C1');
    }

    public function test_asisten_mutu_heuristik_lokal_analisis_kesenjangan_rtl_dan_pengayaan_led(): void
    {
        config(['services.gemini.api_key' => null]);

        $ti = Prodi::where('kode', 'TI')->firstOrFail();
        $infokom = VersiInstrumen::where('kode', 'LAMINFOKOM-IAPS-2.1-S1')->firstOrFail();
        $auditor = User::where('email', 'auditor.fst@annuqayah.ac.id')->firstOrFail();

        $sesi = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::Ami,
            'prodi_id' => $ti->id,
            'versi_instrumen_id' => $infokom->id,
        ]);
        $sesi->skorButir()->update(['skor_auditor' => 3.5]);
        $sesi->skorButir()
            ->whereHas('butir', fn ($q) => $q->where('kode', '1.1.A'))
            ->update(['skor_auditor' => 2.0, 'skor_asesor_1' => 3.5, 'skor_asesor_2' => 2.0]);

        TemuanAudit::create([
            'sesi_penilaian_id' => $sesi->id,
            'kategori' => KategoriTemuan::KtsMayor,
            'uraian_temuan' => 'Dokumen monev CPL semester berjalan belum terdokumentasi.',
            'dibuat_oleh' => $auditor->id,
        ]);

        $asisten = app(AsistenMutuService::class);
        $analisis = $asisten->analisisKesenjanganSesi($sesi->fresh());

        $this->assertSame('heuristik_lokal', $analisis['mode']);
        $this->assertGreaterThanOrEqual(1, $analisis['jumlah_gagal_syarat_perlu']);
        $this->assertNotEmpty($analisis['butir_selisih_tinggi']);
        $this->assertNotEmpty($analisis['rekomendasi_prioritas']);
        $this->assertStringContainsString('PRIORITAS 1', $analisis['ringkasan_teks']);

        $rtl = $asisten->ringkasTemuanDanSaranRtl($sesi->fresh());
        $this->assertStringContainsString('Saran Rencana Tindak Lanjut', $rtl);

        $pengajuan = PengajuanAkreditasi::create([
            'prodi_id' => $ti->id,
            'lembaga_akreditasi_id' => $ti->lembaga_akreditasi_id,
            'versi_instrumen_id' => $infokom->id,
            'sesi_penilaian_id' => $sesi->id,
            'tahun_ts' => 2026,
            'tahap' => TahapAkreditasi::Simulasi,
        ]);

        $hasilLed = $asisten->perkayaNarasiLed($pengajuan, 'C1');
        $this->assertSame('heuristik_lokal', $hasilLed['mode']);
        $this->assertTrue($pengajuan->fresh()->draf_led_json['kriteria']['C1']['diperkaya_ai']);
    }

    public function test_notifikasi_mutu_in_app_dan_whatsapp_simulasi_lokal(): void
    {
        config(['services.whatsapp.url' => null, 'services.whatsapp.token' => null]);

        $ti = Prodi::where('kode', 'TI')->firstOrFail();
        $infokom = VersiInstrumen::where('kode', 'LAMINFOKOM-IAPS-2.1-S1')->firstOrFail();
        $gpmTi = User::where('email', 'gpm.ti@annuqayah.ac.id')->firstOrFail();
        $gpmTi->update(['no_wa' => '0812-3456-7890']);

        $sesi = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::Ami,
            'prodi_id' => $ti->id,
            'versi_instrumen_id' => $infokom->id,
        ]);

        $temuan = TemuanAudit::create([
            'sesi_penilaian_id' => $sesi->id,
            'kategori' => KategoriTemuan::KtsMinor,
            'uraian_temuan' => 'Tindak lanjut survei kepuasan belum dibahas di rapat prodi.',
            'tenggat_perbaikan' => now()->addDays(14),
        ]);

        $sk = StatusAkreditasi::create([
            'jenis' => JenisAkreditasi::Prodi,
            'prodi_id' => $ti->id,
            'lembaga_akreditasi_id' => $ti->lembaga_akreditasi_id,
            'peringkat' => PeringkatAkreditasi::BaikSekali,
            'nomor_sk' => 'SK-TI-TEST-001',
            'tanggal_sk' => now()->subYears(4),
            'berlaku_sampai' => now()->addMonths(6),
        ]);

        $notifSvc = app(NotifikasiMutuService::class);
        $jmlTemuan = $notifSvc->kirimPengingatTemuan($temuan);
        $jmlSk = $notifSvc->kirimPeringatanSk($sk);

        $this->assertGreaterThanOrEqual(1, $jmlTemuan);
        $this->assertGreaterThanOrEqual(1, $jmlSk);
        $this->assertGreaterThanOrEqual(2, $gpmTi->notifications()->count());

        $this->assertDatabaseHas('log_notifikasi', [
            'user_id' => $gpmTi->id,
            'kanal' => 'in_app',
            'status' => 'terkirim',
        ]);
        $this->assertDatabaseHas('log_notifikasi', [
            'user_id' => $gpmTi->id,
            'kanal' => 'whatsapp',
            'tujuan' => '6281234567890',
            'status' => 'simulasi_lokal',
        ]);
    }

    public function test_dashboard_pimpinan_heatmap_23_prodi_dan_log_notifikasi_resource(): void
    {
        $admin = User::where('email', 'admin@annuqayah.ac.id')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Heatmap Kesiapan Mutu')
            ->assertSee('Teknologi Informasi');

        $this->actingAs($admin)
            ->get('/admin/log-notifikasi')
            ->assertOk();
    }

    public function test_semua_sembilan_lembaga_dan_apt_memiliki_instrumen_aktif_dan_skoring_valid(): void
    {
        $this->assertSame(10, VersiInstrumen::count());
        $this->assertSame(500, ButirInstrumen::count());

        // 1. Seluruh 23 Prodi Universitas Annuqayah otomatis terpetakan ke instrumen LAM non-PT yang sesuai
        $semuaProdi = Prodi::with('lembagaAkreditasi')->get();
        $this->assertSame(23, $semuaProdi->count());

        foreach ($semuaProdi as $prodi) {
            $versi = VersiInstrumen::aktifUntukProdi($prodi);
            $this->assertNotNull($versi, "Prodi {$prodi->kode} ({$prodi->lembagaAkreditasi?->kode}) belum memiliki instrumen aktif.");
            $this->assertSame($prodi->lembaga_akreditasi_id, $versi->lembaga_akreditasi_id);
            $this->assertNotSame('PT', $versi->jenjang, "Prodi {$prodi->kode} tidak boleh dipetakan ke instrumen APT Institusi.");
        }

        // Pastikan prodi BAN-PT S1 (HES, HB) memilih BANPT-IAPS-4.0-S1, bukan IAPT-4.0-PT
        $hes = Prodi::where('kode', 'HES')->firstOrFail();
        $this->assertSame('BANPT-IAPS-4.0-S1', VersiInstrumen::aktifUntukProdi($hes)?->kode);

        $mesin = app(MesinPenilaianService::class);

        // 2. BAN-PT IAPS 4.0 S1 (50 butir, bobot 400, Syarat Perlu Peringkat Unggul >= 3.50)
        $banptS1 = VersiInstrumen::where('kode', 'BANPT-IAPS-4.0-S1')->firstOrFail();
        $this->assertSame(50, $banptS1->butir()->count());
        $this->assertEquals(400.0, round((float) $banptS1->butir()->sum('bobot'), 2));

        $sesiBanpt = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::SimulasiAk,
            'prodi_id' => $hes->id,
            'versi_instrumen_id' => $banptS1->id,
        ]);
        $sesiBanpt->skorButir()->update(['skor_auditor' => 3.7]);
        $hBanptUnggul = $mesin->hitungDanSimpan($sesiBanpt->fresh());
        $this->assertEquals(370.0, $hBanptUnggul['nilai_akhir']);
        $this->assertSame('Unggul', $hBanptUnggul['prediksi_peringkat']);

        // Jatuhkan C9.6 (Waktu Tunggu, syarat perlu >= 3.50) ke 3.0 -> tertahan di Baik Sekali!
        $sesiBanpt->skorButir()->whereHas('butir', fn ($q) => $q->where('kode', 'C9.6'))->update(['skor_auditor' => 3.0]);
        $hBanptCapped = $mesin->hitungDanSimpan($sesiBanpt->fresh());
        $this->assertSame('Baik Sekali', $hBanptCapped['prediksi_peringkat']);

        // 3. BAN-PT IAPT 4.0 PT (39 indikator Institusi)
        $banptApt = VersiInstrumen::where('kode', 'BANPT-IAPT-4.0-PT')->firstOrFail();
        $this->assertSame('PT', $banptApt->jenjang);
        $this->assertSame(39, $banptApt->butir()->count());

        // 4. LAM Teknik (TS — 45 butir, bobot 400)
        $lamTeknik = VersiInstrumen::where('kode', 'LAMTEKNIK-IAPS-S1')->firstOrFail();
        $this->assertSame(45, $lamTeknik->butir()->count());
        $this->assertEquals(400.0, round((float) $lamTeknik->butir()->sum('bobot'), 2));
        $ts = Prodi::where('kode', 'TS')->firstOrFail();
        $sesiTeknik = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::SimulasiAk,
            'prodi_id' => $ts->id,
            'versi_instrumen_id' => $lamTeknik->id,
        ]);
        $sesiTeknik->skorButir()->update(['skor_auditor' => 3.8]);
        $this->assertSame('Unggul (Berlaku 5 Tahun)', $mesin->hitungDanSimpan($sesiTeknik->fresh())['prediksi_peringkat']);
        $sesiTeknik->skorButir()->whereHas('butir', fn ($q) => $q->where('kode', 'TK-3.2'))->update(['skor_auditor' => 2.0]);
        $this->assertSame('Terakreditasi', $mesin->hitungDanSimpan($sesiTeknik->fresh())['prediksi_peringkat']);

        // 5. LAMSPAK (IKOM — 36 indikator CRAM, Biner Melampaui)
        $lamspak = VersiInstrumen::where('kode', 'LAMSPAK-IAPS-S1')->firstOrFail();
        $this->assertSame(36, $lamspak->butir()->count());
        $ikom = Prodi::where('kode', 'IKOM')->firstOrFail();
        $sesiSpak = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::SimulasiAk,
            'prodi_id' => $ikom->id,
            'versi_instrumen_id' => $lamspak->id,
        ]);
        $sesiSpak->skorButir()->update(['skor_auditor' => 3.0]);
        $this->assertSame('Unggul (Berlaku 5 Tahun)', $mesin->hitungDanSimpan($sesiSpak->fresh())['prediksi_peringkat']);

        // 6. LAM-PTPI / LAM-PTIP (THP — 42 indikator, bobot 400)
        $lamPtpi = VersiInstrumen::where('kode', 'LAMPTPI-IAPS-1.0-S1')->firstOrFail();
        $this->assertSame(42, $lamPtpi->butir()->count());
        $this->assertEquals(400.0, round((float) $lamPtpi->butir()->sum('bobot'), 2));
        $thp = Prodi::where('kode', 'THP')->firstOrFail();
        $sesiPtpi = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::SimulasiAk,
            'prodi_id' => $thp->id,
            'versi_instrumen_id' => $lamPtpi->id,
        ]);
        $sesiPtpi->skorButir()->update(['skor_auditor' => 3.8]);
        $this->assertSame('Terakreditasi Unggul', $mesin->hitungDanSimpan($sesiPtpi->fresh())['prediksi_peringkat']);

        // 7. LAMGAMA (TP & IAT — 48 indikator, bobot 400, syarat perlu Moderasi Beragama GM-6.2)
        $lamgama = VersiInstrumen::where('kode', 'LAMGAMA-IAPS-1.0-S1')->firstOrFail();
        $this->assertSame(48, $lamgama->butir()->count());
        $this->assertEquals(400.0, round((float) $lamgama->butir()->sum('bobot'), 2));
        $tp = Prodi::where('kode', 'TP')->firstOrFail();
        $sesiGama = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::SimulasiAk,
            'prodi_id' => $tp->id,
            'versi_instrumen_id' => $lamgama->id,
        ]);
        $sesiGama->skorButir()->update(['skor_auditor' => 3.8]);
        $this->assertSame('Unggul (Berlaku 5 Tahun)', $mesin->hitungDanSimpan($sesiGama->fresh())['prediksi_peringkat']);
        $sesiGama->skorButir()->whereHas('butir', fn ($q) => $q->where('kode', 'GM-6.2'))->update(['skor_auditor' => 2.0]);
        $this->assertSame('Terakreditasi', $mesin->hitungDanSimpan($sesiGama->fresh())['prediksi_peringkat']);
    }
}
