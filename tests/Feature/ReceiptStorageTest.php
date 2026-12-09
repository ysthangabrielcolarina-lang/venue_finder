<?php

namespace Tests\Feature;

use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesVenueData;
use Tests\TestCase;

/**
 * Payment receipts live on a private disk. They can only be opened through
 * the receipt route, after the ReservationPolicy allows it (the "storage policy").
 */
class ReceiptStorageTest extends TestCase
{
    use MakesVenueData;
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake();
        Storage::fake('public');
    }

    /** A reservation that already has a saved receipt. */
    private function reservationWithReceipt($owner, $customer): Reservation
    {
        Storage::put('receipts/proof.png', base64_decode(self::PNG));

        return $this->reservation($this->venue($owner), $customer, ['receipt_path' => 'receipts/proof.png']);
    }

    public function test_the_customer_can_open_their_own_receipt(): void
    {
        $customer = $this->customer();
        $reservation = $this->reservationWithReceipt($this->owner(), $customer);

        $this->actingAs($customer)->get(route('reservations.receipt', $reservation))->assertOk();
    }

    public function test_the_venue_owner_and_an_admin_can_open_the_receipt(): void
    {
        $owner = $this->owner();
        $reservation = $this->reservationWithReceipt($owner, $this->customer());

        $this->actingAs($owner)->get(route('reservations.receipt', $reservation))->assertOk();
        $this->actingAs($this->admin())->get(route('reservations.receipt', $reservation))->assertOk();
    }

    public function test_another_customer_cannot_open_the_receipt(): void
    {
        $reservation = $this->reservationWithReceipt($this->owner(), $this->customer());

        $this->actingAs($this->customer())->get(route('reservations.receipt', $reservation))->assertForbidden();
    }

    public function test_another_owner_cannot_open_the_receipt(): void
    {
        $reservation = $this->reservationWithReceipt($this->owner(), $this->customer());

        $this->actingAs($this->owner())->get(route('reservations.receipt', $reservation))->assertForbidden();
    }

    public function test_a_visitor_cannot_open_the_receipt(): void
    {
        $reservation = $this->reservationWithReceipt($this->owner(), $this->customer());

        $this->get(route('reservations.receipt', $reservation))->assertRedirect(route('login'));
    }

    public function test_a_missing_receipt_file_gives_404(): void
    {
        $customer = $this->customer();
        $reservation = $this->reservation($this->venue($this->owner()), $customer);

        $this->actingAs($customer)->get(route('reservations.receipt', $reservation))->assertNotFound();
    }

    public function test_an_uploaded_receipt_is_not_saved_in_the_public_folder(): void
    {
        $this->withoutVite();
        $venue = $this->venue($this->owner(), ['down_payment' => 5000]);

        $this->actingAs($this->customer())->post(route('reservations.store', $venue), [
            'start_date' => $this->day(10),
            'end_date' => $this->day(12),
            'guest_count' => 50,
            'receipt' => UploadedFile::fake()->createWithContent('receipt.png', base64_decode(self::PNG)),
        ])->assertSessionHasNoErrors();

        $path = Reservation::firstOrFail()->receipt_path;

        Storage::assertExists($path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_receipts_go_to_the_bucket_when_the_s3_disk_is_the_default(): void
    {
        // Production sets FILESYSTEM_DISK=s3. The same code then saves to the bucket.
        Storage::fake('s3');
        config(['filesystems.default' => 's3']);
        $this->withoutVite();

        $customer = $this->customer();
        $venue = $this->venue($this->owner(), ['down_payment' => 5000]);

        $this->actingAs($customer)->post(route('reservations.store', $venue), [
            'start_date' => $this->day(10),
            'end_date' => $this->day(12),
            'guest_count' => 50,
            'receipt' => UploadedFile::fake()->createWithContent('receipt.png', base64_decode(self::PNG)),
        ])->assertSessionHasNoErrors();

        $reservation = Reservation::firstOrFail();

        Storage::disk('s3')->assertExists($reservation->receipt_path);
        Storage::disk('local')->assertMissing($reservation->receipt_path);
        Storage::disk('public')->assertMissing($reservation->receipt_path);

        // The bucket is private, so the file is still opened only through the policy-checked route.
        $this->actingAs($customer)->get(route('reservations.receipt', $reservation))->assertOk();
        $this->actingAs($this->customer())->get(route('reservations.receipt', $reservation))->assertForbidden();
    }

    public function test_deleting_a_reservation_also_deletes_its_receipt_file(): void
    {
        $customer = $this->customer();
        $reservation = $this->reservationWithReceipt($this->owner(), $customer);

        $this->actingAs($customer)->delete(route('reservations.destroy', $reservation));

        Storage::assertMissing('receipts/proof.png');
    }
}