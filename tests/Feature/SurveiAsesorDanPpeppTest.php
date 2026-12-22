<?php

namespace Tests\Feature;

use App\Enums\CakupanBukti;
use App\Enums\JenisSesiPenilaian;
use App\Enums\JenisSurvei;
use App\Enums\KategoriBukti;
use App\Enums\StatusValidasiBukti;
use App\Enums\TahapAkreditasi;
use App\Filament\Pages\SimulasiWhatIf;
use App\Filament\Resources\DokumenSpmiResource;
use App\Filament\Resources\PengajuanAkreditasiResource;
use App\Filament\Resources\RapatTinjauanManajemenResource;
use App\Filament\Resources\SurveiResource;
use App\Filament\Resources\TargetCapaianSpmiResource;
use App\Models\AksesAsesor;
use App\Models\DokumenBukti;
use App\Models\LembagaAkreditasi;
use App\Models\LogAksesAsesor;
use App\Models\PengajuanAkreditasi;
use App\Models\Prodi;
use App\Models\SesiPenilaian;
use App\Models\StandarSpmi;
use App\Models\Survei;
use App\Models\SurveiPartisipasi;
use App\Models\TargetCapaianSpmi;
use App\Models\User;
use App\Models\VersiInstrumen;
use App\Services\LkpsExcelService;
use App\Services\PaketBuktiZipService;
use App\Services\SurveiService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PilotTiDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class SurveiAsesorDanPpeppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_survei_anonim_bukti_qr_api_siakad_ambang_anonimitas_dan_ptk(): void
    {
        $this->assertSame(7, Survei::count());

        $edom = Survei::where('jenis', JenisSurvei::Edom->value)->firstOrFail();
        $ti = Prodi::where('kode', 'TI')->firstOrFail();

        // Daftar & Form publik ramah HP
        $this->get('/survei')->assertOk()->assertSee($edom->judul);
        $this->get("/survei/{$edom->slug}")->assertOk()->assertSee('Jaminan Anonimitas');

        // API SIAKAD sebelum isi -> belum terisi
        $this->getJson("/api/survei/status?nim=202301001&survei={$edom->slug}")
            ->assertOk()
            ->assertJson(['semua_wajib_terisi' => false]);

        // Kirim 1 respons lewat POST form publik
        $resp = $this->post("/survei/{$edom->slug}", [
            'kode_responden' => '202301001',
            'prodi_id' => $ti->id,
            'konteks_kelompok' => 'Pemrograman Web - Kelas A',
            'jawaban' => [
                'EDOM-1' => 2,
                'EDOM-2' => 2,
                'EDOM-3' => 4,
                'EDOM-4' => 4,
            ],
        ]);

        $partisipasi = SurveiPartisipasi::where('kode_responden', '202301001')->firstOrFail();
        $resp->assertRedirect(route('survei.bukti', ['token' => $partisipasi->token_bukti]));
        $this->get(route('survei.bukti', ['token' => $partisipasi->token_bukti]))
            ->assertOk()
            ->assertSee('BUKTI PENGISIAN SURVEI SAH');

        // API SIAKAD setelah isi -> sudah terisi!
        $this->getJson("/api/survei/status?nim=202301001&survei={$edom->slug}")
            ->assertOk()
            ->assertJson(['semua_wajib_terisi' => true]);

        // Cegah pengisian ganda oleh NIM sama
        $svc = app(SurveiService::class);
        try {
            $svc->kirimResponsAnonim($edom, '202301001', $ti->id, 'Pemrograman Web - Kelas A', ['EDOM-1' => 4]);
            $this->fail('Seharusnya menolak pengisian ganda.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('sudah pernah mengisi', $e->getMessage());
        }

        // Ambang anonimitas (default 5): baru 1 respons di Kelas A -> harus terlindungi
        $analisisTerlindungi = $svc->analisis($edom, null, 'Pemrograman Web - Kelas A');
        $this->assertTrue($analisisTerlindungi['terlindungi_anonimitas']);
        $this->assertSame([], $analisisTerlindungi['per_pertanyaan']);

        // Tambah 4 respons lagi (total 5) -> analisis terbuka dan deteksi butir rendah < 3.0!
        for ($i = 2; $i <= 5; $i++) {
            $svc->kirimResponsAnonim($edom, "20230100{$i}", $ti->id, 'Pemrograman Web - Kelas A', [
                'EDOM-1' => 2,
                'EDOM-2' => 2,
                'EDOM-3' => 4,
                'EDOM-4' => 4,
            ]);
        }

        $analisisTerbuka = $svc->analisis($edom, null, 'Pemrograman Web - Kelas A');
        $this->assertFalse($analisisTerbuka['terlindungi_anonimitas']);
        $this->assertSame(5, $analisisTerbuka['jumlah_respons']);
        $this->assertCount(2, $analisisTerbuka['butir_rendah']);

        // Usulan PTK otomatis dari butir skor rendah
        $versi = VersiInstrumen::where('kode', 'LAMINFOKOM-IAPS-2.1-S1')->firstOrFail();
        $sesi = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::Ami,
            'prodi_id' => $ti->id,
            'versi_instrumen_id' => $versi->id,
        ]);
        $jumlahPtk = $svc->buatUsulanPtkDariSurvei($edom, $sesi);
        $this->assertSame(2, $jumlahPtk);

        // Ringkasan publik dapat diakses
        $this->get("/survei/{$edom->slug}/ringkasan-publik")->assertOk()->assertSee('75%');
    }

    public function test_sinkronisasi_tracer_study_ke_data_induk_rekap_mahasiswa(): void
    {
        $tracer = Survei::where('jenis', JenisSurvei::TracerStudy->value)->firstOrFail();
        $ti = Prodi::where('kode', 'TI')->firstOrFail();
        $svc = app(SurveiService::class);

        for ($i = 1; $i <= 5; $i++) {
            $svc->kirimResponsAnonim($tracer, "ALUMNI-{$i}", $ti->id, '2025', [
                'TR_WAKTU_TUNGGU' => 3,
                'TR_KESESUAIAN' => $i <= 4 ? 4 : 2, // 4 dari 5 sesuai = 80%
                'TR_KOMPETENSI' => 4,
            ]);
        }

        $rekap = $svc->sinkronkanTracerKeDataInduk($tracer, $ti);
        $this->assertNotNull($rekap);
        $this->assertEquals(3.0, (float) $rekap->waktu_tunggu_bulan);
        $this->assertEquals(80.0, (float) $rekap->kesesuaian_bidang_persen);
    }

    public function test_portal_asesor_berbatas_waktu_pin_nda_watermark_log_klarifikasi_zip_dan_lkps(): void
    {
        $this->seed(PilotTiDemoSeeder::class);

        $ti = Prodi::where('kode', 'TI')->firstOrFail();
        $infokom = LembagaAkreditasi::where('kode', 'LAMINFOKOM')->firstOrFail();
        $versi = VersiInstrumen::where('kode', 'LAMINFOKOM-IAPS-2.1-S1')->firstOrFail();
        $snapshot = $ti->snapshots()->where('tahun_ts', 2026)->firstOrFail();

        $pengajuan = PengajuanAkreditasi::create([
            'prodi_id' => $ti->id,
            'lembaga_akreditasi_id' => $infokom->id,
            'versi_instrumen_id' => $versi->id,
            'snapshot_data_id' => $snapshot->id,
            'tahun_ts' => 2026,
            'tahap' => TahapAkreditasi::AsesmenLapangan,
        ]);

        // Akses kadaluarsa -> 403
        $aksesExpired = AksesAsesor::create([
            'pengajuan_akreditasi_id' => $pengajuan->id,
            'nama_asesor' => 'Prof. Kadaluarsa',
            'berlaku_mulai' => now()->subDays(10),
            'berlaku_sampai' => now()->subDay(),
        ]);
        $this->get("/asesor/{$aksesExpired->token}")->assertForbidden();

        // Akses aktif
        $akses = AksesAsesor::create([
            'pengajuan_akreditasi_id' => $pengajuan->id,
            'nama_asesor' => 'Prof. Dr. Asesor LAM INFOKOM',
            'instansi' => 'LAM INFOKOM',
            'kode_pin' => '654321',
            'berlaku_mulai' => now()->subHour(),
            'berlaku_sampai' => now()->addDays(7),
            'izinkan_unduh' => false,
        ]);

        // Sebelum PIN/NDA -> tampil layar verifikasi
        $this->get("/asesor/{$akses->token}")
            ->assertOk()
            ->assertSee('Pernyataan Kerahasiaan');

        // PIN salah ditolak
        $this->post("/asesor/{$akses->token}/masuk", [
            'kode_pin' => '000000',
            'setuju_nda' => '1',
        ])->assertSessionHasErrors('kode_pin');

        // PIN benar + NDA disetujui -> masuk portal!
        $this->post("/asesor/{$akses->token}/masuk", [
            'kode_pin' => '654321',
            'setuju_nda' => '1',
        ])->assertRedirect(route('asesor.portal', $akses->token));

        // Buka portal: tampil bukti terverifikasi LPM (BKT-2026-0001) & TIDAK tampil bukti belum verifikasi (BKT-2026-0002)!
        $this->get("/asesor/{$akses->token}")
            ->assertOk()
            ->assertSee('BKT-2026-0001')
            ->assertDontSee('BKT-2026-0002');

        // Buka penampil dokumen -> watermark muncul & log tercatat
        $buktiVerif = DokumenBukti::where('kode_bukti', 'BKT-2026-0001')->firstOrFail();
        $this->get("/asesor/{$akses->token}/dokumen/{$buktiVerif->id}?butir=1.1.B")
            ->assertOk()
            ->assertSee('Prof. Dr. Asesor LAM INFOKOM');

        // Kirim klarifikasi
        $this->post("/asesor/{$akses->token}/klarifikasi", [
            'kode_butir' => '1.1.B',
            'pertanyaan_asesor' => 'Mohon penjelasan implementasi RTM tahun 2026.',
        ])->assertRedirect();

        $this->assertSame(1, $pengajuan->klarifikasi()->count());
        $this->assertGreaterThanOrEqual(4, LogAksesAsesor::where('akses_asesor_id', $akses->id)->count());

        // Ekspor Paket Bukti ZIP berindeks
        $zipPath = app(PaketBuktiZipService::class)->buatPaketZip($pengajuan);
        $this->assertFileExists($zipPath);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath) === true);
        $this->assertNotFalse($zip->locateName('00_DAFTAR_ISI.html'));
        $zip->close();

        // Ekspor LKPS Excel multi-sheet
        $lkpsPath = app(LkpsExcelService::class)->buatFileLkps($ti, 2026);
        $this->assertFileExists($lkpsPath);
        $this->assertGreaterThan(0, filesize($lkpsPath));
    }

    public function test_target_capaian_spmi_otomatis_dan_akses_halaman_sprint_3(): void
    {
        $std01 = StandarSpmi::where('kode', 'STD-01')->firstOrFail();
        $ti = Prodi::where('kode', 'TI')->firstOrFail();

        $melampaui = TargetCapaianSpmi::create([
            'standar_spmi_id' => $std01->id,
            'prodi_id' => $ti->id,
            'tahun' => 2026,
            'indikator' => 'IPK Rata-Rata Lulusan',
            'target_nilai' => 3.25,
            'capaian_nilai' => 3.52,
        ]);
        $this->assertSame('melampaui', $melampaui->status_monev);

        $belum = TargetCapaianSpmi::create([
            'standar_spmi_id' => $std01->id,
            'prodi_id' => $ti->id,
            'tahun' => 2026,
            'indikator' => 'Persentase Lulus Tepat Waktu',
            'target_nilai' => 80,
            'capaian_nilai' => 65,
        ]);
        $this->assertSame('belum_tercapai', $belum->status_monev);

        $admin = User::where('email', 'admin@annuqayah.ac.id')->firstOrFail();

        foreach ([
            SurveiResource::class,
            PengajuanAkreditasiResource::class,
            DokumenSpmiResource::class,
            TargetCapaianSpmiResource::class,
            RapatTinjauanManajemenResource::class,
        ] as $resource) {
            $this->actingAs($admin)
                ->get($resource::getUrl('index', panel: 'admin'))
                ->assertOk();
        }

        $this->actingAs($admin)
            ->get(SimulasiWhatIf::getUrl(panel: 'admin'))
            ->assertOk();
    }
}
