<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
// use Symfony\Component\HttpFoundation\Response;

class KaryawanMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
   public function handle(Request $request, Closure $next)
{

            /** @var \App\Models\User|null $user */

        $user = auth()->user();

    if (!$user || !in_array($user->role, ['karyawan', 'magang'], true)) {
        abort(403, 'Akses ditolak.');
    }
    return $next($request);
}
}
