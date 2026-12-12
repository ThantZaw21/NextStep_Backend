<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LocationService;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    protected LocationService $locationService;

    public function __construct(LocationService $locationService)
    {
        $this->locationService = $locationService;

        parent::__construct($this->locationService);
    }

    public function countries(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->locationService->getCountries(),
        ]);
    }

    public function states(int $countryId): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->locationService->getStates($countryId),
        ]);
    }

    public function districts(int $stateId): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->locationService->getDistricts($stateId),
        ]);
    }

    public function townships(int $districtId): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->locationService->getTownships($districtId),
        ]);
    }

    public function wards(int $townshipId): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->locationService->getWards($townshipId),
        ]);
    }
}
