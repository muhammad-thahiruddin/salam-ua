<?php

namespace Tests\Feature;

use App\Enums\JenisSesiPenilaian;
use App\Enums\KategoriTemuan;
use App\Enums\StatusSesiPenilaian;
use App\Enums\StatusTemuan;
use App\Enums\TipeSkoring;
use App\Filament\Resources\ButirInstrumenResource;
use App\Filament\Resources\SesiPenilaianResource;
use App\Filament\Resources\SiklusAmiResource;
use App\Filament\Resources\TemuanAuditResource;
use App\Filament\Resources\VersiInstrumenResource;
use App\Models\LembagaAkreditasi;
use App\Models\PenilaiSesi;
use App\Models\Prodi;
use App\Models\SesiPenilaian;
use App\Models\SiklusAmi;
use App\Models\TemuanAudit;
use App\Models\User;
use App\Models\VersiInstrumen;
use App\Services\DokumenPdfService;
use App\Services\InstrumenExcelService;
use App\Services\MesinPenilaianService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PilotTiDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MesinInstrumenDanAmiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_instrumen_resmi_lam_infokom_82_butir_bobot_400_dan_multi_lam_terseed(): void
    {
        $this->assertSame(10, VersiInstrumen::count());

        $infokom = VersiInstrumen::where('kode', 'LAMINFOKOM-IAPS-2.1-S1')->firstOrFail();
        $this->assertSame(82, $infokom->butir()->count());
        $this->assertEquals(400.0, (float) $infokom->butir()->sum('bobot'));

        $c1 = $infokom->kriteria()->where('kode', 'C1')->firstOrFail();
        $this->assertEquals(3.20, (float) $c1->syarat_rerata_minimal);
        $this->assertEquals(3.00, (float) $c1->syarat_semua_butir_minimal);
    }

    public function test_impor_instrumen_excel_membuat_kriteria_butir_dan_crosswalk(): void
    {
        Storage::fake('local');
        $svc = app(InstrumenExcelService::class);
        $templatePath = $svc->buatTemplate();
        $this->assertFileExists($templatePath);

        $rel = 'impor-instrumen/uji_lamteknik.xlsx';
        Storage::disk('local')->put($rel, file_get_contents($templatePath));

        $lamTeknik = LembagaAkreditasi::where('kode', 'LAMTEKNIK')->firstOrFail();
        $versi = VersiInstrumen::create([
            'lembaga_akreditasi_id' => $lamTeknik->id,
            'kode' => 'LAMTEKNIK-UJI-S1',
            'nama' => 'Instrumen Uji LAM Teknik',
            'jenjang' => 'S1',
            'versi' => '1.0',
            'tipe_skoring' => TipeSkoring::Berbobot400,
            'skala_maks' => 400,
        ]);

        $jumlah = $svc->imporKeVersi($versi, $rel);
        $this->assertSame(1, $jumlah);
        $this->assertSame(1, $versi->butir()->count());
        $this->assertSame(1, $versi->butir()->first()->standarSpmi()->count());
    }

    public function test_rule_engine_lam_infokom_rumus_otomatis_syarat_perlu_dan_na(): void
    {
        $this->seed(PilotTiDemoSeeder::class);

        $ti = Prodi::where('kode', 'TI')->firstOrFail();
        $versi = VersiInstrumen::where('kode', 'LAMINFOKOM-IAPS-2.1-S1')->firstOrFail();
        $snapshot = $ti->snapshots()->where('tahun_ts', 2026)->firstOrFail();

        $sesi = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::Ami,
            'prodi_id' => $ti->id,
            'versi_instrumen_id' => $versi->id,
            'snapshot_data_id' => $snapshot->id,
            'status' => StatusSesiPenilaian::DeskEvaluation,
        ]);

        $this->assertSame(82, $sesi->skorButir()->count());

        $mesin = app(MesinPenilaianService::class);

        // 1. Uji rumus otomatis dari Snapshot TI (butir 2.2.A harus otomatis terhitung 4.0)
        $mesin->hitungDanSimpan($sesi);
        $sb22A = $sesi->skorButir()->whereHas('butir', fn ($q) => $q->where('kode', '2.2.A'))->firstOrFail();
        $this->assertEquals(4.0, (float) $sb22A->skor_otomatis);

        // 2. Semua skor auditor 3.5 -> Nilai 350 -> Unggul (Berlaku 3 Tahun)
        $sesi->skorButir()->update(['skor_auditor' => 3.5]);
        $hasilUnggul3 = $mesin->hitungDanSimpan($sesi->fresh());
        $this->assertEquals(350.0, $hasilUnggul3['nilai_akhir']);
        $this->assertSame('Unggul (Berlaku 3 Tahun)', $hasilUnggul3['prediksi_peringkat']);
        $this->assertTrue($hasilUnggul3['semua_syarat_perlu_lulus']);

        // 3. Jatuhkan 1 butir pengunci C1 (1.1.A = 2.0) -> nilai tetap > 321 tapi tertahan di Terakreditasi!
        $sesi->skorButir()->whereHas('butir', fn ($q) => $q->where('kode', '1.1.A'))->update(['skor_auditor' => 2.0]);
        $hasilTertahan = $mesin->hitungDanSimpan($sesi->fresh());
        $this->assertGreaterThan(321, $hasilTertahan['nilai_akhir']);
        $this->assertSame('Terakreditasi', $hasilTertahan['prediksi_peringkat']);
        $this->assertFalse($hasilTertahan['semua_syarat_perlu_lulus']);

        // 4. Semua skor 4.0 -> Nilai 400 -> Unggul (Berlaku 5 Tahun)
        $sesi->skorButir()->update(['skor_auditor' => 4.0]);
        $hasilUnggul5 = $mesin->hitungDanSimpan($sesi->fresh());
        $this->assertEquals(400.0, $hasilUnggul5['nilai_akhir']);
        $this->assertSame('Unggul (Berlaku 5 Tahun)', $hasilUnggul5['prediksi_peringkat']);

        // 5. Uji N/A pada prodi baru: tandai 5 butir Suplemen sebagai N/A, sisanya 3.5 -> nilai normalisasi tetap 350.0
        $sesi->skorButir()->update(['skor_auditor' => 3.5, 'is_na' => false]);
        $sesi->skorButir()->whereHas('butir.kriteria', fn ($q) => $q->where('kode', 'D'))->update(['is_na' => true, 'alasan_na' => 'Prodi baru']);
        $hasilNa = $mesin->hitungDanSimpan($sesi->fresh());
        $this->assertSame(5, $hasilNa['butir_na']);
        $this->assertEquals(350.0, $hasilNa['nilai_akhir']);
    }

    public function test_rule_engine_lamemba_biner_melampaui(): void
    {
        $es = Prodi::where('kode', 'ES')->firstOrFail();
        $lamemba = VersiInstrumen::where('kode', 'LAMEMBA-IAU-S1')->firstOrFail();

        $sesi = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::Ami,
            'prodi_id' => $es->id,
            'versi_instrumen_id' => $lamemba->id,
        ]);

        // 100% melampaui (>= 90%) + 8 syarat perlu lulus -> Unggul (Berlaku 5 Tahun)
        $sesi->skorButir()->update(['skor_auditor' => 3.0]);
        $hasil5Th = app(MesinPenilaianService::class)->hitungDanSimpan($sesi);

        $this->assertEquals(100.0, $hasil5Th['persen_melampaui']);
        $this->assertSame('Unggul (Berlaku 5 Tahun)', $hasil5Th['prediksi_peringkat']);

        // Turunkan 12 butir non-syarat-perlu menjadi 2.0 -> 46/58 = 79.31% (>= 70%, < 90%) -> Unggul (Berlaku 2 Tahun)
        $nonSyaratIds = $sesi->skorButir()
            ->whereHas('butir', fn ($q) => $q->where('is_syarat_perlu', false))
            ->limit(12)
            ->pluck('id');
        $sesi->skorButir()->whereIn('id', $nonSyaratIds)->update(['skor_auditor' => 2.0]);

        $hasil2Th = app(MesinPenilaianService::class)->hitungDanSimpan($sesi->fresh());
        $this->assertGreaterThanOrEqual(70.0, $hasil2Th['persen_melampaui']);
        $this->assertLessThan(90.0, $hasil2Th['persen_melampaui']);
        $this->assertSame('Unggul (Berlaku 2 Tahun)', $hasil2Th['prediksi_peringkat']);
    }

    public function test_konflik_kepentingan_homebase_dan_bentrok_jadwal_auditor(): void
    {
        $ti = Prodi::where('kode', 'TI')->firstOrFail();
        $kb = Prodi::where('kode', 'KB')->firstOrFail();
        $versi = VersiInstrumen::where('kode', 'LAMINFOKOM-IAPS-2.1-S1')->firstOrFail();
        $auditorFttd = User::where('email', 'auditor.fttd@annuqayah.ac.id')->firstOrFail();
        $auditorFst = User::where('email', 'auditor.fst@annuqayah.ac.id')->firstOrFail();

        $sesiTi = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::Ami,
            'prodi_id' => $ti->id,
            'versi_instrumen_id' => $versi->id,
            'tanggal_visitasi' => '2026-11-14',
            'sesi_waktu' => 'pagi',
        ]);

        // 1. Auditor FTTD tidak boleh mengaudit Prodi TI (homebase fakultas sama)
        try {
            PenilaiSesi::create([
                'sesi_penilaian_id' => $sesiTi->id,
                'user_id' => $auditorFttd->id,
                'peran' => 'ketua_auditor',
            ]);
            $this->fail('Seharusnya menolak konflik kepentingan homebase.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('Konflik kepentingan', $e->getMessage());
        }

        // 2. Auditor FST boleh mengaudit Prodi TI
        $penugasanTi = PenilaiSesi::create([
            'sesi_penilaian_id' => $sesiTi->id,
            'user_id' => $auditorFst->id,
            'peran' => 'ketua_auditor',
        ]);
        $this->assertNotNull($penugasanTi->id);

        // 3. Auditor FST tidak boleh mengaudit Prodi KB di tanggal & sesi waktu yang SAMA (pagi)
        $sesiKbPagi = SesiPenilaian::create([
            'jenis' => JenisSesiPenilaian::Ami,
            'prodi_id' => $kb->id,
            'versi_instrumen_id' => $versi->id,
            'tanggal_visitasi' => '2026-11-14',
            'sesi_waktu' => 'pagi',
        ]);

        try {
            PenilaiSesi::create([
                'sesi_penilaian_id' => $sesiKbPagi->id,
                'user_id' => $auditorFst->id,
                'peran' => 'ketua_auditor',
            ]);
            $this->fail('Seharusnya menolak bentrok jadwal sesi pagi.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('Bentrok jadwal', $e->getMessage());
        }

        // 4. Jika pindah ke sesi siang, boleh!
        $sesiKbPagi->update(['sesi_waktu' => 'siang']);
        $penugasanSiang = PenilaiSesi::create([
            'sesi_penilaian_id' => $sesiKbPagi->id,
            'user_id' => $auditorFst->id,
            'peran' => 'ketua_auditor',
        ]);
        $this->assertNotNull($penugasanSiang->id);
    }

    public function test_siklus_temuan_ptk_cetak_pdf_dan_verifikasi_qr_publik(): void
    {
        $ti = Prodi::where('kode', 'TI')->firstOrFail();
        $versi = VersiInstrumen::where('kode', 'LAMINFOKOM-IAPS-2.1-S1')->firstOrFail();
        $auditorFst = User::where('email', 'auditor.fst@annuqayah.ac.id')->firstOrFail();

        $siklus = SiklusAmi::create([
            'kode' => 'AMI-2026-TEST',
            'nama' => 'AMI 2026 Uji',
            'tahun_ts' => 2026,
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2026-11-30',
            'status' => 'berjalan',
        ]);

        $sesi = SesiPenilaian::create([
            'siklus_ami_id' => $siklus->id,
            'jenis' => JenisSesiPenilaian::Ami,
            'prodi_id' => $ti->id,
            'versi_instrumen_id' => $versi->id,
            'tanggal_visitasi' => '2026-11-14',
            'sesi_waktu' => 'pagi',
        ]);

        $penilai = PenilaiSesi::create([
            'sesi_penilaian_id' => $sesi->id,
            'user_id' => $auditorFst->id,
            'peran' => 'ketua_auditor',
        ]);

        // Siklus Temuan & PTK
        $temuan = TemuanAudit::create([
            'sesi_penilaian_id' => $sesi->id,
            'kategori' => KategoriTemuan::KtsMinor,
            'uraian_temuan' => 'Dokumen RPS semester genap belum memuat rubrik evaluasi CPL.',
            'dibuat_oleh' => $auditorFst->id,
        ]);
        $this->assertStringStartsWith('TMN-TI-2026-', $temuan->kode_temuan);

        $temuan->konfirmasi();
        $temuan->simpanPtk('Belum ada workshop RPS OBE', 'Workshop revisi RPS seluruh MK', 'Review rutin awal semester', 'Kaprodi TI', '2027-01-15');
        $temuan->ajukanVerifikasi();
        $temuan->verifikasiSelesai($auditorFst, 'Seluruh RPS sudah memuat rubrik CPL.');
        $this->assertSame(StatusTemuan::Selesai, $temuan->fresh()->status);

        // Cetak 3 PDF resmi berkop + QR
        $pdfSvc = app(DokumenPdfService::class);
        $respSt = $pdfSvc->suratTugas($penilai);
        $respFt = $pdfSvc->formulirTemuan($sesi);
        $respBa = $pdfSvc->beritaAcaraAmi($sesi);

        $this->assertStringStartsWith('%PDF', $respSt->getContent());
        $this->assertStringStartsWith('%PDF', $respFt->getContent());
        $this->assertStringStartsWith('%PDF', $respBa->getContent());

        // Halaman verifikasi QR publik
        $this->get('/verifikasi/' . $penilai->token_surat_tugas)
            ->assertOk()
            ->assertSee('DOKUMEN SAH');

        $this->get('/verifikasi/' . $sesi->token_verifikasi)
            ->assertOk()
            ->assertSee('BERITA ACARA');

        $this->get('/verifikasi/token-palsu-tidak-ada')->assertNotFound();
    }

    public function test_akses_resource_sprint_2_pada_panel_admin(): void
    {
        $admin = User::where('email', 'admin@annuqayah.ac.id')->firstOrFail();

        foreach ([
            VersiInstrumenResource::class,
            ButirInstrumenResource::class,
            SiklusAmiResource::class,
            SesiPenilaianResource::class,
            TemuanAuditResource::class,
        ] as $resource) {
            $this->actingAs($admin)
                ->get($resource::getUrl('index', panel: 'admin'))
                ->assertOk();
        }
    }

    public function test_akses_panel_audit_untuk_auditor_dan_penolakan_di_admin(): void
    {
        $auditor = User::where('email', 'auditor.fst@annuqayah.ac.id')->firstOrFail();

        $this->actingAs($auditor)->get('/audit')->assertOk();
        $this->actingAs($auditor)->get('/audit/sesi-penilaian')->assertOk();
        $this->actingAs($auditor)->get('/audit/temuan-audit')->assertOk();
        $this->actingAs($auditor)->get('/admin')->assertForbidden();
    }
}
