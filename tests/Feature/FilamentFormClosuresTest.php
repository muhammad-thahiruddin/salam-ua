<?php

namespace Tests\Feature;

use App\Enums\CakupanBukti;
use App\Enums\JenisSesiPenilaian;
use App\Enums\KategoriBukti;
use App\Enums\StatusSesiPenilaian;
use App\Enums\StatusValidasiBukti;
use App\Filament\Resources\ButirInstrumenResource\Pages\ManageButirInstrumens;
use App\Filament\Resources\DokumenBuktiResource\Pages\CreateDokumenBukti;
use App\Filament\Resources\DokumenSpmiResource\Pages\ManageDokumenSpmis;
use App\Filament\Resources\DosenResource\Pages\ManageDosens;
use App\Filament\Resources\KerjaSamaResource\Pages\ManageKerjaSamas;
use App\Filament\Resources\KeuanganProdiResource\Pages\ManageKeuanganProdis;
use App\Filament\Resources\KonfigurasiKonektorResource\Pages\ManageKonfigurasiKonektors;
use App\Filament\Resources\LembagaAkreditasiResource\Pages\CreateLembagaAkreditasi;
use App\Filament\Resources\PenelitianPkmResource\Pages\ManagePenelitianPkms;
use App\Filament\Resources\PengajuanAkreditasiResource\Pages\CreatePengajuanAkreditasi;
use App\Filament\Resources\PrestasiMahasiswaResource\Pages\ManagePrestasiMahasiswas;
use App\Filament\Resources\ProdiResource\Pages\CreateProdi;
use App\Filament\Resources\PublikasiResource\Pages\ManagePublikasis;
use App\Filament\Resources\RapatTinjauanManajemenResource\Pages\ManageRapatTinjauanManajemens;
use App\Filament\Resources\RekapMahasiswaResource\Pages\ManageRekapMahasiswas;
use App\Filament\Resources\SesiPenilaianResource\Pages\CreateSesiPenilaian;
use App\Filament\Resources\SiklusAmiResource\Pages\ManageSiklusAmis;
use App\Filament\Resources\StandarSpmiResource\Pages\ManageStandarSpmis;
use App\Filament\Resources\StatusAkreditasiResource\Pages\CreateStatusAkreditasi;
use App\Filament\Resources\SurveiResource\Pages\CreateSurvei;
use App\Filament\Resources\TargetCapaianSpmiResource\Pages\ManageTargetCapaianSpmis;
use App\Filament\Resources\TemuanAuditResource\Pages\ManageTemuanAudits;
use App\Filament\Resources\UnitResource\Pages\CreateUnit;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\VersiInstrumenResource\Pages\CreateVersiInstrumen;
use App\Models\DokumenBukti;
use App\Models\Prodi;
use App\Models\SesiPenilaian;
use App\Models\User;
use App\Models\VersiInstrumen;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentFormClosuresTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $admin = User::role('super_admin')->firstOrFail();
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        // Pastikan relasi opsional memiliki data agar semua Select->preload() mengeksekusi getOptionLabelFromRecordUsing()
        $prodi = Prodi::where('kode', 'TI')->firstOrFail();
        $versi = VersiInstrumen::aktifUntukProdi($prodi);

        SesiPenilaian::create([
            'prodi_id' => $prodi->id,
            'versi_instrumen_id' => $versi->id,
            'jenis' => JenisSesiPenilaian::Ami,
            'status' => StatusSesiPenilaian::Persiapan,
        ]);

        DokumenBukti::create([
            'kode_bukti' => 'BKT-TEST-0001',
            'judul' => 'Dokumen Uji Relasi Select',
            'kategori' => KategoriBukti::cases()[0],
            'cakupan' => CakupanBukti::Universitas,
            'tahun' => 2026,
            'status_validasi' => StatusValidasiBukti::TerverifikasiLpm,
            'diunggah_oleh' => $admin->id,
        ]);
    }

    public function test_semua_modal_create_manage_resources_berjalan_tanpa_error_closure(): void
    {
        $managePages = [
            ManageTargetCapaianSpmis::class,
            ManageButirInstrumens::class,
            ManageTemuanAudits::class,
            ManageDokumenSpmis::class,
            ManageDosens::class,
            ManageKerjaSamas::class,
            ManageKeuanganProdis::class,
            ManagePenelitianPkms::class,
            ManagePrestasiMahasiswas::class,
            ManagePublikasis::class,
            ManageRapatTinjauanManajemens::class,
            ManageRekapMahasiswas::class,
            ManageSiklusAmis::class,
            ManageStandarSpmis::class,
        ];

        foreach ($managePages as $pageClass) {
            Livewire::test($pageClass)
                ->assertSuccessful()
                ->mountAction('create')
                ->assertActionMounted('create');
        }

        Livewire::test(ManageKonfigurasiKonektors::class)->assertSuccessful();
    }

    public function test_semua_halaman_create_resources_berjalan_tanpa_error_closure(): void
    {
        $createPages = [
            CreateDokumenBukti::class,
            CreateLembagaAkreditasi::class,
            CreatePengajuanAkreditasi::class,
            CreateProdi::class,
            CreateSesiPenilaian::class,
            CreateStatusAkreditasi::class,
            CreateSurvei::class,
            CreateUnit::class,
            CreateUser::class,
            CreateVersiInstrumen::class,
        ];

        foreach ($createPages as $pageClass) {
            Livewire::test($pageClass)->assertSuccessful();
        }
    }
}
