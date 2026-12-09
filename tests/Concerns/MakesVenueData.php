<?php

namespace Tests\Concerns;

use App\Models\Barangay;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Support\Str;

/**
 * Small helpers that build the data the tests need.
 * Using them keeps each test short and easy to read.
 */
trait MakesVenueData
{
    protected function customer(): User
    {
        return User::factory()->create(['role' => 'customer']);
    }

    protected function owner(): User
    {
        return User::factory()->create(['role' => 'owner']);
    }

    protected function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    /** A venue. When $owner is given, the venue is linked to that owner (it can be reserved). */
    protected function venue(?User $owner = null, array $attributes = []): Venue
    {
        $barangay = Barangay::forceCreate([
            'name' => 'Barangay '.Str::random(8),
            'latitude' => 14.147000,
            'longitude' => 121.315000,
        ]);

        $venue = Venue::forceCreate(array_merge([
            'barangay_id' => $barangay->id,
            'name' => 'Test Venue',
            'address' => '123 Sample Street',
            'capacity' => 100,
            'base_price' => 10000,
            'down_payment' => 0,
        ], $attributes));

        if ($owner) {
            $venue->owners()->attach($owner->id);
        }

        return $venue;
    }

    /** A reservation saved straight into the database (the controller is not used). */
    protected function reservation(Venue $venue, User $customer, array $attributes = []): Reservation
    {
        return Reservation::forceCreate(array_merge([
            'venue_id' => $venue->id,
            'user_id' => $customer->id,
            'start_date' => now()->addDays(10)->toDateString(),
            'end_date' => now()->addDays(12)->toDateString(),
            'guest_count' => 50,
            'status' => 'pending',
            'expires_at' => now()->addDay(),
        ], $attributes));
    }

    /** A date a number of days from today, written as 2026-12-31. */
    protected function day(int $daysFromNow): string
    {
        return now()->addDays($daysFromNow)->toDateString();
    }
}