<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            LembagaAkreditasiSeeder::class,
            UnitSeeder::class,
            ProdiSeeder::class,
            StandarSpmiSeeder::class,
            KonfigurasiKonektorSeeder::class,
            LamInfokomInstrumenSeeder::class,
            LamdikInstrumenSeeder::class,
            LamembaInstrumenSeeder::class,
            LamsamaInstrumenSeeder::class,
            BanPtInstrumenSeeder::class,
            LamTeknikInstrumenSeeder::class,
            LamspakInstrumenSeeder::class,
            LamPtpiInstrumenSeeder::class,
            LamgamaInstrumenSeeder::class,
            SurveiTemplateSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
