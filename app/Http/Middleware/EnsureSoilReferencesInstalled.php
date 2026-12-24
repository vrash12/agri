<?php

namespace App\Http\Middleware;

use App\Modules\Land\Application\SoilReferenceLayers;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Soil reference map routes answer 404 until the additive soil-layer migration has run.
 * Kept out of controller constructors so route listing and caching never touch the database.
 */
class EnsureSoilReferencesInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(SoilReferenceLayers::installed(), 404);

        return $next($request);
    }
}
