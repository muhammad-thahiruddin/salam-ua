<?php

namespace App\Http\Middleware;

use Filament\Http\Middleware\Authenticate as FilamentAuthenticate;
use Illuminate\Http\Request;

class AuthenticatePanel extends FilamentAuthenticate
{
    /**
     * Arahkan seluruh tamu yang belum login pada panel /admin, /unit, maupun /audit
     * ke satu halaman masuk terpadu (/login).
     */
    protected function redirectTo($request): ?string
    {
        return route('login');
    }
}
