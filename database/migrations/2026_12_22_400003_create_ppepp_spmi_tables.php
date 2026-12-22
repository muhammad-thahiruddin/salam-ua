<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_spmi', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 30); // kebijakan | manual | standar | formulir
            $table->string('kode', 40)->unique();
            $table->string('judul');
            $table->string('versi', 20)->default('1.0');
            $table->string('nomor_sk')->nullable();
            $table->date('tanggal_penetapan')->nullable();
            $table->string('status', 30)->default('berlaku'); // draf | berlaku | digantikan
            $table->string('path_file')->nullable();
            $table->string('url_eksternal', 1000)->nullable();
            $table->text('catatan_peningkatan')->nullable();
            $table->timestamps();
        });

        Schema::create('target_capaian_spmi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_spmi_id')->constrained('standar_spmi')->cascadeOnDelete();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->string('indikator');
            $table->string('satuan', 40)->nullable();
            $table->decimal('target_nilai', 10, 2);
            $table->decimal('capaian_nilai', 10, 2)->nullable();
            $table->string('status_monev', 30)->default('belum_dilaporkan'); // belum_dilaporkan | tercapai | melampaui | belum_tercapai
            $table->foreignId('dokumen_bukti_id')->nullable()->constrained('dokumen_bukti')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['standar_spmi_id', 'prodi_id', 'tahun']);
        });

        Schema::create('rapat_tinjauan_manajemen', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('judul');
            $table->unsignedSmallInteger('tahun');
            $table->date('tanggal_rapat');
            $table->string('pimpinan_rapat')->nullable();
            $table->foreignId('siklus_ami_id')->nullable()->constrained('siklus_ami')->nullOnDelete();
            $table->text('agenda')->nullable();
            $table->text('ringkasan_temuan_dan_survei')->nullable();
            $table->text('keputusan_peningkatan')->nullable();
            $table->string('status', 30)->default('terjadwal'); // terjadwal | terlaksana | ditindaklanjuti
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapat_tinjauan_manajemen');
        Schema::dropIfExists('target_capaian_spmi');
        Schema::dropIfExists('dokumen_spmi');
    }
};
