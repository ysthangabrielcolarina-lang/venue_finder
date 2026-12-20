<?php // read-only JSON API

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Venue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Read-only JSON API for venues.
 *
 * GET /api/venues                          list, with the same filters as the website
 * GET /api/venues/{venue}                  one venue with its amenities
 * GET /api/venues/{venue}/availability     are these dates free? (?start_date=&end_date=)
 */
class VenueApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = [
            'q' => $request->string('q')->trim()->toString(),
            'barangay' => $request->string('barangay')->toString(),
            'guests' => $request->string('guests')->toString(),
            'max_price' => $request->string('max_price')->toString(),
        ];

        // The same scope the website uses, so the two never disagree.
        $venues = Venue::with('barangay:id,name')
            ->withCount('owners')
            ->search($filters)
            ->orderBy('name')
            ->paginate(9)
            ->withQueryString();

        return response()->json([
            'data' => $venues->getCollection()->map(fn (Venue $venue) => $this->present($venue))->values(),
            'meta' => [
                'current_page' => $venues->currentPage(),
                'last_page' => $venues->lastPage(),
                'per_page' => $venues->perPage(),
                'total' => $venues->total(),
            ],
        ]);
    }

    public function show(Venue $venue): JsonResponse
    {
        $venue->load(['barangay:id,name', 'amenities:id,name'])->loadCount('owners');

        return response()->json([
            'data' => $this->present($venue) + [
                'amenities' => $venue->amenities->pluck('name')->values(),
            ],
        ]);
    }

    public function availability(Request $request, Venue $venue): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The dates are not valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        // The database function answers yes or no without revealing anyone's reservation.
        $taken = Reservation::datesTaken($venue->id, $data['start_date'], $data['end_date']);

        return response()->json([
            'venue_id' => $venue->id,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'available' => ! $taken,
        ]);
    }

    // Only public fields. The GCash number, owners and is_verified are not shown.
    private function present(Venue $venue): array
    {
        return [
            'id' => $venue->id,
            'name' => $venue->name,
            'address' => $venue->address,
            'barangay' => $venue->barangay?->name,
            'capacity' => (int) $venue->capacity,
            'base_price' => (float) $venue->base_price,
            'down_payment' => (float) $venue->down_payment,
            'reservable' => $venue->isReservable(),
        ];
    }
}