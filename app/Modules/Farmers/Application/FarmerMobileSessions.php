<?php

namespace App\Modules\Farmers\Application;

use App\Models\FarmerPortalAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/** Farmer-only bearer sessions. They deliberately cannot authenticate the office Sanctum guard. */
final class FarmerMobileSessions
{
    public const NAME = 'agrilgu-farmer-mobile';

    public function __construct(private FarmerPortalAuthentication $authentication) {}

    public function login(Request $request): array
    {
        $verified = $this->authentication->verifyCredentials($request);
        $issued = DB::transaction(function () use ($verified): array {
            $account = FarmerPortalAccount::query()->lockForUpdate()->find($verified->id);
            abort_unless($account && $account->session_version === $verified->session_version
                && $account->password === $verified->password && $account->activated_at && $account->hasUsableScope(), 401,
                'Please sign in again.');
            $sessions = PersonalAccessToken::query()->where('tokenable_type', $account->getMorphClass())
                ->where('tokenable_id', $account->id)->where('name', self::NAME);
            (clone $sessions)->where('expires_at', '<=', now())->delete();
            $maximum = max(1, min(5, (int) config('farmer_mobile.maximum_sessions', 3)));
            $remove = max(0, (clone $sessions)->count() - $maximum + 1);
            if ($remove > 0) {
                PersonalAccessToken::query()->whereIn('id', (clone $sessions)->orderBy('id')->limit($remove)->pluck('id'))->delete();
            }
            $plain = Str::random(64);
            $expires = now()->addHours(max(1, min(24, (int) config('farmer_mobile.token_hours', 8))));
            $token = new PersonalAccessToken;
            $token->forceFill(['tokenable_type' => $account->getMorphClass(), 'tokenable_id' => $account->id,
                'name' => self::NAME, 'token' => hash('sha256', $plain),
                'abilities' => ['farmer:read', 'farmer-session:'.$account->session_version],
                'expires_at' => $expires, 'last_used_at' => now()])->save();

            return ['token' => $token->id.'|'.$plain, 'expires_at' => $expires->utc()->toIso8601String()];
        }, 3);
        $this->authentication->audit('farmer_mobile_login', $verified, 'Farmer signed in to the mobile app.');

        return $issued + ['token_type' => 'Bearer'];
    }

    /** @return array{0:FarmerPortalAccount,1:PersonalAccessToken}|null */
    public function authenticate(?string $plain): ?array
    {
        if (! is_string($plain) || ! preg_match('/^[1-9]\d{0,18}\|[A-Za-z0-9]{64}$/D', $plain)) {
            return null;
        }
        $token = PersonalAccessToken::findToken($plain);
        if (! $token || $token->name !== self::NAME || ! ($token->tokenable instanceof FarmerPortalAccount)) {
            return null;
        }
        $account = $token->tokenable;
        $lastUsed = $token->last_used_at ?? $token->created_at;
        $idleSeconds = max(1, (int) config('session.idle_timeout', 15)) * 60;
        if (! $token->expires_at || $token->expires_at->isPast() || ! $lastUsed || now()->diffInSeconds($lastUsed, true) >= $idleSeconds
            || $token->abilities !== ['farmer:read', 'farmer-session:'.$account->session_version]
            || ! $account->activated_at || ! $account->password || ! $account->hasUsableScope()) {
            $token->delete();

            return null;
        }
        Gate::forUser($account)->authorize('view', $account);
        $token->forceFill(['last_used_at' => now()])->save();

        return [$account, $token];
    }

    public function logout(FarmerPortalAccount $account, PersonalAccessToken $token): void
    {
        $token->delete();
        $this->authentication->audit('farmer_mobile_logout', $account, 'Farmer mobile session ended.');
    }
}
