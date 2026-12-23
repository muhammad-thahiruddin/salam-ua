<?php

namespace Tests\Feature;

use App\Enums\CakupanBukti;
use App\Enums\JenisSesiPenilaian;
use App\Enums\KategoriBukti;
use App\Enums\StatusSesiPenilaian;
use App\Enums\StatusValidasiBukti;
use App\Enums\TipePenyimpananBukti;
use App\Models\DokumenBukti;
use App\Models\PenilaiSesi;
use App\Models\Prodi;
use App\Models\SesiPenilaian;
use App\Models\User;
use App\Models\VersiBukti;
use App\Models\VersiInstrumen;
use App\Services\ImporUserExcelService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrioritasUtamaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_halaman_depan_resmi_salam_ua_menampilkan_semua_portal_dan_logo(): void
    {
        $this->assertFileExists(public_path('images/lpm/logo_ua.png'));

        $this->get('/')
            ->assertOk()
            ->assertSee('SALAM-UA')
            ->assertSee('Sistem Administrasi Layanan Akreditasi dan Mutu Universitas Annuqayah')
            ->assertSee('/admin')
            ->assertSee('/unit')
            ->assertSee('/audit')
            ->assertSee('/survei')
            ->assertSee('Verifikasi Keaslian Dokumen Resmi LPM');
    }

    public function test_pratinjau_berkas_privat_bank_bukti_menegakkan_otorisasi_rbac_dan_unit(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bank-bukti/uji_ti_12a.pdf', '%PDF-1.4 contoh isi bukti TI');

        $admin = User::role('super_admin')->firstOrFail();
        $upmFttd = User::where('email', 'upm.fttd@annuqayah.ac.id')->firstOrFail();
        $gpmTi = User::where('email', 'gpm.ti@annuqayah.ac.id')->firstOrFail();
        $gpmPai = User::where('email', 'gpm.pai@annuqayah.ac.id')->firstOrFail();
        $auditorFst = User::where('email', 'auditor.fst@annuqayah.ac.id')->firstOrFail();
        $auditorFttd = User::where('email', 'auditor.fttd@annuqayah.ac.id')->firstOrFail();
        $prodiTi = Prodi::where('kode', 'TI')->firstOrFail();

        $dokTi = DokumenBukti::create([
            'judul' => 'SOP Internal Prodi TI',
            'kategori' => KategoriBukti::PedomanSop,
            'cakupan' => CakupanBukti::Prodi,
            'unit_id' => $prodiTi->unit_id,
            'prodi_id' => $prodiTi->id,
            'tahun' => 2026,
            'status_validasi' => StatusValidasiBukti::DiajukanGpm,
            'diunggah_oleh' => $gpmTi->id,
        ]);

        VersiBukti::create([
            'dokumen_bukti_id' => $dokTi->id,
            'nomor_versi' => 1,
            'tipe_penyimpanan' => TipePenyimpananBukti::Upload,
            'path_file' => 'bank-bukti/uji_ti_12a.pdf',
            'diunggah_oleh' => $gpmTi->id,
            'is_aktif' => true,
        ]);

        // Tamu tidak boleh mengakses berkas privat
        $this->get(route('dokumen-bukti.berkas', $dokTi))->assertRedirect();

        // GPM TI, UPM FTTD, dan Admin/LPM boleh melihat & mengunduh
        $this->flushSession();
        $this->actingAs($gpmTi)->get(route('dokumen-bukti.berkas', $dokTi))->assertOk();
        $this->flushSession();
        $this->actingAs($upmFttd)->get(route('dokumen-bukti.berkas', ['bukti' => $dokTi->id, 'download' => 1]))->assertOk();
        $this->flushSession();
        $this->actingAs($admin)->get(route('dokumen-bukti.berkas', $dokTi))->assertOk();

        // GPM PAI (prodi lain) dan Auditor yang belum ditugaskan ditolak (403)
        $this->flushSession();
        $this->actingAs($gpmPai)->get(route('dokumen-bukti.berkas', $dokTi))->assertForbidden();
        $this->flushSession();
        $this->actingAs($auditorFttd)->get(route('dokumen-bukti.berkas', $dokTi))->assertForbidden();

        // Tugaskan Auditor FST pada sesi AMI Prodi TI -> sekarang boleh membuka bukti TI
        $versi = VersiInstrumen::aktifUntukProdi($prodiTi);
        $sesi = SesiPenilaian::create([
            'prodi_id' => $prodiTi->id,
            'versi_instrumen_id' => $versi->id,
            'jenis' => JenisSesiPenilaian::Ami,
            'status' => StatusSesiPenilaian::DeskEvaluation,
            'tanggal_visitasi' => now()->addDays(5),
            'sesi_waktu' => 'pagi',
        ]);
        PenilaiSesi::create([
            'sesi_penilaian_id' => $sesi->id,
            'user_id' => $auditorFst->id,
            'peran_penilai' => 'ketua',
        ]);

        $this->flushSession();
        $this->actingAs($auditorFst)->get(route('dokumen-bukti.berkas', $dokTi))->assertOk();

        // Dokumen Google Drive mengarahkan ke tautan eksternal
        $dokDrive = DokumenBukti::create([
            'judul' => 'Arsip Besar Drive TI',
            'kategori' => KategoriBukti::DokumentasiFoto,
            'cakupan' => CakupanBukti::Universitas,
            'tahun' => 2026,
            'status_validasi' => StatusValidasiBukti::TerverifikasiLpm,
            'diunggah_oleh' => $admin->id,
        ]);
        VersiBukti::create([
            'dokumen_bukti_id' => $dokDrive->id,
            'nomor_versi' => 1,
            'tipe_penyimpanan' => TipePenyimpananBukti::GoogleDrive,
            'url_eksternal' => 'https://drive.google.com/file/d/contoh-salam-ua/view',
            'diunggah_oleh' => $admin->id,
            'is_aktif' => true,
        ]);

        $this->flushSession();
        $this->actingAs($gpmPai)
            ->get(route('dokumen-bukti.berkas', $dokDrive))
            ->assertRedirect('https://drive.google.com/file/d/contoh-salam-ua/view');
    }

    public function test_halaman_profil_mandiri_dan_impor_akun_excel_berjalan_normal(): void
    {
        $admin = User::role('super_admin')->firstOrFail();
        $gpmTi = User::where('email', 'gpm.ti@annuqayah.ac.id')->firstOrFail();
        $auditorFst = User::where('email', 'auditor.fst@annuqayah.ac.id')->firstOrFail();

        $this->actingAs($admin)->get('/admin/profile')->assertOk()->assertSee('Nomor WhatsApp');
        $this->flushSession();
        $this->actingAs($gpmTi)->get('/unit/profile')->assertOk()->assertSee('Kata Sandi Baru');
        $this->flushSession();
        $this->actingAs($auditorFst)->get('/audit/profile')->assertOk()->assertSee('Kata Sandi Baru');

        // Uji generate template & impor massal akun dari Excel
        $svc = app(ImporUserExcelService::class);
        $templatePath = $svc->buatTemplate();
        $this->assertFileExists($templatePath);

        $hasil1 = $svc->imporDariFile($templatePath, 'SandiUji2026!');
        $this->assertSame(4, $hasil1['dibuat']);
        $this->assertSame(0, $hasil1['dilewati']);

        $kaprodiTi = User::where('email', 'kaprodi.ti@annuqayah.ac.id')->first();
        $this->assertNotNull($kaprodiTi);
        $this->assertTrue($kaprodiTi->hasRole('kaprodi'));
        $this->assertSame('TI', $kaprodiTi->prodi?->kode);
        $this->assertSame('6281234567890', $kaprodiTi->no_wa);

        // Impor ulang berkas sama memperbarui tanpa duplikasi
        $hasil2 = $svc->imporDariFile($templatePath, 'SandiUji2026!');
        $this->assertSame(0, $hasil2['dibuat']);
        $this->assertSame(4, $hasil2['diperbarui']);
    }

    public function test_dasbor_khusus_portal_unit_dan_portal_auditor_tampil_dengan_widget(): void
    {
        $gpmTi = User::where('email', 'gpm.ti@annuqayah.ac.id')->firstOrFail();
        $upmFttd = User::where('email', 'upm.fttd@annuqayah.ac.id')->firstOrFail();
        $auditorFst = User::where('email', 'auditor.fst@annuqayah.ac.id')->firstOrFail();
        $prodiTi = Prodi::where('kode', 'TI')->firstOrFail();

        $this->actingAs($gpmTi)
            ->get('/unit')
            ->assertOk()
            ->assertSee('Bukti Butir LAM')
            ->assertSee('Ringkasan Kesiapan Mutu')
            ->assertSee('Teknologi Informasi');

        $this->flushSession();
        $this->actingAs($upmFttd)
            ->get('/unit')
            ->assertOk()
            ->assertSee('Bank Bukti Unit')
            ->assertSee('Teknologi Informasi');

        $versi = VersiInstrumen::aktifUntukProdi($prodiTi);
        $sesi = SesiPenilaian::create([
            'prodi_id' => $prodiTi->id,
            'versi_instrumen_id' => $versi->id,
            'jenis' => JenisSesiPenilaian::Ami,
            'status' => StatusSesiPenilaian::Visitasi,
            'tanggal_visitasi' => now()->addDays(3),
            'sesi_waktu' => 'pagi',
        ]);
        PenilaiSesi::create([
            'sesi_penilaian_id' => $sesi->id,
            'user_id' => $auditorFst->id,
            'peran_penilai' => 'ketua',
        ]);

        $this->flushSession();
        $this->actingAs($auditorFst)
            ->get('/audit')
            ->assertOk()
            ->assertSee('Sesi AMI / Simulasi Ditugaskan')
            ->assertSee('Progres Penilaian Butir')
            ->assertSee('Sesi Pagi')
            ->assertSee('Buka Lembar Kerja');
    }
}
