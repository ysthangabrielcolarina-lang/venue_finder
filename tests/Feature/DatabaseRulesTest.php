<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MakesVenueData;
use Tests\TestCase;

/**
 * The rules that live in PostgreSQL itself, the last line of defense.
 * These tests skip the controller on purpose and talk to the database directly.
 */
class DatabaseRulesTest extends TestCase
{
    use MakesVenueData;
    use RefreshDatabase;

    public function test_the_trigger_refuses_overlapping_reservations(): void
    {
        $venue = $this->venue($this->owner());
        $this->reservation($venue, $this->customer(), [
            'status' => 'confirmed',
            'expires_at' => null,
        ]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Venue already booked');

        // Same dates, saved without any Laravel check. The trigger must stop it.
        $this->reservation($venue, $this->customer());
    }

    public function test_the_database_refuses_an_end_date_before_the_start_date(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('chk_reservation_dates');

        $this->reservation($this->venue($this->owner()), $this->customer(), [
            'start_date' => $this->day(12),
            'end_date' => $this->day(10),
        ]);
    }

    public function test_the_database_refuses_an_unknown_reservation_status(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('chk_reservation_status');

        $this->reservation($this->venue($this->owner()), $this->customer(), ['status' => 'maybe']);
    }

    public function test_the_database_refuses_an_unknown_role(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('chk_users_role');

        User::factory()->create(['role' => 'superhero']);
    }

    public function test_the_dates_function_answers_yes_or_no(): void
    {
        $venue = $this->venue($this->owner());
        $this->reservation($venue, $this->customer(), [
            'start_date' => $this->day(10),
            'end_date' => $this->day(12),
            'status' => 'confirmed',
            'expires_at' => null,
        ]);

        $check = fn (int $start, int $end) => (bool) DB::selectOne(
            'select dates_are_taken(?::bigint, ?::date, ?::date) as taken',
            [$venue->id, $this->day($start), $this->day($end)]
        )->taken;

        $this->assertTrue($check(11, 13));   // overlaps
        $this->assertFalse($check(13, 15));  // starts the day after
        $this->assertFalse($check(1, 9));    // ends the day before
    }
}