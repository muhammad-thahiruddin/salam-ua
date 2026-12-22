<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('versi_instrumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lembaga_akreditasi_id')->constrained('lembaga_akreditasi')->restrictOnDelete();
            $table->string('kode', 60)->unique();
            $table->string('nama');
            $table->string('jenjang', 20)->default('S1');
            $table->string('versi', 30)->default('1.0');
            $table->string('tipe_skoring', 30)->default('berbobot_400');
            $table->decimal('skala_maks', 7, 2)->default(400);
            $table->json('aturan_peringkat_json')->nullable();
            $table->boolean('aktif')->default(true);
            $table->date('berlaku_mulai')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('kriteria_instrumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('versi_instrumen_id')->constrained('versi_instrumen')->cascadeOnDelete();
            $table->string('kode', 30);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('nama');
            $table->decimal('bobot_total', 7, 2)->default(0);
            $table->decimal('syarat_rerata_minimal', 4, 2)->nullable();
            $table->decimal('syarat_semua_butir_minimal', 4, 2)->nullable();
            $table->timestamps();

            $table->unique(['versi_instrumen_id', 'kode']);
        });

        Schema::create('butir_instrumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kriteria_instrumen_id')->constrained('kriteria_instrumen')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('kode', 40);
            $table->string('elemen', 600);
            $table->text('deskriptor')->nullable();
            $table->string('klaster', 10)->default('P'); // I | P | O
            $table->string('tahap_ppepp', 30)->nullable();
            $table->decimal('bobot', 7, 2)->default(0);
            $table->string('tipe_butir', 30)->default('kualitatif');
            $table->text('rumus_kuantitatif')->nullable();
            $table->text('bukti_diharapkan')->nullable();
            $table->json('rubrik_json')->nullable();
            $table->boolean('is_syarat_perlu')->default(false);
            $table->decimal('skor_minimal_syarat_perlu', 4, 2)->nullable();
            $table->timestamps();

            $table->index(['kriteria_instrumen_id', 'urutan']);
        });

        Schema::create('butir_standar_spmi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('butir_instrumen_id')->constrained('butir_instrumen')->cascadeOnDelete();
            $table->foreignId('standar_spmi_id')->constrained('standar_spmi')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['butir_instrumen_id', 'standar_spmi_id'], 'butir_standar_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('butir_standar_spmi');
        Schema::dropIfExists('butir_instrumen');
        Schema::dropIfExists('kriteria_instrumen');
        Schema::dropIfExists('versi_instrumen');
    }
};
