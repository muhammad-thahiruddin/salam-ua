<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTerpaduTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_semua_panel_mengarahkan_tamu_dan_tautan_lama_ke_login_terpadu(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/unit')->assertRedirect('/login');
        $this->get('/audit')->assertRedirect('/login');

        $this->get('/admin/login')->assertRedirect('/login');
        $this->get('/unit/login')->assertRedirect('/login');
        $this->get('/audit/login')->assertRedirect('/login');

        $this->get('/login')
            ->assertOk()
            ->assertSee('SALAM-UA')
            ->assertSee('Satu Pintu Masuk');
    }

    public function test_login_terpadu_otomatis_mengarahkan_sesuai_peran(): void
    {
        // Super Admin / LPM -> /admin
        $this->post('/login', [
            'email' => 'admin@annuqayah.ac.id',
            'password' => 'password',
        ])->assertRedirect('/admin');

        $this->post('/logout')->assertRedirect('/login');

        // GPM Prodi TI -> /unit
        $this->post('/login', [
            'email' => 'gpm.ti@annuqayah.ac.id',
            'password' => 'password',
        ])->assertRedirect('/unit');

        $this->post('/logout')->assertRedirect('/login');

        // UPM Fakultas FTTD -> /unit
        $this->post('/login', [
            'email' => 'upm.fttd@annuqayah.ac.id',
            'password' => 'password',
        ])->assertRedirect('/unit');

        $this->post('/logout')->assertRedirect('/login');

        // Auditor Internal -> /audit
        $this->post('/login', [
            'email' => 'auditor.fst@annuqayah.ac.id',
            'password' => 'password',
        ])->assertRedirect('/audit');
    }

    public function test_gpm_yang_terlanjur_membuka_admin_tetap_diarahkan_aman_ke_unit_setelah_login(): void
    {
        // Simulasi GPM salah klik /admin sebelum login (mengisi url.intended = /admin)
        $this->get('/admin')->assertRedirect('/login');

        // Setelah login sebagai GPM, sistem tidak menjebak ke 403 /admin melainkan mengarahkan ke /unit
        $this->post('/login', [
            'email' => 'gpm.ti@annuqayah.ac.id',
            'password' => 'password',
        ])->assertRedirect('/unit');
    }

    public function test_sandi_salah_ditolak_dan_pengguna_sudah_login_langsung_ke_panelnya(): void
    {
        $this->from('/login')
            ->post('/login', [
                'email' => 'gpm.ti@annuqayah.ac.id',
                'password' => 'salah-banget',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $gpmTi = User::where('email', 'gpm.ti@annuqayah.ac.id')->firstOrFail();
        $this->actingAs($gpmTi)->get('/login')->assertRedirect('/unit');
    }
}
