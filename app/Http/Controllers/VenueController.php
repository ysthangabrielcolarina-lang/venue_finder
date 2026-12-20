<?php

namespace App\Http\Controllers;

use App\Http\Requests\VenueRequest;
use App\Models\Amenity;
use App\Models\Barangay;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VenueController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $filters = [ // Reads the search and filter values
            'q' => $request->string('q')->trim()->toString(),
            'barangay' => $request->string('barangay')->toString(),
            'guests' => $request->string('guests')->toString(),
            'max_price' => $request->string('max_price')->toString(),
        ];

        $sorts = [
            'name' => ['name', 'asc'],
            'price_low' => ['base_price', 'asc'],
            'price_high' => ['base_price', 'desc'],
            'capacity' => ['capacity', 'desc'],
        ];

        $sort = $request->string('sort')->toString();
        if (! array_key_exists($sort, $sorts)) {
            $sort = 'name';
        }
        [$column, $direction] = $sorts[$sort];

        // withCount('owners') adds an owners_count number to each venue in one query.
        // The list uses it to decide which venues can be reserved.
        // An owner only sees the venues they own. Visitors, customers and admins see all of them.
        $venues = Venue::with('barangay')
            ->withCount('owners')
            ->when($user?->role === 'owner', function ($query) use ($user) {
                $query->whereHas('owners', fn ($owners) => $owners->where('users.id', $user->id));
            })
            ->search($filters)
            ->orderBy($column, $direction)
            ->paginate(9)
            ->withQueryString();

        return view('venues.index', [
            'venues' => $venues,
            'filters' => $filters,
            'sort' => $sort,
            'barangays' => Barangay::orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, Venue $venue)
    {
        $user = $request->user();

        // Shows ne venue's page
        if ($user?->role === 'owner' && ! $venue->owners()->where('users.id', $user->id)->exists()) {
            abort(403, 'You can only view your own venues.');
        }

        $venue->load(['barangay', 'amenities'])->loadCount('owners');

        return view('venues.show', compact('venue'));
    }

    public function create() // Add venue form
    {
        Gate::authorize('create', Venue::class);

        return view('venues.create', [
            'barangays' => Barangay::orderBy('name')->get(),
            'amenities' => Amenity::orderBy('name')->get(),
        ]);
    }

    public function store(VenueRequest $request) // Saves a new venue
    {
        Gate::authorize('create', Venue::class);

        $data = $request->validated();

        // $fillable on the model is the second layer of protection:
        $venue = Venue::create(collect($data)->except('amenities')->all());
        $venue->amenities()->sync($data['amenities'] ?? []);

        if ($request->user()->role === 'owner') {
            $venue->owners()->attach($request->user()->id);
        }

        return redirect()->route('venues.show', $venue)->with('status', 'Venue created.');
    }

    public function edit(Venue $venue)
    {
        Gate::authorize('update', $venue);

        return view('venues.edit', [
            'venue' => $venue->load('amenities'),
            'barangays' => Barangay::orderBy('name')->get(),
            'amenities' => Amenity::orderBy('name')->get(),
        ]);
    }

    public function update(VenueRequest $request, Venue $venue) // Save changes in Edit venue
    {
        Gate::authorize('update', $venue);

        $data = $request->validated();

        $venue->update(collect($data)->except('amenities')->all());
        $venue->amenities()->sync($data['amenities'] ?? []);

        return redirect()->route('venues.show', $venue)->with('status', 'Venue updated.');
    }

    public function destroy(Venue $venue)
    {
        Gate::authorize('delete', $venue);

        $venue->delete();

        // Owners go back to their own area, not the full venue list.
        $back = auth()->user()->isOwner() ? 'owner.index' : 'venues.index';

        return redirect()->route($back)->with('status', 'Venue deleted.');
    }
}