<?php

namespace Tests\Feature;

use App\Enums\DomainImpor;
use App\Enums\SumberData;
use App\Models\Dosen;
use App\Models\Prodi;
use App\Models\User;
use App\Services\ExcelStagingService;
use App\Services\ExcelTemplateService;
use App\Services\MetrikProdiCalculator;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PilotTiDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class DataIndukDanImporTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_template_excel_dapat_dibuat_untuk_semua_domain(): void
    {
        $svc = app(ExcelTemplateService::class);

        foreach (DomainImpor::cases() as $domain) {
            $path = $svc->buatFileTemplate($domain);
            $this->assertFileExists($path);
            $this->assertGreaterThan(0, filesize($path));
        }
    }

    public function test_impor_excel_staging_memisahkan_baris_valid_dan_error_lalu_promosi(): void
    {
        Storage::fake('local');
        $relPath = 'impor-excel/test_dosen.xlsx';
        $fullPath = Storage::disk('local')->path($relPath);
        mkdir(dirname($fullPath), 0775, true);

        $writer = new Writer();
        $writer->openToFile($fullPath);
        $writer->addRow(Row::fromValues(['kode_prodi', 'nidn', 'nama', 'pendidikan_terakhir', 'jabatan_akademik', 'status_kepegawaian', 'sertifikat_pendidik', 'sertifikat_profesi', 'bidang_keahlian', 'ewmp', 'aktif']));
        // Baris 2: valid
        $writer->addRow(Row::fromValues(['TI', '0799010101', 'Dosen Uji Satu, M.Kom.', 'S2', 'lektor', 'dtps', 'ya', 'tidak', 'AI', 12.5, 'ya']));
        // Baris 3: error (kode prodi tidak dikenal)
        $writer->addRow(Row::fromValues(['TIDAKADA', '0799010102', 'Dosen Salah Prodi', 'S2', 'lektor', 'dtps', 'tidak', 'tidak', 'AI', 12, 'ya']));
        // Baris 4: error (duplikasi NIDN dalam berkas)
        $writer->addRow(Row::fromValues(['TI', '0799010101', 'Dosen Duplikat NIDN', 'S3', 'lektor', 'dtps', 'ya', 'tidak', 'AI', 12, 'ya']));
        $writer->close();

        $admin = User::where('email', 'admin@annuqayah.ac.id')->firstOrFail();
        $staging = app(ExcelStagingService::class);

        $batch = $staging->prosesKeStaging(DomainImpor::Dosen, $relPath, 'test_dosen.xlsx', $admin);

        $this->assertSame(3, $batch->total_baris);
        $this->assertSame(1, $batch->baris_valid);
        $this->assertSame(2, $batch->baris_error);
        $this->assertSame('siap_promosi', $batch->status);

        $dipromosikan = $staging->promosikan($batch);
        $this->assertSame(1, $dipromosikan);

        $dosen = Dosen::where('nidn', '0799010101')->first();
        $this->assertNotNull($dosen);
        $this->assertSame('Dosen Uji Satu, M.Kom.', $dosen->nama);
        $this->assertSame(SumberData::Excel, $dosen->sumber_data);
        $this->assertSame('dipromosikan', $batch->fresh()->status);
    }

    public function test_kalkulator_metrik_ts_dan_pembekuan_snapshot_pilot_ti(): void
    {
        $this->seed(PilotTiDemoSeeder::class);

        $ti = Prodi::where('kode', 'TI')->firstOrFail();
        $calc = app(MetrikProdiCalculator::class);
        $metrik = $calc->hitung($ti, 2026);

        $this->assertSame(6, $metrik['jumlah_dtps']);
        $this->assertSame(1, $metrik['jumlah_dtps_doktor']);
        $this->assertSame(16.67, $metrik['persen_dtps_doktor']);
        $this->assertSame(4, $metrik['jumlah_dtps_min_lektor']);
        $this->assertSame(66.67, $metrik['persen_dtps_min_lektor']);
        $this->assertSame(1, $metrik['jumlah_dosen_praktisi']);
        $this->assertSame(182, $metrik['mahasiswa_aktif_ts']);
        $this->assertSame(30.33, $metrik['rasio_mhs_per_dtps']);
        $this->assertSame(4, $metrik['total_publikasi_3th']);
        $this->assertSame(3, $metrik['jumlah_penelitian_3th']);
        $this->assertSame(2, $metrik['jumlah_pkm_3th']);
        $this->assertSame(1, $metrik['total_kerja_sama']);
        $this->assertSame(1, $metrik['total_prestasi_3th']);

        $snapshot = $ti->snapshots()->where('tahun_ts', 2026)->firstOrFail();
        $beku = $calc->bekukanSnapshot($snapshot);
        $this->assertTrue($beku->isBeku());
        $this->assertNotNull($beku->dibekukan_pada);

        $this->expectException(\DomainException::class);
        $calc->segarkanSnapshot($beku);
    }
}
