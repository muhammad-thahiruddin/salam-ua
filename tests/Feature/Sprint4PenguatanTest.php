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
        $this->assertSame(240, ButirInstrumen::count());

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
}
