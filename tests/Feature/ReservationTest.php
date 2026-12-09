<?php

namespace Tests\Feature;

use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesVenueData;
use Tests\TestCase;

/**
 * The reservation flow: sending a request, validation, and double booking.
 */
class ReservationTest extends TestCase
{
    use MakesVenueData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The pages use Vite for CSS. Tests do not need the built files.
        $this->withoutVite();
    }

    private function send($customer, $venue, array $data = [])
    {
        return $this->actingAs($customer)->post(route('reservations.store', $venue), array_merge([
            'start_date' => $this->day(10),
            'end_date' => $this->day(12),
            'guest_count' => 50,
        ], $data));
    }

    public function test_customer_can_reserve_free_dates(): void
    {
        $customer = $this->customer();
        $venue = $this->venue($this->owner());

        $response = $this->send($customer, $venue);

        $reservation = Reservation::firstOrFail();
        $response->assertRedirect(route('reservations.show', $reservation));
        $this->assertSame('pending', $reservation->status);
        $this->assertSame($customer->id, $reservation->user_id);
        $this->assertSame($venue->id, $reservation->venue_id);
    }

    public function test_new_request_holds_the_dates_for_24_hours(): void
    {
        $this->send($this->customer(), $this->venue($this->owner()));

        $hours = now()->diffInHours(Reservation::firstOrFail()->expires_at, false);

        $this->assertGreaterThanOrEqual(23, $hours);
        $this->assertLessThanOrEqual(24, $hours);
    }

    public function test_overlapping_dates_are_refused(): void
    {
        $venue = $this->venue($this->owner());
        $this->reservation($venue, $this->customer(), [
            'start_date' => $this->day(10),
            'end_date' => $this->day(12),
            'status' => 'confirmed',
            'expires_at' => null,
        ]);

        // One day of overlap is enough to be refused.
        $response = $this->send($this->customer(), $venue, [
            'start_date' => $this->day(12),
            'end_date' => $this->day(14),
        ]);

        $response->assertSessionHasErrors('start_date');
        $this->assertSame(1, Reservation::count());
    }

    public function test_a_pending_hold_also_blocks_the_dates(): void
    {
        $venue = $this->venue($this->owner());
        $this->reservation($venue, $this->customer()); // pending, held for 24 hours

        $response = $this->send($this->customer(), $venue);

        $response->assertSessionHasErrors('start_date');
        $this->assertSame(1, Reservation::count());
    }

    public function test_the_day_after_a_booking_is_free(): void
    {
        $venue = $this->venue($this->owner());
        $this->reservation($venue, $this->customer(), [
            'start_date' => $this->day(10),
            'end_date' => $this->day(12),
            'status' => 'confirmed',
            'expires_at' => null,
        ]);

        $this->send($this->customer(), $venue, [
            'start_date' => $this->day(13),
            'end_date' => $this->day(14),
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Reservation::count());
    }

    public function test_an_expired_hold_frees_the_dates(): void
    {
        $venue = $this->venue($this->owner());
        $old = $this->reservation($venue, $this->customer(), ['expires_at' => now()->subHour()]);

        $this->send($this->customer(), $venue)->assertSessionHasNoErrors();

        $this->assertSame('expired', $old->fresh()->status);
        $this->assertSame(2, Reservation::count());
    }

    public function test_more_guests_than_the_capacity_are_refused(): void
    {
        $venue = $this->venue($this->owner(), ['capacity' => 100]);

        $this->send($this->customer(), $venue, ['guest_count' => 101])
            ->assertSessionHasErrors('guest_count');

        $this->assertSame(0, Reservation::count());
    }

    public function test_a_start_date_in_the_past_is_refused(): void
    {
        $venue = $this->venue($this->owner());

        $this->send($this->customer(), $venue, ['start_date' => $this->day(-3), 'end_date' => $this->day(2)])
            ->assertSessionHasErrors('start_date');
    }

    public function test_an_end_date_before_the_start_date_is_refused(): void
    {
        $venue = $this->venue($this->owner());

        $this->send($this->customer(), $venue, ['start_date' => $this->day(10), 'end_date' => $this->day(8)])
            ->assertSessionHasErrors('end_date');
    }

    public function test_a_receipt_is_required_when_the_venue_asks_for_a_down_payment(): void
    {
        $venue = $this->venue($this->owner(), ['down_payment' => 5000]);

        $this->send($this->customer(), $venue)->assertSessionHasErrors('receipt');

        $this->assertSame(0, Reservation::count());
    }

    public function test_a_receipt_must_be_an_image(): void
    {
        Storage::fake();
        $venue = $this->venue($this->owner(), ['down_payment' => 5000]);

        $this->send($this->customer(), $venue, ['receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('receipt');
    }

    public function test_a_valid_receipt_is_saved_on_the_private_disk(): void
    {
        Storage::fake();
        $venue = $this->venue($this->owner(), ['down_payment' => 5000]);

        $this->send($this->customer(), $venue, ['receipt' => UploadedFile::fake()->createWithContent('receipt.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='))])
            ->assertSessionHasNoErrors();

        $reservation = Reservation::firstOrFail();
        $this->assertNotNull($reservation->receipt_path);
        Storage::assertExists($reservation->receipt_path);
    }

    public function test_extra_form_fields_cannot_change_status_or_user(): void
    {
        $customer = $this->customer();
        $stranger = $this->customer();
        $venue = $this->venue($this->owner());

        // A customer tries to sneak in fields that only the system may set.
        $this->send($customer, $venue, [
            'status' => 'confirmed',
            'user_id' => $stranger->id,
            'expires_at' => now()->addYear()->toDateTimeString(),
        ]);

        $reservation = Reservation::firstOrFail();
        $this->assertSame('pending', $reservation->status);
        $this->assertSame($customer->id, $reservation->user_id);
        $this->assertLessThan(2, now()->diffInDays($reservation->expires_at, false));
    }

    public function test_the_owner_can_confirm_a_pending_request(): void
    {
        $owner = $this->owner();
        $reservation = $this->reservation($this->venue($owner), $this->customer());

        $this->actingAs($owner)->patch(route('reservations.confirm', $reservation))
            ->assertSessionHasNoErrors();

        $reservation->refresh();
        $this->assertSame('confirmed', $reservation->status);
        $this->assertNull($reservation->expires_at);
    }

    public function test_the_owner_can_reject_a_pending_request(): void
    {
        $owner = $this->owner();
        $reservation = $this->reservation($this->venue($owner), $this->customer());

        $this->actingAs($owner)->patch(route('reservations.reject', $reservation));

        $this->assertSame('rejected', $reservation->fresh()->status);
    }

    public function test_a_customer_can_cancel_their_own_request(): void
    {
        $customer = $this->customer();
        $reservation = $this->reservation($this->venue($this->owner()), $customer);

        $this->actingAs($customer)->patch(route('reservations.cancel', $reservation));

        $this->assertSame('cancelled', $reservation->fresh()->status);
    }

    public function test_a_customer_can_edit_their_own_pending_request(): void
    {
        $customer = $this->customer();
        $reservation = $this->reservation($this->venue($this->owner()), $customer);

        $this->actingAs($customer)->put(route('reservations.update', $reservation), [
            'start_date' => $this->day(20),
            'end_date' => $this->day(21),
            'guest_count' => 30,
        ])->assertSessionHasNoErrors();

        $reservation->refresh();
        $this->assertSame($this->day(20), $reservation->start_date->toDateString());
        $this->assertSame(30, $reservation->guest_count);
        $this->assertSame('pending', $reservation->status);
    }
}