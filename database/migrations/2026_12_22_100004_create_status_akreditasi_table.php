<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_akreditasi', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->cascadeOnDelete();
            $table->foreignId('lembaga_akreditasi_id')->constrained('lembaga_akreditasi')->restrictOnDelete();
            $table->string('peringkat', 50);
            $table->string('nomor_sk');
            $table->date('tanggal_sk');
            $table->date('berlaku_sampai');
            $table->string('file_sk')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_akreditasi');
    }
};
