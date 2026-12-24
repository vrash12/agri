<?php

namespace App\Http\Middleware;

use App\Modules\Agriculture\Application\WaterSources;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Water source routes answer 404 until the additive water_sources migration has run.
 * Kept out of controller constructors so route listing and caching never touch the database.
 */
class EnsureWaterSourcesInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(WaterSources::installed(), 404);

        return $next($request);
    }
}
