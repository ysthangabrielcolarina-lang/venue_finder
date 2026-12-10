<x-layouts.public title="Reserve a venue">
    <a href="{{ route('venues.show', $venue) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">&larr; Back to {{ $venue->name }}</a>

    <div class="mt-4 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        {{-- Header band with the venue summary --}}
        <div class="bg-gradient-to-br from-indigo-600 to-indigo-800 px-6 py-6 text-white">
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-100">Reservation request</p>
            <h1 class="mt-1 text-2xl font-semibold">Reserve {{ $venue->name }}</h1>
            <p class="mt-1 text-sm text-indigo-100">{{ $venue->barangay->name ?? 'Calauan' }}</p>
        </div>

        <div class="p-6">
        <dl class="mb-6 grid grid-cols-1 gap-3 text-sm sm:grid-cols-3">
            <div class="rounded-xl bg-gray-50 p-4"><dt class="text-gray-500">Capacity</dt><dd class="mt-1 text-lg font-semibold">{{ $venue->capacity }} guests</dd></div>
            <div class="rounded-xl bg-gray-50 p-4"><dt class="text-gray-500">Base price</dt><dd class="mt-1 text-lg font-semibold">₱{{ number_format($venue->base_price, 2) }}</dd></div>
            <div class="rounded-xl bg-gray-50 p-4"><dt class="text-gray-500">Down payment</dt><dd class="mt-1 text-lg font-semibold">₱{{ number_format($venue->down_payment, 2) }}</dd></div>
        </dl>

        {{--
            JavaScript (Alpine.js, already loaded in resources/js/app.js).
            When both dates are chosen, the browser asks the JSON API
            (/api/venues/{venue}/availability) and shows the answer at once,
            without reloading the page. The server still checks the dates again
            when the form is sent, and the database trigger is the final guard,
            so this is only a convenience for the customer.
        --}}
        <form method="POST" action="{{ route('reservations.store', $venue) }}" enctype="multipart/form-data" class="space-y-4"
              data-availability-form
              x-data="{
                  url: @js(route('api.venues.availability', $venue)),
                  start: @js(old('start_date', '')),
                  end: @js(old('end_date', '')),
                  status: 'idle',
                  message: '',
                  latest: 0,
                  async check() {
                      if (! this.start || ! this.end) { this.status = 'idle'; this.message = ''; return; }
                      const mine = ++this.latest;
                      this.status = 'checking';
                      this.message = 'Checking the dates...';
                      try {
                          const response = await fetch(this.url + '?start_date=' + this.start + '&end_date=' + this.end, {
                              headers: { 'Accept': 'application/json' },
                          });
                          const data = await response.json();
                          if (mine !== this.latest) { return; }
                          if (response.status === 422) {
                              this.status = 'invalid';
                              this.message = Object.values(data.errors)[0][0];
                          } else if (data.available) {
                              this.status = 'free';
                              this.message = 'These dates are free.';
                          } else {
                              this.status = 'taken';
                              this.message = 'Sorry, these dates are already taken. Please choose other dates.';
                          }
                      } catch (error) {
                          if (mine !== this.latest) { return; }
                          this.status = 'idle';
                          this.message = '';
                      }
                  },
              }"
              x-init="check()">
            @csrf

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="start_date" class="block text-sm font-medium">Start date</label>
                    <input id="start_date" name="start_date" type="date" value="{{ old('start_date') }}" x-model="start" x-on:change="check()" class="mt-1 w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    @error('start_date')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="end_date" class="block text-sm font-medium">End date</label>
                    <input id="end_date" name="end_date" type="date" value="{{ old('end_date') }}" x-model="end" x-on:change="check()" class="mt-1 w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    @error('end_date')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <p x-show="message" role="status" aria-live="polite" class="text-sm rounded px-3 py-2"
               x-bind:class="{
                   'bg-green-50 text-green-700': status === 'free',
                   'bg-red-50 text-red-700': status === 'taken' || status === 'invalid',
                   'bg-gray-50 text-gray-600': status === 'checking',
               }" x-text="message"></p>

            <div>
                <label for="guest_count" class="block text-sm font-medium">Number of guests</label>
                <input id="guest_count" name="guest_count" type="number" min="1" value="{{ old('guest_count') }}" class="mt-1 w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                @error('guest_count')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            @if ($venue->down_payment > 0)
                <div class="rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-900">
                    <p class="font-medium">Pay the down payment by GCash</p>
                    <p>Send ₱{{ number_format($venue->down_payment, 2) }} to
                        <strong>{{ $venue->gcash_number ?: 'the owner (ask for the number)' }}</strong>,
                        then upload your receipt below. The owner checks it by hand.</p>
                </div>
            @endif

            <div>
                <label for="receipt" class="block text-sm font-medium">
                    Payment receipt {{ $venue->down_payment > 0 ? '' : '(optional)' }}
                </label>
                <input id="receipt" name="receipt" type="file" accept="image/*" class="mt-1 block w-full text-sm">
                @error('receipt')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center gap-3 border-t border-gray-100 pt-5">
                <button x-bind:disabled="status === 'taken'" class="inline-flex h-10 items-center rounded-lg bg-indigo-600 px-5 text-sm font-medium text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">Send request</button>
                <a href="{{ route('venues.show', $venue) }}" class="px-3 py-2 text-sm text-gray-600 hover:underline">Cancel</a>
            </div>
        </form>
        </div>
    </div>
</x-layouts.public>