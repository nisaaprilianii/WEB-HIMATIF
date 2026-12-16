<?php

namespace App\Http\Middleware;

use App\Models\Rapat;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menjaga status rapat tetap mutakhir walau scheduler (cron) tidak berjalan.
 * Dibatasi cache maksimal sekali per menit, jadi murah.
 */
class SinkronkanStatusRapat
{
    public function handle(Request $request, Closure $next): Response
    {
        rescue(fn() => Rapat::sinkronkanStatusBerkala());

        return $next($request);
    }
}