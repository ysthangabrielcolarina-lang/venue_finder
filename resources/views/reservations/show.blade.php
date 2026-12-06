@php
    $days = (int) $reservation->start_date->diffInDays($reservation->end_date) + 1;
    $isPending = $reservation->status === 'pending';
@endphp

<x-layouts.public title="Reservation">
    <div class="space-y-6">

        {{-- Back link --}}
        <a href="{{ route('reservations.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-indigo-600 hover:text-indigo-700">
            &larr; All reservations
        </a>

        {{-- Error message (for example when a request can no longer be confirmed) --}}
        @error('status')
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
        @enderror

        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-2xl font-semibold text-indigo-600">
                    {{ strtoupper(substr($reservation->venue->name, 0, 1)) }}
                </span>
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight text-gray-900 sm:text-3xl">{{ $reservation->venue->name }}</h1>
                    <p class="text-sm text-gray-500">{{ $reservation->venue->barangay->name }}, Calauan</p>
                </div>
            </div>
            <div>@include('reservations._status', ['status' => $reservation->status])</div>
        </div>

        {{-- Hold notice --}}
        @if ($isPending && $reservation->expires_at)
            <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 7v5l3 2" />
                </svg>
                <p>These dates are held until <strong>{{ $reservation->expires_at->format('M j, Y g:i A') }}</strong> while the owner reviews the request.</p>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-3">

            {{-- Details --}}
            <div class="space-y-6 lg:col-span-2">
                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-900">Reservation details</h2>

                    <dl class="mt-5 grid gap-5 sm:grid-cols-2">
                        <div>
                            <dt class="text-sm text-gray-500">Customer</dt>
                            <dd class="mt-1 flex items-center gap-2 font-medium text-gray-900">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-600">
                                    {{ strtoupper(substr($reservation->user->name, 0, 1)) }}
                                </span>
                                {{ $reservation->user->name }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Guests</dt>
                            <dd class="mt-1 font-medium text-gray-900">{{ number_format($reservation->guest_count) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Start date</dt>
                            <dd class="mt-1 font-medium text-gray-900">{{ $reservation->start_date->format('F j, Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">End date</dt>
                            <dd class="mt-1 font-medium text-gray-900">{{ $reservation->end_date->format('F j, Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Length of stay</dt>
                            <dd class="mt-1 font-medium text-gray-900">{{ $days }} {{ \Illuminate\Support\Str::plural('day', $days) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Down payment</dt>
                            <dd class="mt-1 font-medium text-gray-900">₱{{ number_format($reservation->venue->down_payment, 2) }}</dd>
                        </div>
                    </dl>
                </section>

                {{-- Receipt --}}
                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-900">Payment receipt</h2>

                    @if ($reservation->receipt_path)
                        <p class="mt-2 text-sm text-gray-500">The receipt was uploaded with this request.</p>
                        <a href="{{ route('reservations.receipt', $reservation) }}" target="_blank"
                           class="mt-4 inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                            View payment receipt
                        </a>
                    @else
                        <p class="mt-2 text-sm text-gray-500">No receipt was uploaded.</p>
                    @endif
                </section>
            </div>

            {{-- Actions --}}
            <aside class="lg:col-span-1">
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm lg:sticky lg:top-24">
                    <h2 class="text-lg font-semibold text-gray-900">Actions</h2>

                    <div class="mt-4 flex flex-wrap gap-3">
                        @can('manage', $reservation)
                            @if ($isPending)
                                <form method="POST" action="{{ route('reservations.confirm', $reservation) }}">
                                    @csrf @method('PATCH')
                                    <x-btn variant="success">Confirm</x-btn>
                                </form>
                                <form method="POST" action="{{ route('reservations.reject', $reservation) }}">
                                    @csrf @method('PATCH')
                                    <x-btn variant="danger">Reject</x-btn>
                                </form>
                            @endif
                        @endcan

                        @can('update', $reservation)
                            <x-btn :href="route('reservations.edit', $reservation)">Edit request</x-btn>
                        @endcan

                        @can('cancel', $reservation)
                            <form method="POST" action="{{ route('reservations.cancel', $reservation) }}" onsubmit="return confirm('Cancel this reservation?')">
                                @csrf @method('PATCH')
                                <x-btn variant="secondary">Cancel reservation</x-btn>
                            </form>
                        @endcan

                        @can('delete', $reservation)
                            <form method="POST" action="{{ route('reservations.destroy', $reservation) }}" onsubmit="return confirm('Delete this reservation?')">
                                @csrf @method('DELETE')
                                <x-btn variant="danger">Delete</x-btn>
                            </form>
                        @endcan
                    </div>

                    <p class="mt-5 text-xs text-gray-400">You only see the actions that your account is allowed to use.</p>
                </div>
            </aside>
        </div>
    </div>
</x-layouts.public>