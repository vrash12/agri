<?php

namespace App\Http\Middleware;

use App\Modules\Farmers\Application\FarmerMobileSessions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureFarmerMobileSession
{
    public function __construct(private FarmerMobileSessions $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Cookies and office bearer tokens never authorize this API.
        $session = $this->sessions->authenticate($request->bearerToken());
        if ($session === null) {
            return response()->json(['message' => 'Your farmer session has ended. Please sign in again.'], 401);
        }
        [$account, $token] = $session;
        $request->attributes->set('farmerMobileAccount', $account);
        $request->attributes->set('farmerMobileToken', $token);

        return $next($request);
    }
}
