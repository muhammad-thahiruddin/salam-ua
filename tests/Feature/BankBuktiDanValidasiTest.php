<?php

namespace Tests\Feature;

use App\Enums\CakupanBukti;
use App\Enums\KategoriBukti;
use App\Enums\StatusValidasiBukti;
use App\Enums\TipePenyimpananBukti;
use App\Filament\Pages\MatriksKelengkapanBukti;
use App\Filament\Resources\DokumenBuktiResource;
use App\Filament\Resources\DosenResource;
use App\Filament\Resources\ImporBatchResource;
use App\Filament\Resources\KerjaSamaResource;
use App\Filament\Resources\KeuanganProdiResource;
use App\Filament\Resources\KonfigurasiKonektorResource;
use App\Filament\Resources\PenelitianPkmResource;
use App\Filament\Resources\PrestasiMahasiswaResource;
use App\Filament\Resources\PublikasiResource;
use App\Filament\Resources\RekapMahasiswaResource;
use App\Filament\Resources\SnapshotDataResource;
use App\Filament\Resources\StandarSpmiResource;
use App\Models\DokumenBukti;
use App\Models\Prodi;
use App\Models\Unit;
use App\Models\User;
use App\Models\VersiBukti;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankBuktiDanValidasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_pewarisan_bukti_universitas_fakultas_prodi_dan_riwayat_versi(): void
    {
        $ua = Unit::where('kode', 'UA')->firstOrFail();
        $fttd = Unit::where('kode', 'FTTD')->firstOrFail();
        $ftk = Unit::where('kode', 'FTK')->firstOrFail();
        $ti = Prodi::where('kode', 'TI')->firstOrFail();
        $pai = Prodi::where('kode', 'PAI')->firstOrFail();
        $admin = User::where('email', 'admin@annuqayah.ac.id')->firstOrFail();

        $bUniv = DokumenBukti::create([
            'judul' => 'Statuta UA',
            'kategori' => KategoriBukti::SkKebijakan,
            'cakupan' => CakupanBukti::Universitas,
            'unit_id' => $ua->id,
            'tahun' => 2026,
            'diunggah_oleh' => $admin->id,
        ]);
        $bFttd = DokumenBukti::create([
            'judul' => 'Renstra FTTD',
            'kategori' => KategoriBukti::PedomanSop,
            'cakupan' => CakupanBukti::Fakultas,
            'unit_id' => $fttd->id,
            'tahun' => 2026,
            'diunggah_oleh' => $admin->id,
        ]);
        $bTi = DokumenBukti::create([
            'judul' => 'RPS TI 2026',
            'kategori' => KategoriBukti::KurikulumRps,
            'cakupan' => CakupanBukti::Prodi,
            'unit_id' => $fttd->id,
            'prodi_id' => $ti->id,
            'tahun' => 2026,
            'diunggah_oleh' => $admin->id,
        ]);
        $bPai = DokumenBukti::create([
            'judul' => 'RPS PAI 2026',
            'kategori' => KategoriBukti::KurikulumRps,
            'cakupan' => CakupanBukti::Prodi,
            'unit_id' => $ftk->id,
            'prodi_id' => $pai->id,
            'tahun' => 2026,
            'diunggah_oleh' => $admin->id,
        ]);

        // Cek kode otomatis
        $this->assertStringStartsWith('BKT-2026-', $bUniv->kode_bukti);

        // Pewarisan bukti untuk Prodi TI: harus memuat Univ + FTTD + TI, tapi BUKAN PAI
        $idsBerlakuTi = DokumenBukti::berlakuUntukProdi($ti)->pluck('id')->all();
        $this->assertContains($bUniv->id, $idsBerlakuTi);
        $this->assertContains($bFttd->id, $idsBerlakuTi);
        $this->assertContains($bTi->id, $idsBerlakuTi);
        $this->assertNotContains($bPai->id, $idsBerlakuTi);

        // Riwayat versi hybrid: v1 upload -> v2 Google Drive otomatis menonaktifkan v1
        $v1 = VersiBukti::create([
            'dokumen_bukti_id' => $bTi->id,
            'tipe_penyimpanan' => TipePenyimpananBukti::Upload,
            'path_file' => 'bank-bukti/rps_v1.pdf',
            'is_aktif' => true,
        ]);
        $v2 = VersiBukti::create([
            'dokumen_bukti_id' => $bTi->id,
            'tipe_penyimpanan' => TipePenyimpananBukti::GoogleDrive,
            'url_eksternal' => 'https://drive.google.com/file/d/contoh/view',
            'is_aktif' => true,
        ]);

        $this->assertSame(1, $v1->nomor_versi);
        $this->assertSame(2, $v2->nomor_versi);
        $this->assertFalse($v1->fresh()->is_aktif);
        $this->assertTrue($v2->fresh()->is_aktif);
    }

    public function test_validasi_berjenjang_dan_pemisahan_kewenangan(): void
    {
        $fttd = Unit::where('kode', 'FTTD')->firstOrFail();
        $ti = Prodi::where('kode', 'TI')->firstOrFail();
        $gpmTi = User::where('email', 'gpm.ti@annuqayah.ac.id')->firstOrFail();
        $upmFttd = User::where('email', 'upm.fttd@annuqayah.ac.id')->firstOrFail();
        $admin = User::where('email', 'admin@annuqayah.ac.id')->firstOrFail();

        $bukti = DokumenBukti::create([
            'judul' => 'Laporan Monev Pembelajaran TI',
            'kategori' => KategoriBukti::LaporanMonev,
            'cakupan' => CakupanBukti::Prodi,
            'unit_id' => $fttd->id,
            'prodi_id' => $ti->id,
            'tahun' => 2026,
            'diunggah_oleh' => $gpmTi->id,
        ]);

        $bukti->ajukanKeUpm();
        $this->assertSame(StatusValidasiBukti::DiajukanGpm, $bukti->fresh()->status_validasi);

        // Pengunggah (GPM TI) tidak boleh memvalidasi buktinya sendiri
        $this->assertFalse($bukti->fresh()->dapatDivalidasiOleh($gpmTi));

        // UPM FTTD dapat memvalidasi
        $this->assertTrue($bukti->fresh()->dapatDivalidasiOleh($upmFttd));
        $bukti->fresh()->validasiUpm($upmFttd, 'Lengkap sesuai standar');
        $this->assertSame(StatusValidasiBukti::DivalidasiUpm, $bukti->fresh()->status_validasi);

        // UPM tidak boleh memverifikasi tingkat LPM
        $this->assertFalse($bukti->fresh()->dapatDivalidasiOleh($upmFttd));

        // LPM / Super Admin memverifikasi akhir
        $this->assertTrue($bukti->fresh()->dapatDivalidasiOleh($admin));
        $bukti->fresh()->verifikasiLpm($admin, 'Siap tampil di Portal Asesor');
        $this->assertSame(StatusValidasiBukti::TerverifikasiLpm, $bukti->fresh()->status_validasi);
    }

    public function test_akses_semua_halaman_sprint_1_di_panel_admin(): void
    {
        $admin = User::where('email', 'admin@annuqayah.ac.id')->firstOrFail();

        $adminResources = [
            StandarSpmiResource::class,
            KonfigurasiKonektorResource::class,
            DosenResource::class,
            RekapMahasiswaResource::class,
            PublikasiResource::class,
            PenelitianPkmResource::class,
            KerjaSamaResource::class,
            PrestasiMahasiswaResource::class,
            KeuanganProdiResource::class,
            ImporBatchResource::class,
            SnapshotDataResource::class,
            DokumenBuktiResource::class,
        ];

        foreach ($adminResources as $resource) {
            $this->actingAs($admin)
                ->get($resource::getUrl('index', panel: 'admin'))
                ->assertOk();
        }

        $this->actingAs($admin)
            ->get(MatriksKelengkapanBukti::getUrl(panel: 'admin'))
            ->assertOk();
    }

    public function test_akses_panel_unit_untuk_gpm_ti(): void
    {
        $gpmTi = User::where('email', 'gpm.ti@annuqayah.ac.id')->firstOrFail();

        $this->actingAs($gpmTi)->get('/unit')->assertOk();
        $this->actingAs($gpmTi)->get('/unit/bank-bukti')->assertOk();
        $this->actingAs($gpmTi)->get('/unit/matriks-kelengkapan-bukti')->assertOk();
        $this->actingAs($gpmTi)->get('/admin')->assertForbidden();
    }

    public function test_akses_panel_unit_untuk_upm_fttd(): void
    {
        $upmFttd = User::where('email', 'upm.fttd@annuqayah.ac.id')->firstOrFail();

        $this->actingAs($upmFttd)->get('/unit')->assertOk();
        $this->actingAs($upmFttd)->get('/unit/bank-bukti')->assertOk();
        $this->actingAs($upmFttd)->get('/unit/dosen')->assertOk();
    }
}
