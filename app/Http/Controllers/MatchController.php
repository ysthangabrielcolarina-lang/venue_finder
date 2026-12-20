<?php // collects what the customer entered

namespace App\Http\Controllers;

use App\Http\Requests\MatchRequest;
use App\Models\Amenity;
use App\Models\Barangay;
use App\Models\TravelTime;
use App\Models\Venue;
use App\Services\VenueMatcher;

// "Find my best match": the customer lists what they need, and venues are ranked by how many needs they meet.
class MatchController extends Controller
{
    public function __invoke(MatchRequest $request, VenueMatcher $matcher)
    {
        $user = $request->user();
        $data = $request->validated();

        $amenities = Amenity::orderBy('name')->get();
        $barangays = Barangay::orderBy('name')->get();

        $criteria = [
            'guests' => filled($data['guests'] ?? null) ? (int) $data['guests'] : null,
            'budget' => filled($data['budget'] ?? null) ? (float) $data['budget'] : null,
            'amenities' => $amenities->whereIn('id', $data['amenities'] ?? [])->values(),
        ];
        $guestBarangays = $barangays->whereIn('id', $data['barangays'] ?? [])->values();

        $searched = $criteria['guests'] !== null //Check if a user fill the criteria
            || $criteria['budget'] !== null
            || $criteria['amenities']->isNotEmpty()
            || $guestBarangays->isNotEmpty();

        $results = collect();

        if ($searched) { // How many owners each venue has
            $venues = Venue::with(['barangay', 'amenities'])
                ->withCount('owners')
                ->when($user?->role === 'owner', function ($query) use ($user) {
                    $query->whereHas('owners', fn ($owners) => $owners->where('users.id', $user->id));
                })
                ->get();

            // Saved travel times and then ranks the venues
            $stored = TravelTime::whereIn('barangay_id', $guestBarangays->pluck('id'))
                ->whereIn('venue_id', $venues->pluck('id'))
                ->get()
                ->mapWithKeys(fn (TravelTime $time) => [$time->barangay_id.'-'.$time->venue_id => $time->minutes]);

            $results = $matcher->rank($venues, $criteria, $guestBarangays, $stored);
        }

        return view('match.index', [
            'amenities' => $amenities,
            'barangays' => $barangays,
            'input' => [
                'guests' => $data['guests'] ?? '',
                'budget' => $data['budget'] ?? '',
                'amenities' => array_map('intval', $data['amenities'] ?? []),
                'barangays' => array_map('intval', $data['barangays'] ?? []),
            ],
            'searched' => $searched,
            'results' => $results,
        ]);
    }
}