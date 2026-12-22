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
            MultiLamCoreSeeder::class,
            SurveiTemplateSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
