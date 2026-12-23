<?php

namespace Tests\Feature;

use App\Enums\CakupanBukti;
use App\Enums\JenisSesiPenilaian;
use App\Enums\KategoriBukti;
use App\Enums\StatusSesiPenilaian;
use App\Enums\StatusValidasiBukti;
use App\Enums\TipePenyimpananBukti;
use App\Filament\Pages\BuktiPerButirLam;
use App\Models\ButirInstrumen;
use App\Models\DokumenBukti;
use App\Models\PengajuanAkreditasi;
use App\Models\Prodi;
use App\Models\SesiPenilaian;
use App\Models\SkorButir;
use App\Models\TagButirBukti;
use App\Models\User;
use App\Models\VersiInstrumen;
use App\Services\DrafLedService;
use App\Support\PemetaBuktiButir;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BuktiPerButirLamTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_gpm_ti_dapat_mengakses_matriks_bukti_per_butir_dan_whatif_dengan_tampilan_rapi(): void
    {
        $gpmTi = User::where('email', 'gpm.ti@annuqayah.ac.id')->firstOrFail();

        $this->actingAs($gpmTi)
            ->get('/unit/matriks-kelengkapan-bukti')
            ->assertOk()
            ->assertSee('salam-kpi-grid')
            ->assertSee('Kelola Bukti per Butir LAM');

        $this->actingAs($gpmTi)
            ->get('/unit/bukti-per-butir-lam')
            ->assertOk()
            ->assertSee('salam-bpb-kpis')
            ->assertSee('1.2.A');

        $this->actingAs($gpmTi)
            ->get('/unit/simulasi-what-if')
            ->assertOk()
            ->assertSee('salam-wi-grid4');
    }

    public function test_gpm_ti_dapat_unggah_bukti_langsung_dan_kaitkan_bank_bukti_pada_butir_12a(): void
    {
        $gpmTi = User::where('email', 'gpm.ti@annuqayah.ac.id')->firstOrFail();
        $admin = User::role('super_admin')->firstOrFail();
        $prodiTi = Prodi::where('kode', 'TI')->firstOrFail();
        $versi = VersiInstrumen::aktifUntukProdi($prodiTi);

        $butir12A = ButirInstrumen::whereHas('kriteria', fn ($q) => $q->where('versi_instrumen_id', $versi->id))
            ->where('kode', '1.2.A')
            ->firstOrFail();

        // Dokumen warisan Universitas yang sudah tersedia di Bank Bukti
        $dokUniv = DokumenBukti::create([
            'judul' => 'Statuta & Pedoman Tata Kelola Universitas Annuqayah',
            'kategori' => KategoriBukti::SkKebijakan,
            'cakupan' => CakupanBukti::Universitas,
            'tahun' => 2026,
            'status_validasi' => StatusValidasiBukti::TerverifikasiLpm,
            'diunggah_oleh' => $admin->id,
        ]);

        $this->actingAs($gpmTi);
        Filament::setCurrentPanel(Filament::getPanel('unit'));

        // 1. Unggah bukti baru langsung dari baris butir 1.2.A
        Livewire::test(BuktiPerButirLam::class)
            ->assertSuccessful()
            ->callAction(
                TestAction::make('unggahBukti')->table($butir12A),
                data: [
                    'judul' => 'Laporan Pelaksanaan SOP Akademik & PPEPP Prodi TI 2026',
                    'kategori' => KategoriBukti::PedomanSop->value,
                    'tahun' => 2026,
                    'cakupan' => CakupanBukti::Prodi->value,
                    'tipe_penyimpanan' => TipePenyimpananBukti::GoogleDrive->value,
                    'url_eksternal' => 'https://drive.google.com/file/d/bukti-12a-ti/view',
                    'keterangan' => 'Bukti pelaksanaan SOP akademik dan PPEPP',
                    'ajukan_sekarang' => true,
                ]
            )
            ->assertHasNoActionErrors();

        $dokBaru = DokumenBukti::where('judul', 'Laporan Pelaksanaan SOP Akademik & PPEPP Prodi TI 2026')->first();
        $this->assertNotNull($dokBaru);
        $this->assertSame(StatusValidasiBukti::DiajukanGpm, $dokBaru->status_validasi);
        $this->assertSame($prodiTi->id, $dokBaru->prodi_id);
        $this->assertNotNull($dokBaru->versiAktif);
        $this->assertSame('https://drive.google.com/file/d/bukti-12a-ti/view', $dokBaru->versiAktif->url_eksternal);

        // Otomatis tertag LAM INFOKOM · 1.2.A dan crosswalk STD-04
        $this->assertTrue(TagButirBukti::where([
            'dokumen_bukti_id' => $dokBaru->id,
            'lembaga_akreditasi_id' => $prodiTi->lembaga_akreditasi_id,
            'kode_butir' => '1.2.A',
        ])->exists());
        $this->assertTrue($dokBaru->standarSpmi()->where('kode', 'STD-04')->exists());

        // 2. Kaitkan dokumen Bank Bukti yang sudah ada (warisan Universitas) ke butir 1.2.A tanpa duplikasi
        Livewire::test(BuktiPerButirLam::class)
            ->callAction(
                TestAction::make('kaitkanBankBukti')->table($butir12A),
                data: [
                    'dokumen_bukti_ids' => [$dokBaru->id, $dokUniv->id],
                ]
            )
            ->assertHasNoActionErrors();

        $this->assertTrue(TagButirBukti::where([
            'dokumen_bukti_id' => $dokUniv->id,
            'lembaga_akreditasi_id' => $prodiTi->lembaga_akreditasi_id,
            'kode_butir' => '1.2.A',
        ])->exists());
        $this->assertSame(2, DokumenBukti::count());
    }

    public function test_sinkronisasi_bukti_dari_lembar_kerja_ami_ke_draf_led_dan_pemeta_butir(): void
    {
        $admin = User::role('super_admin')->firstOrFail();
        $prodiTi = Prodi::where('kode', 'TI')->firstOrFail();
        $versi = VersiInstrumen::aktifUntukProdi($prodiTi);

        $butir12A = ButirInstrumen::whereHas('kriteria', fn ($q) => $q->where('versi_instrumen_id', $versi->id))
            ->where('kode', '1.2.A')
            ->with('standarSpmi:id')
            ->firstOrFail();

        // Dokumen terverifikasi LPM TANPA tag kode butir & TANPA crosswalk SPMI, hanya ditautkan lewat SkorButir AMI
        $dokHanyaDiAmi = DokumenBukti::create([
            'judul' => 'Notulen Rapat Evaluasi Tata Kelola TI',
            'kategori' => KategoriBukti::NotulenDaftarHadir,
            'cakupan' => CakupanBukti::Prodi,
            'unit_id' => $prodiTi->unit_id,
            'prodi_id' => $prodiTi->id,
            'tahun' => 2026,
            'status_validasi' => StatusValidasiBukti::TerverifikasiLpm,
            'diunggah_oleh' => $admin->id,
        ]);

        $sesi = SesiPenilaian::create([
            'prodi_id' => $prodiTi->id,
            'versi_instrumen_id' => $versi->id,
            'jenis' => JenisSesiPenilaian::Ami,
            'status' => StatusSesiPenilaian::Visitasi,
        ]);

        $skor = SkorButir::updateOrCreate(
            [
                'sesi_penilaian_id' => $sesi->id,
                'butir_instrumen_id' => $butir12A->id,
            ],
            [
                'skor_mandiri' => 3.5,
                'skor_auditor' => 3.5,
            ]
        );
        $skor->dokumenBukti()->attach($dokHanyaDiAmi->id);

        $semuaBukti = DokumenBukti::berlakuUntukProdi($prodiTi)->with(['standarSpmi', 'tagButir'])->get();
        $cocok = PemetaBuktiButir::saringUntukButir($semuaBukti, $butir12A, (int) $prodiTi->lembaga_akreditasi_id, [$dokHanyaDiAmi->id]);

        $this->assertTrue($cocok->contains('id', $dokHanyaDiAmi->id));

        $pengajuan = PengajuanAkreditasi::create([
            'kode' => 'AKR-TI-SYNC-01',
            'prodi_id' => $prodiTi->id,
            'lembaga_akreditasi_id' => $prodiTi->lembaga_akreditasi_id,
            'versi_instrumen_id' => $versi->id,
            'sesi_penilaian_id' => $sesi->id,
            'tahun_ts' => 2026,
        ]);

        $draf = app(DrafLedService::class)->bangunDanSimpan($pengajuan);
        $kritC1 = $draf['kriteria']['C1'] ?? null;
        $this->assertNotNull($kritC1);
        $this->assertGreaterThanOrEqual(1, $kritC1['jumlah_bukti_terverifikasi']);
        $this->assertStringContainsString('Notulen Rapat Evaluasi Tata Kelola TI', $kritC1['narasi_evaluasi']);
    }
}
