<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prodi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->string('kode', 30)->unique();
            $table->string('kode_pddikti', 30)->nullable();
            $table->string('nama');
            $table->string('jenjang', 10);
            $table->foreignId('lembaga_akreditasi_id')->constrained('lembaga_akreditasi')->restrictOnDelete();
            $table->string('status', 20)->default('aktif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prodi');
    }
};
