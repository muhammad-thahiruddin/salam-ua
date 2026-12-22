<?php

namespace Tests\Feature;

use App\Enums\StatusProdi;
use App\Models\LembagaAkreditasi;
use App\Models\Prodi;
use App\Models\Unit;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimutuSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_menghasilkan_data_organisasi_lam_dan_prodi_sesuai_blueprint(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(10, Unit::count());
        $this->assertSame(9, LembagaAkreditasi::count());
        $this->assertSame(23, Prodi::count());

        $ekspektasiPerLembaga = [
            'LAMSAMA' => 4,
            'LAMDIK' => 4,
            'LAMEMBA' => 4,
            'BANPT' => 4,
            'LAMINFOKOM' => 2,
            'LAMGAMA' => 2,
            'LAMTEKNIK' => 1,
            'LAMSPAK' => 1,
            'LAMPTPI' => 1,
        ];

        $aktual = LembagaAkreditasi::withCount('prodis')
            ->get()
            ->pluck('prodis_count', 'kode')
            ->all();

        foreach ($ekspektasiPerLembaga as $kode => $jumlah) {
            $this->assertSame($jumlah, $aktual[$kode] ?? null, "Jumlah prodi untuk {$kode} tidak sesuai.");
        }

        $this->assertSame('LAMGAMA', Prodi::where('kode', 'TP')->first()?->lembagaAkreditasi?->kode);
        $this->assertSame('LAMGAMA', Prodi::where('kode', 'IAT')->first()?->lembagaAkreditasi?->kode);
        $this->assertSame(StatusProdi::Baru, Prodi::where('kode', 'HB')->first()?->status);
    }
}
