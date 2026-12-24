<?php

namespace App\Http\Middleware;

use App\Modules\Messaging\Application\FarmerMessaging;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Farmer messaging routes answer 404 until the additive messaging migration has run.
 * Kept out of controller constructors so route listing and caching never touch the database.
 */
class EnsureFarmerMessagingInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(FarmerMessaging::installed(), 404);

        return $next($request);
    }
}
