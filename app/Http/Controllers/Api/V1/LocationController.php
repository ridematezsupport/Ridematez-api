<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LocationController extends Controller
{
    /**
     * GET /api/v1/locations/states
     * Returns all Indian States/UTs with their location count and dataset version.
     */
    public function states(): JsonResponse
    {
        $rows = DB::table('india_locations_table')
            ->selectRaw('state_name, COUNT(*) as count')
            ->groupBy('state_name')
            ->orderBy('state_name')
            ->get()
            ->map(fn ($row) => [
                'state_name' => $row->state_name,
                'count' => (int) $row->count,
            ])
            ->values();

        return ApiResponse::success([
            'version' => (int) config('locations.version', 1),
            'total_states' => $rows->count(),
            'total_locations' => $rows->sum('count'),
            'states' => $rows,
        ], 'States fetched successfully.');
    }

    /**
     * GET /api/v1/locations?state=Gujarat
     * Returns all locations for the requested state (case-insensitive).
     * Optional: &type=city,town to filter by location_type.
     */
    public function index(Request $request): JsonResponse
    {
        $state = trim((string) $request->query('state', ''));

        if ($state === '') {
            return ApiResponse::error(
                'The state query parameter is required (e.g. ?state=Gujarat).',
                422,
                ['state' => ['Please provide a state name.']],
            );
        }

        $query = DB::table('india_locations_table')
            ->select([
                'id',
                'name',
                'state_name',
                'district_name',
                'location_type',
                'latitude',
                'longitude',
            ])
            ->whereRaw('LOWER(state_name) = ?', [mb_strtolower($state)]);

        $typeParam = trim((string) $request->query('type', ''));
        if ($typeParam !== '') {
            $types = array_values(array_filter(array_map(
                fn (string $t) => strtolower(trim($t)),
                explode(',', $typeParam),
            )));
            if ($types !== []) {
                $query->whereIn('location_type', $types);
            }
        }

        $rows = $query
            ->orderByRaw("CASE location_type
                WHEN 'state' THEN 0
                WHEN 'union_territory' THEN 1
                WHEN 'district' THEN 2
                WHEN 'city' THEN 3
                WHEN 'town' THEN 4
                WHEN 'village' THEN 5
                WHEN 'hamlet' THEN 6
                ELSE 9 END")
            ->orderBy('name')
            ->get();

        if ($rows->isEmpty()) {
            return ApiResponse::error(
                "No locations found for state '{$state}'.",
                404,
            );
        }

        $canonicalState = $rows->first()->state_name;

        $locations = $rows->map(fn ($row) => [
            'id' => (int) $row->id,
            'name' => $row->name,
            'state_name' => $row->state_name,
            'district_name' => $row->district_name ?? '',
            'location_type' => $row->location_type,
            'latitude' => (float) $row->latitude,
            'longitude' => (float) $row->longitude,
        ])->values();

        return ApiResponse::success([
            'version' => (int) config('locations.version', 1),
            'state_name' => $canonicalState,
            'total' => $locations->count(),
            'locations' => $locations,
        ], 'Locations fetched successfully.');
    }
}
