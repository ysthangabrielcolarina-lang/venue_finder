{{-- resources/views/match/index.blade.php --}}
@php
    // Colours are inline so the page looks right even if the stylesheet was not rebuilt.
    // Great = green, Good = teal, Fair = amber, Poor = red, Too small = gray.
    $tones = [
        'Great match' => ['solid' => '#10b981', 'soft' => '#d1fae5', 'text' => '#065f46'],
        'Good match' => ['solid' => '#14b8a6', 'soft' => '#ccfbf1', 'text' => '#115e59'],
        'Fair match' => ['solid' => '#f59e0b', 'soft' => '#fef3c7', 'text' => '#92400e'],
        'Poor match' => ['solid' => '#f87171', 'soft' => '#fee2e2', 'text' => '#991b1b'],
        'Too small' => ['solid' => '#9ca3af', 'soft' => '#f3f4f6', 'text' => '#374151'],
    ];
    $plain = ['solid' => '#6366f1', 'soft' => '#e0e7ff', 'text' => '#3730a3'];
    $needNames = ['budget' => 'Budget', 'capacity' => 'Capacity', 'amenities' => 'Amenities'];
@endphp

<x-layouts.public title="Find my best match" full>
    {{-- Header --}}
    <section class="bg-indigo-700" style="background:linear-gradient(135deg,#4f46e5,#3730a3)">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:py-12">
            <h1 class="text-3xl font-semibold text-white sm:text-4xl" style="color:#fff">Find my best match</h1>
            <p class="mt-3 max-w-2xl text-lg text-white" style="color:#eef2ff">Tell us what you need. We count how many of your needs each venue meets, and the best matches come first.</p>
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
                    <p class="mt-1 text-xs text-gray-500">A venue meets this need when it has at least 3 out of 4 of the amenities you pick.</p>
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
                    <p class="mt-1 text-xs text-gray-500">Pick the barangays. We show how long your guests need to reach each venue. Times are estimates.</p>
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
                        <p class="mt-1 text-sm text-gray-500">You do not need to fill them all. Only the boxes you fill are checked.</p>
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
                            @php($tone = $tones[$result['label']] ?? $plain)
                            <li class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium text-gray-500">#{{ $rank + 1 }} &middot; {{ $venue->barangay->name }}</p>
                                        <a href="{{ route('venues.show', $venue) }}" class="text-lg font-semibold leading-snug hover:text-indigo-700">{{ $venue->name }}</a>
                                        <p class="mt-1 text-sm text-gray-500">Up to {{ number_format($venue->capacity) }} guests &middot; from ₱{{ number_format($venue->base_price) }}</p>
                                    </div>
                                    @if ($result['label'])
                                        <span class="shrink-0 rounded-full px-3 py-1 text-sm font-semibold"
                                              style="background:{{ $tone['soft'] }};color:{{ $tone['text'] }}">{{ $result['label'] }}</span>
                                    @endif
                                </div>

                                @if ($result['asked'] > 0)
                                    {{-- One block per need: coloured when the need is met. --}}
                                    <div class="mt-4 flex items-center gap-3">
                                        <div class="flex flex-1 gap-1" role="img" aria-label="Meets {{ $result['met'] }} of {{ $result['asked'] }} needs">
                                            @foreach ($result['checks'] as $check)
                                                <div style="height:12px;flex:1;border-radius:9999px;background:{{ $check['met'] ? $tone['solid'] : '#e5e7eb' }}"></div>
                                            @endforeach
                                        </div>
                                        <p class="shrink-0 text-sm font-medium text-gray-700">Meets {{ $result['met'] }} of {{ $result['asked'] }} {{ Str::plural('need', $result['asked']) }}</p>
                                    </div>

                                    <ul class="mt-3 space-y-1 text-sm text-gray-700">
                                        @foreach ($result['checks'] as $key => $check)
                                            <li class="flex gap-2">
                                                <span class="w-4 shrink-0 font-bold" style="color:{{ $check['met'] ? '#059669' : '#dc2626' }}" aria-label="{{ $check['met'] ? 'Met' : 'Not met' }}">{{ $check['met'] ? '✓' : '✗' }}</span>
                                                <span><span class="font-medium">{{ $needNames[$key] }}:</span> {{ $check['text'] }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif

                                @if ($result['minutes'])
                                    {{-- Group travel time analysis --}}
                                    <div class="mt-3 rounded-lg bg-indigo-50 p-3 text-sm text-indigo-900">
                                        <p><span class="font-semibold">Average arrival: about {{ $result['minutes']['average'] }} min</span>
                                            <span class="text-indigo-700">(longest trip {{ $result['minutes']['longest'] }} min)</span></p>
                                        <p class="mt-1 text-xs text-indigo-700">
                                            @foreach ($result['minutes']['each'] as $trip)
                                                {{ $trip['name'] }} {{ $trip['minutes'] }} min @unless ($loop->last) &middot; @endunless
                                            @endforeach
                                        </p>
                                    </div>
                                @endif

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
                        How the ranking works: we count the needs each venue meets. Budget: the price is within your budget. Capacity: the venue holds all your guests. Amenities: the venue has at least 3 out of 4 of the amenities you picked. Venues that meet more needs come first. A venue that cannot hold your guests goes last. Travel time is not a need. It is shown for every venue and only breaks ties, shorter trips first. Travel times are estimated from the distance between barangays at an average of 30 km/h, unless a time is saved for that venue.
                    </p>
                @endif
            </section>
        </div>
    </div>
</x-layouts.public>