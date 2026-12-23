<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginTerpaduController extends Controller
{
    public function tampilForm(): View | RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();
            $target = $user->urlPanelUtama();

            if ($target !== null) {
                return redirect()->to($target);
            }
        }

        return view('auth.login');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $throttleKey = 'login-terpadu:' . Str::lower(trim($credentials['email'])) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $detik = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$detik} detik.",
                ]);
        }

        $remember = (bool) $request->boolean('remember');

        if (! Auth::attempt([
            'email' => Str::lower(trim($credentials['email'])),
            'password' => $credentials['password'],
        ], $remember)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Email atau kata sandi tidak sesuai.',
                ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $panelUtama = $user->urlPanelUtama();

        if ($panelUtama === null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Akun Anda belum memiliki peran aktif pada SALAM-UA. Silakan hubungi LPM Universitas Annuqayah.',
                ]);
        }

        // Gunakan url.intended hanya jika pengguna benar-benar berwenang mengakses panel tujuan tersebut
        $intended = $request->session()->pull('url.intended');
        if (is_string($intended) && $this->bolehKeUrlIntended($user, $intended)) {
            return redirect()->to($intended);
        }

        return redirect()->to($panelUtama);
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    protected function bolehKeUrlIntended(User $user, string $url): bool
    {
        $path = '/' . ltrim((string) (parse_url($url, PHP_URL_PATH) ?? ''), '/');

        if ($path === '/' || $path === '/login' || str_ends_with($path, '/login')) {
            return false;
        }

        if (str_starts_with($path, '/admin')) {
            return $user->bolehAksesPanelId('admin');
        }

        if (str_starts_with($path, '/unit')) {
            return $user->bolehAksesPanelId('unit');
        }

        if (str_starts_with($path, '/audit')) {
            return $user->bolehAksesPanelId('audit');
        }

        return true;
    }
}
