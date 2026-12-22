<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;

class GlobalJobSearchController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'keywords' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $apiKey = config('services.jooble.api_key');

        if (!\is_string($apiKey) || trim($apiKey) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Global job search is not configured.',
            ], 503);
        }

        $payload = [
            'keywords' => trim($validated['keywords']),
            'location' => trim($validated['location'] ?? ''),
            'page' => (int) ($validated['page'] ?? 1),
        ];

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(15)
                ->post(
                    'https://my.jooble.org/api/' . rawurlencode($apiKey),
                    $payload,
                );
        } catch (ConnectionException) {
            return response()->json([
                'success' => false,
                'message' => 'Global job search is temporarily unavailable.',
            ], 502);
        }

        if (!$response->successful()) {
            return response()->json([
                'success' => false,
                'message' => 'Global job search is temporarily unavailable.',
            ], 502);
        }

        $results = $response->json();

        if (!\is_array($results) || !\is_array($results['jobs'] ?? null)) {
            return response()->json([
                'success' => false,
                'message' => 'The global job provider returned an invalid response.',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'jobs' => array_values($results['jobs']),
                'totalCount' => (int) ($results['totalCount'] ?? 0),
            ],
        ]);
    }
}
