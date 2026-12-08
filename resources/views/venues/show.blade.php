{{-- resources/views/venues/show.blade.php --}}
@php
    $user = auth()->user();
    $role = $user?->role;
    $acceptsRequests = $venue->owners_count > 0;

    $ctaHref = null;
    $ctaLabel = null;
    $ctaNote = null;

    if (! $acceptsRequests) {
        $ctaNote = 'This venue is not taking reservations yet.';
    } elseif (! $user) {
        $ctaHref = route('login');
        $ctaLabel = 'Log in to reserve';
    } elseif ($role === 'customer') {
        $ctaHref = route('reservations.create', $venue);
        $ctaLabel = 'Reserve this venue';
    } else {
        $ctaNote = 'Only customer accounts can send reservation requests.';
    }

    $hasDownPayment = $venue->down_payment > 0;
@endphp

<x-layouts.public :title="$venue->name">
    <div>

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-sm text-gray-500" aria-label="Breadcrumb">
            <a href="{{ route('venues.index') }}" class="transition hover:text-indigo-700">All venues</a>
            <span aria-hidden="true">/</span>
            <span>{{ $venue->barangay->name }}</span>
            <span aria-hidden="true">/</span>
            <span class="truncate text-gray-900">{{ $venue->name }}</span>
        </nav>

        <div class="mt-6 grid gap-8 lg:grid-cols-3">

            {{-- Left column --}}
            <div class="space-y-8 lg:col-span-2">

                {{-- Image area --}}
                <div class="relative flex aspect-[16/7] items-center justify-center overflow-hidden rounded-2xl bg-indigo-50 ring-1 ring-indigo-100">
                    <span class="select-none text-7xl font-semibold text-indigo-300">{{ strtoupper(substr($venue->name, 0, 1)) }}</span>
                    <span class="absolute left-4 top-4 rounded-full bg-white/90 px-3 py-1 text-xs font-medium text-gray-700 shadow-sm">
                        {{ $venue->barangay->name }}
                    </span>
                </div>

                {{-- Title --}}
                <div>
                    <h1 class="text-3xl font-semibold tracking-tight text-gray-900">{{ $venue->name }}</h1>
                    <p class="mt-2 flex items-start gap-2 text-gray-600">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11z" />
                            <circle cx="12" cy="10" r="2.5" />
                        </svg>
                        <span>{{ $venue->address }}, {{ $venue->barangay->name }}, Calauan</span>
                    </p>
                </div>

                {{-- Key facts --}}
                <dl class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center gap-2 text-sm text-gray-500">
                            <svg class="h-5 w-5 text-indigo-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="9" cy="8" r="3" />
                                <path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6" />
                                <path d="M17 11a3 3 0 100-6M21 20c0-2.5-1.6-4.6-4-5.4" />
                            </svg>
                            <dt>Capacity</dt>
                        </div>
                        <dd class="mt-2 text-xl font-semibold text-gray-900">{{ number_format($venue->capacity) }} guests</dd>
                    </div>

                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center gap-2 text-sm text-gray-500">
                            <span class="flex h-5 w-5 items-center justify-center text-base font-semibold text-indigo-500" aria-hidden="true">₱</span>
                            <dt>Base price</dt>
                        </div>
                        <dd class="mt-2 text-xl font-semibold text-gray-900">₱{{ number_format($venue->base_price) }}</dd>
                    </div>

                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center gap-2 text-sm text-gray-500">
                            <svg class="h-5 w-5 text-indigo-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="16" rx="2" />
                                <path d="M3 10h18M8 3v4M16 3v4" />
                            </svg>
                            <dt>Down payment</dt>
                        </div>
                        <dd class="mt-2 text-xl font-semibold text-gray-900">
                            {{ $hasDownPayment ? '₱'.number_format($venue->down_payment) : 'None' }}
                        </dd>
                    </div>
                </dl>

                {{-- Amenities --}}
                <section>
                    <h2 class="text-lg font-semibold text-gray-900">Amenities</h2>

                    @if ($venue->amenities->isNotEmpty())
                        <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                            @foreach ($venue->amenities as $amenity)
                                <li class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm text-gray-700">
                                    <svg class="h-5 w-5 shrink-0 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 13l4 4L19 7" />
                                    </svg>
                                    {{ $amenity->name }}
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-3 text-sm text-gray-500">No amenities have been listed for this venue yet.</p>
                    @endif
                </section>

                {{-- How reserving works --}}
                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-900">How reserving works</h2>
                    <ol class="mt-5 grid gap-5 sm:grid-cols-3">
                        <li class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white shadow-sm ring-4 ring-indigo-100">1</span>
                            <div>
                                <p class="text-sm font-medium text-gray-900">Send a request</p>
                                <p class="mt-1 text-sm text-gray-500">Choose your dates and number of guests.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white shadow-sm ring-4 ring-indigo-100">2</span>
                            <div>
                                <p class="text-sm font-medium text-gray-900">Your dates are held</p>
                                <p class="mt-1 text-sm text-gray-500">The hold lasts 24 hours while the owner reviews.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white shadow-sm ring-4 ring-indigo-100">3</span>
                            <div>
                                <p class="text-sm font-medium text-gray-900">Owner decides</p>
                                <p class="mt-1 text-sm text-gray-500">The owner confirms or declines your request.</p>
                            </div>
                        </li>
                    </ol>
                </section>
            </div>

            {{-- Right column: booking card --}}
            <aside class="lg:col-span-1">
                <div class="space-y-4 lg:sticky lg:top-24">
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-md">
                        <p class="text-sm text-gray-500">From</p>
                        <p class="mt-1 text-3xl font-semibold tracking-tight text-gray-900">₱{{ number_format($venue->base_price) }}</p>
                        <p class="mt-2 text-sm text-gray-600">
                            @if ($hasDownPayment)
                                ₱{{ number_format($venue->down_payment) }} down payment to hold your dates.
                            @else
                                No down payment is required.
                            @endif
                        </p>

                        <dl class="mt-5 space-y-3 border-t border-gray-100 pt-5 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Capacity</dt>
                                <dd class="font-medium text-gray-900">{{ number_format($venue->capacity) }} guests</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Barangay</dt>
                                <dd class="font-medium text-gray-900">{{ $venue->barangay->name }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Reply time</dt>
                                <dd class="font-medium text-gray-900">Within 24 hours</dd>
                            </div>
                        </dl>

                        <div class="mt-6">
                            @if ($ctaHref)
                                <a href="{{ $ctaHref }}"
                                   class="flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    {{ $ctaLabel }}
                                </a>

                                @guest
                                    <p class="mt-3 text-center text-sm text-gray-500">
                                        New here?
                                        <a href="{{ route('register') }}" class="font-medium text-indigo-600 hover:text-indigo-700">Create an account</a>
                                    </p>
                                @endguest

                                <p class="mt-3 text-center text-xs text-gray-400">You will not be charged yet. The owner reviews your request first.</p>
                            @else
                                <p class="rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-600">{{ $ctaNote }}</p>
                            @endif
                        </div>
                    </div>

                    {{-- Manage venue (only shows for people who are allowed) --}}
                    @canany(['update', 'delete'], $venue)
                        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                            <h2 class="text-sm font-semibold text-gray-900">Manage this venue</h2>
                            <div class="mt-4 flex flex-wrap gap-3">
                                @can('update', $venue)
                                    <a href="{{ route('venues.edit', $venue) }}"
                                       class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                                        Edit venue
                                    </a>
                                @endcan

                                @can('delete', $venue)
                                    <form method="POST" action="{{ route('venues.destroy', $venue) }}"
                                          onsubmit="return confirm('Delete this venue? This cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-medium text-red-600 transition hover:bg-red-50">
                                            Delete
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                    @endcanany
                </div>
            </aside>
        </div>
    </div>

</x-layouts.public>