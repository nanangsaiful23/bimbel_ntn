<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Menu khusus admin/pemilik. Tentor diarahkan kembali ke halaman depan. */
class HanyaAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            return redirect()->route('dashboard')->with('peringatan', 'Menu tersebut khusus admin.');
        }

        return $next($request);
    }
}
