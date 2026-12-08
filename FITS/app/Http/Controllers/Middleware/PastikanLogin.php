<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Halaman FITS hanya bisa dibuka setelah login.
// Jika belum login, pengguna diarahkan ke halaman login lalu kembali ke halaman tujuan setelah berhasil.
class PastikanLogin
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->session()->has('id_pengguna')) {
            return redirect()->guest(route('login'));
        }

        return $next($request);
    }
}
