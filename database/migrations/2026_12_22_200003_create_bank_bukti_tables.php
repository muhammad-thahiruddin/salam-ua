<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standar_spmi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('darma', 50); // Pendidikan | Penelitian | PkM | Tambahan
            $table->string('kelompok', 50); // Luaran | Proses | Masukan | Diferensiasi
            $table->string('nama');
            $table->string('pasal_rujukan')->nullable();
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('dokumen_bukti', function (Blueprint $table) {
            $table->id();
            $table->string('kode_bukti', 40)->unique();
            $table->string('judul');
            $table->string('kategori', 40);
            $table->string('cakupan', 20)->default('prodi'); // universitas | fakultas | prodi
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->date('tanggal_terbit')->nullable();
            $table->date('berlaku_sampai')->nullable();
            $table->string('kerahasiaan', 20)->default('asesor'); // publik | internal | asesor
            $table->string('status_validasi', 30)->default('draf');
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('divalidasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('divalidasi_pada')->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamps();

            $table->index(['cakupan', 'unit_id', 'prodi_id', 'status_validasi']);
            $table->index(['tahun', 'kategori']);
        });

        Schema::create('versi_bukti', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dokumen_bukti_id')->constrained('dokumen_bukti')->cascadeOnDelete();
            $table->unsignedInteger('nomor_versi')->default(1);
            $table->string('tipe_penyimpanan', 20)->default('upload'); // upload | google_drive
            $table->string('path_file')->nullable();
            $table->string('url_eksternal', 1000)->nullable();
            $table->string('status_tautan', 20)->default('belum_dicek'); // belum_dicek | aktif | rusak
            $table->timestamp('terakhir_dicek_pada')->nullable();
            $table->text('catatan_perubahan')->nullable();
            $table->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();

            $table->unique(['dokumen_bukti_id', 'nomor_versi']);
        });

        Schema::create('dokumen_bukti_standar_spmi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dokumen_bukti_id')->constrained('dokumen_bukti')->cascadeOnDelete();
            $table->foreignId('standar_spmi_id')->constrained('standar_spmi')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['dokumen_bukti_id', 'standar_spmi_id'], 'bukti_standar_unique');
        });

        Schema::create('tag_butir_bukti', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dokumen_bukti_id')->constrained('dokumen_bukti')->cascadeOnDelete();
            $table->foreignId('lembaga_akreditasi_id')->constrained('lembaga_akreditasi')->cascadeOnDelete();
            $table->string('kode_butir', 50);
            $table->string('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['dokumen_bukti_id', 'lembaga_akreditasi_id', 'kode_butir'], 'bukti_lembaga_butir_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tag_butir_bukti');
        Schema::dropIfExists('dokumen_bukti_standar_spmi');
        Schema::dropIfExists('versi_bukti');
        Schema::dropIfExists('dokumen_bukti');
        Schema::dropIfExists('standar_spmi');
    }
};
