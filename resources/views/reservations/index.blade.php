@php
    $tabs = [
        '' => 'All',
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
        'expired' => 'Expired',
    ];
    $allCount = $counts->sum();

    // A plain sentence that explains each status. Customers and owners read different wording.
    $note = function ($reservation) use ($showCustomer) {
        return match ($reservation->status) {
            'pending' => $reservation->expires_at
                ? ($showCustomer
                    ? 'Needs an answer before '.$reservation->expires_at->format('M j, g:i A').'.'
                    : 'Dates held until '.$reservation->expires_at->format('M j, g:i A').'. Waiting for the owner.')
                : 'Waiting for the owner.',
            'confirmed' => $showCustomer ? 'Confirmed. These dates are booked.' : 'The owner confirmed this reservation. Your dates are secured.',
            'rejected' => $showCustomer ? 'This request was rejected.' : 'The owner declined this request. You can pick other dates.',
            'cancelled' => 'This reservation was cancelled.',
            'expired' => 'The 24-hour hold ended before the owner answered.',
            default => '',
        };
    };
@endphp

<x-layouts.public title="Reservations">
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-semibold tracking-tight text-gray-900">{{ $title }}</h1>
                <p class="mt-1 text-sm text-gray-500">
                    @if ($showCustomer)
                        Answer pending requests and see every booking for your venues.
                    @else
                        Track the status of every request you sent.
                    @endif
                </p>
            </div>

            @unless ($showCustomer)
                <a href="{{ route('venues.index') }}"
                   class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                    Find a venue
                </a>
            @endunless
        </div>

        {{-- Status summary cards --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-sm text-gray-500">All requests</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900">{{ number_format($allCount) }}</p>
            </div>
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4">
                <p class="text-sm text-amber-800">Pending</p>
                <p class="mt-1 text-2xl font-semibold text-amber-900">{{ number_format($counts['pending'] ?? 0) }}</p>
            </div>
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
                <p class="text-sm text-emerald-800">Confirmed</p>
                <p class="mt-1 text-2xl font-semibold text-emerald-900">{{ number_format($counts['confirmed'] ?? 0) }}</p>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-sm text-gray-500">Closed</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900">
                    {{ number_format(($counts['rejected'] ?? 0) + ($counts['cancelled'] ?? 0) + ($counts['expired'] ?? 0)) }}
                </p>
            </div>
        </div>

        {{-- Filter tabs --}}
        <nav class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1" aria-label="Filter by status">
            @foreach ($tabs as $key => $label)
                @php
                    $count = $key === '' ? $allCount : ($counts[$key] ?? 0);
                    $active = $status === $key;
                @endphp
                <a href="{{ $key === '' ? route('reservations.index') : route('reservations.index', ['status' => $key]) }}"
                   class="inline-flex shrink-0 items-center gap-2 rounded-full border px-4 py-1.5 text-sm font-medium transition
                          {{ $active ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50' }}">
                    {{ $label }}
                    <span class="rounded-full px-2 text-xs {{ $active ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600' }}">{{ $count }}</span>
                </a>
            @endforeach
        </nav>

        @if ($reservations->isEmpty())
            {{-- Empty state --}}
            <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-indigo-50 text-indigo-600">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="2" />
                        <path d="M3 10h18M8 3v4M16 3v4" />
                    </svg>
                </span>
                @if ($status !== '')
                    <p class="mt-4 font-medium text-gray-900">No {{ $status }} reservations</p>
                    <a href="{{ route('reservations.index') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-700">Show all reservations</a>
                @else
                    <p class="mt-4 font-medium text-gray-900">No reservations yet</p>
                    <p class="mx-auto mt-1 max-w-sm text-sm text-gray-500">
                        @if ($showCustomer)
                            Requests from customers will show up here.
                        @else
                            Pick a venue and send your first request. It only takes a minute.
                        @endif
                    </p>
                    @unless ($showCustomer)
                        <a href="{{ route('venues.index') }}"
                           class="mt-5 inline-flex rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700">
                            Browse venues
                        </a>
                    @endunless
                @endif
            </div>
        @else
            {{-- Phones and small screens: cards --}}
            <ul class="space-y-3 md:hidden">
                @foreach ($reservations as $reservation)
                    <li>
                        <a href="{{ route('reservations.show', $reservation) }}"
                           class="block rounded-2xl border border-gray-200 bg-white p-4 shadow-sm transition hover:shadow-md">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-gray-900">{{ $reservation->venue->name }}</p>
                                    @if ($showCustomer)
                                        <p class="truncate text-sm text-gray-500">{{ $reservation->user->name }}</p>
                                    @endif
                                </div>
                                @include('reservations._status', ['status' => $reservation->status])
                            </div>

                            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                                <div>
                                    <dt class="text-gray-500">Date</dt>
                                    <dd class="font-medium text-gray-900">
                                        {{ $reservation->start_date->format('M j, Y') }}
                                        @unless ($reservation->start_date->equalTo($reservation->end_date))
                                            <span class="text-gray-400">to</span> {{ $reservation->end_date->format('M j, Y') }}
                                        @endunless
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-gray-500">Guests</dt>
                                    <dd class="font-medium text-gray-900">{{ number_format($reservation->guest_count) }}</dd>
                                </div>
                            </dl>

                            <p class="mt-3 rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-600">{{ $note($reservation) }}</p>
                        </a>
                    </li>
                @endforeach
            </ul>

            {{-- Tablets and computers: table --}}
            <div class="hidden overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm md:block">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-5 py-3">Venue</th>
                            @if ($showCustomer)
                                <th class="px-5 py-3">Customer</th>
                            @endif
                            <th class="px-5 py-3">Dates</th>
                            <th class="px-5 py-3">Guests</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3"><span class="sr-only">Open</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($reservations as $reservation)
                            @php
                                $days = (int) $reservation->start_date->diffInDays($reservation->end_date) + 1;
                            @endphp
                            <tr class="transition hover:bg-gray-50">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 font-semibold text-indigo-600">
                                            {{ strtoupper(substr($reservation->venue->name, 0, 1)) }}
                                        </span>
                                        <div>
                                            <a href="{{ route('reservations.show', $reservation) }}" class="font-medium text-gray-900 hover:text-indigo-700">
                                                {{ $reservation->venue->name }}
                                            </a>
                                            <p class="text-xs text-gray-500">Requested {{ $reservation->created_at->format('M j, Y') }}</p>
                                        </div>
                                    </div>
                                </td>

                                @if ($showCustomer)
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-2">
                                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-600">
                                                {{ strtoupper(substr($reservation->user->name, 0, 1)) }}
                                            </span>
                                            <span class="text-gray-700">{{ $reservation->user->name }}</span>
                                        </div>
                                    </td>
                                @endif

                                <td class="px-5 py-4">
                                    <p class="font-medium text-gray-900">
                                        {{ $reservation->start_date->format('M j, Y') }}
                                        @unless ($reservation->start_date->equalTo($reservation->end_date))
                                            <span class="font-normal text-gray-400">to</span> {{ $reservation->end_date->format('M j, Y') }}
                                        @endunless
                                    </p>
                                    <p class="text-xs text-gray-500">{{ $days }} {{ \Illuminate\Support\Str::plural('day', $days) }}</p>
                                </td>

                                <td class="px-5 py-4 text-gray-700">{{ number_format($reservation->guest_count) }}</td>

                                <td class="px-5 py-4">
                                    @include('reservations._status', ['status' => $reservation->status])
                                    <p class="mt-1 max-w-[16rem] text-xs text-gray-500">{{ $note($reservation) }}</p>
                                </td>

                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('reservations.show', $reservation) }}"
                                       class="text-sm font-medium text-indigo-600 hover:text-indigo-700">
                                        View &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>{{ $reservations->links() }}</div>
        @endif
    </div>
</x-layouts.public>