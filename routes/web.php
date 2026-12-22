<?php

use App\Models\VerifikasiDokumen;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/verifikasi/{token}', function (string $token) {
    $dokumen = VerifikasiDokumen::where('token', $token)->first();

    return response()->view('verifikasi-dokumen', [
        'dokumen' => $dokumen,
    ], $dokumen ? 200 : 404);
})->name('verifikasi.dokumen');
