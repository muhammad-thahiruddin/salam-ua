<?php

namespace Tests\Feature;

use App\Filament\Resources\LembagaAkreditasiResource;
use App\Filament\Resources\ProdiResource;
use App\Filament\Resources\StatusAkreditasiResource;
use App\Filament\Resources\UnitResource;
use App\Filament\Resources\UserResource;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_tamu_diarahkan_ke_halaman_login_admin(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/login')->assertRedirect('/login');
        $this->get('/login')->assertOk();
    }

    public function test_pengguna_gpm_ditolak_mengakses_panel_admin(): void
    {
        $gpm = User::where('email', 'gpm.pai@annuqayah.ac.id')->firstOrFail();

        $this->actingAs($gpm)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_super_admin_dapat_mengakses_dashboard_dan_semua_resource(): void
    {
        $admin = User::where('email', 'admin@annuqayah.ac.id')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();

        $resources = [
            UnitResource::class,
            LembagaAkreditasiResource::class,
            ProdiResource::class,
            StatusAkreditasiResource::class,
            UserResource::class,
        ];

        foreach ($resources as $resource) {
            $url = $resource::getUrl('index');
            $this->actingAs($admin)
                ->get($url)
                ->assertOk();
        }
    }
}
