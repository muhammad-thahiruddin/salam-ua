<?php

use App\Http\Controllers\Auth\LoginTerpaduController;
use App\Http\Controllers\DokumenBuktiController;
use App\Http\Controllers\PortalAsesorController;
use App\Http\Controllers\SurveiPublikController;
use App\Models\VerifikasiDokumen;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Satu Pintu Masuk Terpadu SALAM-UA (otomatis mengarahkan ke /admin, /unit, atau /audit sesuai peran)
Route::get('/login', [LoginTerpaduController::class, 'tampilForm'])->name('login');
Route::post('/login', [LoginTerpaduController::class, 'masuk'])->name('login.post');
Route::post('/logout', [LoginTerpaduController::class, 'keluar'])->name('logout');

// Kompatibilitas tautan lama agar bookmark /admin/login, /unit/login, /audit/login tetap lancar
Route::redirect('/admin/login', '/login');
Route::redirect('/unit/login', '/login');
Route::redirect('/audit/login', '/login');

// Pratinjau & Unduh Berkas Privat Bank Bukti (Terautentikasi sesuai RBAC & Unit/Prodi)
Route::get('/dokumen-bukti/{bukti}/berkas', [DokumenBuktiController::class, 'berkas'])
    ->middleware('auth')
    ->name('dokumen-bukti.berkas');

// Verifikasi Dokumen Resmi Ber-QR
Route::get('/verifikasi/{token}', function (string $token) {
    $dokumen = VerifikasiDokumen::where('token', $token)->first();

    return response()->view('verifikasi-dokumen', [
        'dokumen' => $dokumen,
    ], $dokumen ? 200 : 404);
})->name('verifikasi.dokumen');

// Portal Survei Anonim & Bukti QR (M7)
Route::prefix('survei')->name('survei.')->group(function () {
    Route::get('/', [SurveiPublikController::class, 'daftar'])->name('daftar');
    Route::get('/bukti/{token}', [SurveiPublikController::class, 'bukti'])->name('bukti');
    Route::get('/{slug}', [SurveiPublikController::class, 'form'])->name('form');
    Route::post('/{slug}', [SurveiPublikController::class, 'kirim'])->name('kirim');
    Route::get('/{slug}/ringkasan-publik', [SurveiPublikController::class, 'ringkasanPublik'])->name('ringkasan');
});

// API Status Pengisian Survei untuk SIAKAD (Syarat KHS)
Route::get('/api/survei/status', [SurveiPublikController::class, 'statusSiakad'])->name('api.survei.status');

// Portal Asesor Eksternal LAM (Read-Only, Berbatas Waktu, Watermark & Log Akses — M6)
Route::prefix('asesor/{token}')->name('asesor.')->group(function () {
    Route::get('/', [PortalAsesorController::class, 'portal'])->name('portal');
    Route::post('/masuk', [PortalAsesorController::class, 'masuk'])->name('masuk');
    Route::get('/dokumen/{bukti}', [PortalAsesorController::class, 'lihatDokumen'])->name('dokumen');
    Route::get('/berkas/{bukti}', [PortalAsesorController::class, 'streamBerkas'])->name('berkas');
    Route::post('/klarifikasi', [PortalAsesorController::class, 'kirimKlarifikasi'])->name('klarifikasi');
});
