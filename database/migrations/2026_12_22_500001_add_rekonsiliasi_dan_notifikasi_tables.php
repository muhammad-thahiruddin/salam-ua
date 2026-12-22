<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skor_butir', function (Blueprint $table): void {
            $table->decimal('skor_asesor_1', 4, 2)->nullable()->after('skor_auditor');
            $table->decimal('skor_asesor_2', 4, 2)->nullable()->after('skor_asesor_1');
            $table->text('catatan_asesor_1')->nullable()->after('catatan_auditor');
            $table->text('catatan_asesor_2')->nullable()->after('catatan_asesor_1');
            $table->text('catatan_rekonsiliasi')->nullable()->after('catatan_asesor_2');
        });

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::create('log_notifikasi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kanal', 30); // in_app | email | whatsapp
            $table->string('tujuan', 190)->nullable();
            $table->string('judul');
            $table->text('pesan');
            $table->string('status', 30)->default('terkirim'); // terkirim | simulasi_lokal | gagal
            $table->text('respon_gateway')->nullable();
            $table->string('konteks_tipe', 100)->nullable();
            $table->unsignedBigInteger('konteks_id')->nullable();
            $table->timestamps();

            $table->index(['kanal', 'status']);
            $table->index(['konteks_tipe', 'konteks_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_notifikasi');
        Schema::dropIfExists('notifications');

        Schema::table('skor_butir', function (Blueprint $table): void {
            $table->dropColumn([
                'skor_asesor_1',
                'skor_asesor_2',
                'catatan_asesor_1',
                'catatan_asesor_2',
                'catatan_rekonsiliasi',
            ]);
        });
    }
};
