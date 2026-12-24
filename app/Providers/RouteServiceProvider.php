<?php

namespace App\Providers;

use App\Http\Middleware\EnsureFarmerMessagingInstalled;
use App\Http\Middleware\EnsureWaterSourcesInstalled;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        // Answer 404 before a route model queries a table whose migration has not run yet.
        foreach ([EnsureFarmerMessagingInstalled::class, EnsureWaterSourcesInstalled::class] as $guard) {
            $this->app->make(Kernel::class)->addToMiddlewarePriorityBefore(SubstituteBindings::class, $guard);
        }

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            // Mobile farmers often share one carrier or office IP, so each session has its own allowance.
            if ($request->is('api/farmer-mobile', 'api/farmer-mobile/*')) {
                $token = $request->bearerToken();

                return array_values(array_filter([
                    Limit::perMinute(600)->by('farmer-mobile-ip:'.$request->ip()),
                    $token ? Limit::perMinute(60)->by('farmer-mobile:'.substr(hash('sha256', $token), 0, 24)) : null,
                ]));
            }

            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Farmer messaging: counted per farmer session (portal) or mobile token, not per shared IP.
        $farmerKey = function (Request $request): string {
            $portal = Auth::guard('farmer')->id();
            $token = $request->bearerToken();

            return $portal !== null ? 'portal:'.$portal : ($token ? 'mobile:'.substr(hash('sha256', $token), 0, 24) : 'ip:'.$request->ip());
        };
        RateLimiter::for('farmer-message-send', fn (Request $request) => Limit::perMinute(10)->by('send:'.$farmerKey($request)));
        RateLimiter::for('farmer-message-poll', fn (Request $request) => Limit::perMinute(40)->by('poll:'.$farmerKey($request)));

        RateLimiter::for('planted-crop-layer', function (Request $request) {
            return Limit::perMinute(30)
                ->by($request->user()?->getAuthIdentifier() ?? $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'message' => 'Crop drawings are temporarily limited. Wait, then retry the remaining drawings.',
                    ], 429, $headers);
                });
        });

        foreach (['climate-risk-data' => 30, 'climate-risk-forecast' => 12, 'map-usage' => 60] as $name => $maximum) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($maximum)
                ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
        }

        // Ask the map: one question per submit, then bounded 200-ID batches.
        foreach (['map-questions' => [20, 'Map questions'], 'map-layer-batches' => [60, 'Map highlight batches']] as $name => [$maximum, $label]) {
            RateLimiter::for($name, function (Request $request) use ($maximum, $label) {
                return Limit::perMinute($maximum)
                    ->by($request->user()?->getAuthIdentifier() ?? $request->ip())
                    ->response(fn (Request $request, array $headers) => response()->json([
                        'message' => $label.' are temporarily limited. Wait a moment, then try again.',
                        'retry_after' => max(1, (int) ($headers['Retry-After'] ?? 60)),
                    ], 429, $headers));
            });
        }

        // Numeric throttles share one account signature across unrelated routes.
        // Named satellite limits isolate searches, images and ordinary map work.
        foreach (['satellite-observations' => [6, 'picture searches'], 'satellite-images' => [12, 'picture loads']] as $name => [$maximum, $action]) {
            RateLimiter::for($name, function (Request $request) use ($maximum, $action) {
                return Limit::perMinute($maximum)
                    ->by($request->user()?->getAuthIdentifier() ?? $request->ip())
                    ->response(function (Request $request, array $headers) use ($action) {
                        $seconds = max(1, (int) ($headers['Retry-After'] ?? 60));

                        return response()->json([
                            'message' => 'Satellite '.$action.' are temporarily limited. Try again in '.$seconds.' seconds.',
                            'retry_after' => $seconds,
                        ], 429, $headers);
                    });
            });
        }
    }
}
