{{-- resources/views/dashboard.blade.php --}}
@php
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $firstName = \Illuminate\Support\Str::of($user->name)->before(' ');
@endphp

<x-app-layout>
    <div class="mx-auto max-w-6xl space-y-8 px-4 py-8">

        {{-- Welcome banner --}}
        <section class="relative overflow-hidden rounded-2xl bg-indigo-600 bg-gradient-to-br from-indigo-600 to-indigo-800 p-6 text-white shadow-lg sm:p-8">
            <div class="absolute -right-10 -top-10 h-48 w-48 rounded-full bg-white/10" aria-hidden="true"></div>
            <div class="absolute -bottom-16 right-24 h-40 w-40 rounded-full bg-white/5" aria-hidden="true"></div>

            <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <span class="inline-flex items-center rounded-full bg-white px-3 py-1 text-xs font-semibold tracking-wide text-indigo-700">
                        {{ $user->roleLabel() }}
                    </span>
                    <h1 class="mt-3 text-2xl font-bold tracking-tight text-white sm:text-3xl">{{ $greeting }}, {{ $firstName }}</h1>
                    <p class="mt-2 text-base text-indigo-50">
                        @if ($user->isCustomer())
                            Find a venue in Calauan and keep track of your requests here.
                        @elseif ($user->isOwner())
                            Manage your venues and answer reservation requests.
                        @else
                            An overview of venues, reservations and users.
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    @if ($user->isCustomer())
                        <a href="{{ route('venues.index') }}"
                           class="rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50">
                            Browse venues
                        </a>
                        <a href="{{ route('reservations.index') }}"
                           class="rounded-xl border-2 border-white px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-indigo-700">
                            My reservations
                        </a>
                    @elseif ($user->isOwner())
                        <a href="{{ route('venues.create') }}"
                           class="rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50">
                            Add a venue
                        </a>
                        <a href="{{ route('reservations.index') }}"
                           class="rounded-xl border-2 border-white px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-indigo-700">
                            View requests
                        </a>
                    @else
                        <a href="{{ route('venues.index') }}"
                           class="rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50">
                            All venues
                        </a>
                        <a href="{{ route('reservations.index') }}"
                           class="rounded-xl border-2 border-white px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-indigo-700">
                            All reservations
                        </a>
                    @endif
                </div>
            </div>
        </section>

        {{-- Stat cards --}}
        @php
            $cards = [];

            if ($user->isCustomer()) {
                // Customers see their reservation details and status in the My reservations section.
                $cards = [];
            } elseif ($user->isOwner()) {
                $cards = [
                    ['label' => 'My venues', 'value' => $stats['venues'], 'href' => null, 'tone' => 'indigo', 'hint' => 'Listed under your account'],
                    ['label' => 'Requests to review', 'value' => $stats['pending'], 'href' => route('reservations.index', ['status' => 'pending']), 'tone' => 'amber', 'hint' => $stats['pending'] > 0 ? 'Needs your answer' : 'You are all caught up'],
                    ['label' => 'Confirmed bookings', 'value' => $stats['confirmed'], 'href' => route('reservations.index', ['status' => 'confirmed']), 'tone' => 'emerald', 'hint' => 'Dates already booked'],
                ];
            } elseif ($user->isAdmin()) {
                $cards = [
                    ['label' => 'Venues', 'value' => $stats['venues'], 'href' => route('venues.index'), 'tone' => 'indigo', 'hint' => 'Listed in Calauan'],
                    ['label' => 'Pending reservations', 'value' => $stats['pending'], 'href' => route('reservations.index', ['status' => 'pending']), 'tone' => 'amber', 'hint' => $stats['pending'] > 0 ? 'Waiting for owners' : 'Nothing waiting'],
                    ['label' => 'Users', 'value' => $stats['users'], 'href' => null, 'tone' => 'emerald', 'hint' => 'Registered accounts'],
                ];
            }

            $tones = [
                'indigo' => 'bg-indigo-50 text-indigo-600',
                'amber' => 'bg-amber-50 text-amber-600',
                'emerald' => 'bg-emerald-50 text-emerald-600',
            ];
        @endphp

        @if (count($cards))
        <section class="grid gap-4 sm:grid-cols-3">
            @foreach ($cards as $card)
                @php
                    $needsAttention = $card['tone'] === 'amber' && $card['value'] > 0 && ! $user->isCustomer();
                    $tag = $card['href'] ? 'a' : 'div';
                @endphp
                <{{ $tag }} @if ($card['href']) href="{{ $card['href'] }}" @endif
                    class="group rounded-2xl border bg-white p-5 shadow-sm transition
                           {{ $needsAttention ? 'border-amber-300 ring-1 ring-amber-200' : 'border-gray-200' }}
                           {{ $card['href'] ? 'hover:-translate-y-0.5 hover:shadow-md' : '' }}">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-gray-500">{{ $card['label'] }}</p>
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $tones[$card['tone']] }}">
                            @if ($card['tone'] === 'amber')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg>
                            @elseif ($card['tone'] === 'emerald')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M8 12.5l3 3 5-6" /></svg>
                            @else
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V8l8-4 8 4v12" /><path d="M9 20v-6h6v6" /></svg>
                            @endif
                        </span>
                    </div>
                    <p class="mt-3 text-4xl font-semibold tracking-tight text-gray-900">{{ number_format($card['value']) }}</p>
                    <p class="mt-1 flex items-center justify-between text-sm text-gray-500">
                        <span>{{ $card['hint'] }}</span>
                        @if ($card['href'])
                            <span class="text-indigo-600 transition group-hover:translate-x-0.5" aria-hidden="true">&rarr;</span>
                        @endif
                    </p>
                </{{ $tag }}>
            @endforeach
        </section>
        @endif

        {{-- Customer: how reserving works --}}
        @if ($user->isCustomer())
            <section class="grid gap-6 lg:grid-cols-3">
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm lg:col-span-2">
                    <h2 class="text-lg font-semibold text-gray-900">How reserving works</h2>
                    <ol class="mt-5 grid gap-5 sm:grid-cols-3">
                        <li class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white shadow-sm ring-4 ring-indigo-100">1</span>
                            <div>
                                <p class="text-sm font-medium text-gray-900">Pick a venue</p>
                                <p class="mt-1 text-sm text-gray-500">Search by barangay, capacity and price.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white shadow-sm ring-4 ring-indigo-100">2</span>
                            <div>
                                <p class="text-sm font-medium text-gray-900">Send a request</p>
                                <p class="mt-1 text-sm text-gray-500">Your dates are held for 24 hours.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white shadow-sm ring-4 ring-indigo-100">3</span>
                            <div>
                                <p class="text-sm font-medium text-gray-900">Wait for the owner</p>
                                <p class="mt-1 text-sm text-gray-500">The owner confirms or declines it.</p>
                            </div>
                        </li>
                    </ol>
                </div>

                <a href="{{ route('reservations.index') }}"
                   class="group flex flex-col justify-between rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">My reservations</h2>
                        <p class="mt-2 text-sm text-gray-500">See the status and details of every request you sent.</p>
                    </div>
                    <span class="mt-4 text-sm font-medium text-indigo-600">Open my reservations &rarr;</span>
                </a>
            </section>
        @endif

        {{-- Owner: my venues --}}
        @if ($user->isOwner())
            <section>
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900">My venues</h2>
                    <a href="{{ route('venues.create') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">+ Add a venue</a>
                </div>

                @forelse ($myVenues as $venue)
                    @if ($loop->first)
                        <ul class="mt-4 divide-y divide-gray-100 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                    @endif
                            <li class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-center gap-4">
                                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-lg font-semibold text-indigo-600">
                                        {{ strtoupper(substr($venue->name, 0, 1)) }}
                                    </span>
                                    <div>
                                        <p class="font-medium text-gray-900">{{ $venue->name }}</p>
                                        <p class="text-sm text-gray-500">{{ $venue->barangay->name }}, Calauan</p>
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <x-btn :href="route('venues.show', $venue)" variant="secondary">View</x-btn>
                                    <x-btn :href="route('venues.edit', $venue)">Edit</x-btn>
                                </div>
                            </li>
                    @if ($loop->last)
                        </ul>
                    @endif
                @empty
                    <div class="mt-4 rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center">
                        <p class="font-medium text-gray-900">You have no venues yet</p>
                        <p class="mt-1 text-sm text-gray-500">Add your first venue so customers can find and reserve it.</p>
                        <a href="{{ route('venues.create') }}"
                           class="mt-4 inline-flex rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700">
                            Add a venue
                        </a>
                    </div>
                @endforelse
            </section>
        @endif

        {{-- Admin: quick links --}}
        @if ($user->isAdmin())
            <section class="grid gap-4 sm:grid-cols-2">
                <a href="{{ route('venues.index') }}" class="group rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <p class="font-semibold text-gray-900">Review venues</p>
                    <p class="mt-1 text-sm text-gray-500">Open the list of every venue in the system.</p>
                    <span class="mt-3 inline-block text-sm font-medium text-indigo-600">Open &rarr;</span>
                </a>
                <a href="{{ route('reservations.index') }}" class="group rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <p class="font-semibold text-gray-900">Review reservations</p>
                    <p class="mt-1 text-sm text-gray-500">See every request, from every customer.</p>
                    <span class="mt-3 inline-block text-sm font-medium text-indigo-600">Open &rarr;</span>
                </a>
            </section>
        @endif
    </div>
</x-app-layout>