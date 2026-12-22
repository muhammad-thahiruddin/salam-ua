<?php

namespace Database\Seeders;

use App\Models\Prodi;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $lpm = Unit::where('kode', 'LPM')->first();
        $ftk = Unit::where('kode', 'FTK')->first();
        $fttd = Unit::where('kode', 'FTTD')->first();
        $pai = Prodi::where('kode', 'PAI')->first();
        $ti = Prodi::where('kode', 'TI')->first();

        $admin = User::updateOrCreate(
            ['email' => 'admin@annuqayah.ac.id'],
            [
                'name' => 'Administrator LPM',
                'password' => env('SEED_ADMIN_PASSWORD', 'password'),
                'unit_id' => $lpm?->id,
                'prodi_id' => null,
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles(['super_admin']);

        $gpmPai = User::updateOrCreate(
            ['email' => 'gpm.pai@annuqayah.ac.id'],
            [
                'name' => 'GPM PAI (Contoh)',
                'password' => env('SEED_GPM_PASSWORD', 'password'),
                'unit_id' => $ftk?->id,
                'prodi_id' => $pai?->id,
                'email_verified_at' => now(),
            ]
        );
        $gpmPai->syncRoles(['gpm']);

        // Akun pilot FTTD / Prodi Teknologi Informasi (untuk uji panel /unit & validasi berjenjang)
        $gpmTi = User::updateOrCreate(
            ['email' => 'gpm.ti@annuqayah.ac.id'],
            [
                'name' => 'GPM Teknologi Informasi',
                'password' => env('SEED_GPM_PASSWORD', 'password'),
                'unit_id' => $fttd?->id,
                'prodi_id' => $ti?->id,
                'email_verified_at' => now(),
            ]
        );
        $gpmTi->syncRoles(['gpm']);

        $upmFttd = User::updateOrCreate(
            ['email' => 'upm.fttd@annuqayah.ac.id'],
            [
                'name' => 'UPM Fakultas Teknik & Transformasi Digital',
                'password' => env('SEED_UPM_PASSWORD', 'password'),
                'unit_id' => $fttd?->id,
                'prodi_id' => null,
                'email_verified_at' => now(),
            ]
        );
        $upmFttd->syncRoles(['upm']);

        $fst = Unit::where('kode', 'FST')->first();
        $mat = Prodi::where('kode', 'MAT')->first();

        $auditorFst = User::updateOrCreate(
            ['email' => 'auditor.fst@annuqayah.ac.id'],
            [
                'name' => 'Auditor Internal (Homebase FST)',
                'password' => env('SEED_AUDITOR_PASSWORD', 'password'),
                'unit_id' => $fst?->id,
                'prodi_id' => $mat?->id,
                'email_verified_at' => now(),
            ]
        );
        $auditorFst->syncRoles(['auditor']);

        $auditorFttd = User::updateOrCreate(
            ['email' => 'auditor.fttd@annuqayah.ac.id'],
            [
                'name' => 'Auditor Internal (Homebase FTTD)',
                'password' => env('SEED_AUDITOR_PASSWORD', 'password'),
                'unit_id' => $fttd?->id,
                'prodi_id' => $ti?->id,
                'email_verified_at' => now(),
            ]
        );
        $auditorFttd->syncRoles(['auditor']);
    }
}
