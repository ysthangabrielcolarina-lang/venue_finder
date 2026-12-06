<x-layouts.public title="Reservations">
    <div class="space-y-6">

        {{-- Status message (remove this block if your layout already shows it) --}}
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-semibold tracking-tight text-gray-900">{{ $title }}</h1>
                <p class="mt-1 text-sm text-gray-500">
                    {{ number_format($reservations->total()) }}
                    {{ \Illuminate\Support\Str::plural('request', $reservations->total()) }} in total
                </p>
            </div>

            @if ($showCustomer)
                <a href="{{ route('dashboard') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">&larr; Back to dashboard</a>
            @else
                <a href="{{ route('venues.index') }}"
                   class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                    Find a venue
                </a>
            @endif
        </div>

        @if ($reservations->isEmpty())
            {{-- Empty state --}}
            <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-indigo-50 text-indigo-600">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="2" />
                        <path d="M3 10h18M8 3v4M16 3v4" />
                    </svg>
                </span>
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
                                        <a href="{{ route('reservations.show', $reservation) }}" class="font-medium text-gray-900 hover:text-indigo-700">
                                            {{ $reservation->venue->name }}
                                        </a>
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

                                <td class="px-5 py-4">@include('reservations._status', ['status' => $reservation->status])</td>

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