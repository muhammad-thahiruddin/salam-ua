<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lembaga_akreditasi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('singkatan', 50);
            $table->string('nama');
            $table->string('website')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lembaga_akreditasi');
    }
};
