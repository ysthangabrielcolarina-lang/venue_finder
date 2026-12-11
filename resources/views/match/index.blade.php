{{-- resources/views/match/index.blade.php --}}
@php
    $labels = ['budget' => 'Budget', 'capacity' => 'Capacity', 'amenities' => 'Amenities', 'travel' => 'Travel'];

    // Green for a strong match, amber for an average one, red for a weak one.
    $tone = fn (int $score) => $score >= 75
        ? ['bar' => 'bg-emerald-500', 'badge' => 'bg-emerald-50 text-emerald-800 ring-emerald-200']
        : ($score >= 50
            ? ['bar' => 'bg-amber-500', 'badge' => 'bg-amber-50 text-amber-800 ring-amber-200']
            : ['bar' => 'bg-red-400', 'badge' => 'bg-red-50 text-red-800 ring-red-200']);
@endphp

<x-layouts.public title="Find my best match" full>
    {{-- Header --}}
    <section class="bg-gradient-to-br from-indigo-600 to-indigo-800">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:py-12">
            <h1 class="text-3xl font-semibold text-white sm:text-4xl">Find my best match</h1>
            <p class="mt-3 max-w-2xl text-indigo-100">Tell us what you need. Every venue gets a score from 0 to 100% for how well it fits, and the best matches come first.</p>
        </div>
    </section>

    <div class="mx-auto max-w-6xl px-4 py-8">
        <div class="grid gap-8 lg:grid-cols-3">

            {{-- The form --}}
            <form method="GET" action="{{ route('match') }}" class="space-y-6 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-1 lg:self-start">
                <div>
                    <label for="guests" class="block text-sm font-medium">Number of guests</label>
                    <input id="guests" name="guests" type="number" min="1" value="{{ $input['guests'] }}" placeholder="For example 80"
                           class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    @error('guests')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="budget" class="block text-sm font-medium">Budget (₱)</label>
                    <input id="budget" name="budget" type="number" min="0" value="{{ $input['budget'] }}" placeholder="For example 20000"
                           class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    @error('budget')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <fieldset>
                    <legend class="text-sm font-medium">Amenities you need or want</legend>
                    <p class="mt-1 text-xs text-gray-500">Venues that have more of these score higher.</p>
                    <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-1">
                        @foreach ($amenities as $amenity)
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" name="amenities[]" value="{{ $amenity->id }}"
                                       class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                       @checked(in_array($amenity->id, $input['amenities'], true))>
                                {{ $amenity->name }}
                            </label>
                        @endforeach
                    </div>
                    @error('amenities.*')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </fieldset>

                <fieldset>
                    <legend class="text-sm font-medium">Where do your guests live?</legend>
                    <p class="mt-1 text-xs text-gray-500">Pick the barangays. Venues that are closer to them score higher. Times are estimates.</p>
                    <div class="mt-2 grid max-h-56 grid-cols-1 gap-2 overflow-y-auto sm:grid-cols-2 lg:grid-cols-1">
                        @foreach ($barangays as $barangay)
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" name="barangays[]" value="{{ $barangay->id }}"
                                       class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                       @checked(in_array($barangay->id, $input['barangays'], true))>
                                {{ $barangay->name }}
                            </label>
                        @endforeach
                    </div>
                    @error('barangays.*')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </fieldset>

                <div class="flex items-center gap-3 border-t border-gray-100 pt-4">
                    <x-btn class="flex-1">Rank the venues</x-btn>
                    @if ($searched)
                        <a href="{{ route('match') }}" class="text-sm text-indigo-700 hover:underline">Clear</a>
                    @endif
                </div>
            </form>

            {{-- The results --}}
            <section class="lg:col-span-2">
                @if (! $searched)
                    <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center">
                        <p class="text-lg font-semibold">Fill in at least one box</p>
                        <p class="mt-1 text-sm text-gray-500">You do not need to fill them all. Only the boxes you fill count towards the score.</p>
                    </div>
                @elseif ($results->isEmpty())
                    <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center">
                        <p class="text-lg font-semibold">No venues to rank</p>
                    </div>
                @else
                    <h2 class="mb-4 text-xl font-semibold">{{ $results->count() }} {{ Str::plural('venue', $results->count()) }}, best match first</h2>

                    <ol class="space-y-4">
                        @foreach ($results as $rank => $result)
                            @php($venue = $result['venue'])
                            @php($color = $tone($result['score']))
                            <li class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium text-gray-500">#{{ $rank + 1 }} &middot; {{ $venue->barangay->name }}</p>
                                        <a href="{{ route('venues.show', $venue) }}" class="text-lg font-semibold leading-snug hover:text-indigo-700">{{ $venue->name }}</a>
                                        <p class="mt-1 text-sm text-gray-500">Up to {{ number_format($venue->capacity) }} guests &middot; from ₱{{ number_format($venue->base_price) }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full px-3 py-1 text-sm font-semibold ring-1 ring-inset {{ $color['badge'] }}">{{ $result['score'] }}% match</span>
                                </div>

                                <div class="mt-3 h-2 overflow-hidden rounded-full bg-gray-100" role="img" aria-label="{{ $result['score'] }} percent match">
                                    <div class="h-full rounded-full {{ $color['bar'] }}" style="width: {{ $result['score'] }}%"></div>
                                </div>

                                <p class="mt-3 text-sm text-gray-700"><span class="font-medium">Why this score:</span> {{ $result['why'] }}</p>

                                <div class="mt-3 flex flex-wrap gap-2">
                                    @foreach ($result['parts'] as $key => $part)
                                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs text-gray-700">{{ $labels[$key] }} {{ $part['score'] }}%</span>
                                    @endforeach
                                </div>

                                <div class="mt-4 flex gap-2 border-t border-gray-100 pt-4">
                                    <x-btn :href="route('venues.show', $venue)" variant="secondary">Details</x-btn>
                                    @if ($venue->isReservable() && auth()->user()?->isCustomer())
                                        <x-btn :href="route('reservations.create', $venue)">Reserve</x-btn>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>

                    <p class="mt-6 text-xs text-gray-500">
                        How the score works: budget 30, capacity 25, amenities 25, travel time 20 points. Only the boxes you filled in count. A venue that cannot hold your guests never scores above 40%. Travel times are estimated from the distance between barangays at an average of 30 km/h (5 minutes or less is full marks, 25 minutes or more is zero), unless a time is saved for that venue.
                    </p>
                @endif
            </section>
        </div>
    </div>
</x-layouts.public>