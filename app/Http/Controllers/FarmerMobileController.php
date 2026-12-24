<?php

namespace App\Http\Controllers;

use App\Http\Requests\FarmerPortalLoginRequest;
use App\Modules\Farmers\Application\FarmerMobileRecords;
use App\Modules\Farmers\Application\FarmerMobileSessions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class FarmerMobileController extends Controller
{
    public function login(FarmerPortalLoginRequest $request, FarmerMobileSessions $sessions): JsonResponse
    {
        return response()->json($sessions->login($request));
    }

    public function logout(Request $request, FarmerMobileSessions $sessions): Response
    {
        $sessions->logout($request->attributes->get('farmerMobileAccount'), $request->attributes->get('farmerMobileToken'));

        return response()->noContent();
    }

    public function dashboard(Request $request, FarmerMobileRecords $records): JsonResponse
    {
        return response()->json($records->dashboard($request->attributes->get('farmerMobileAccount')));
    }

    public function profile(Request $request, FarmerMobileRecords $records): JsonResponse
    {
        return response()->json($records->profile($request->attributes->get('farmerMobileAccount')));
    }

    public function records(Request $request, string $kind, FarmerMobileRecords $records): JsonResponse
    {
        $data = $request->validate(['page' => ['nullable', 'integer', 'between:1,10000']]);

        return response()->json($records->page($request->attributes->get('farmerMobileAccount'), $kind, (int) ($data['page'] ?? 1)));
    }
}
