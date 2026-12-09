<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Barangay;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesVenueData;
use Tests\TestCase;

/**
 * Create, read, update and delete for venues (the second core entity,
 * next to reservations), with validation and mass assignment.
 */
class VenueCrudTest extends TestCase
{
    use MakesVenueData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    // Only approved owners and admins may add venues (VenuePolicy::create).
    private function approved(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_approved' => true]);
    }

    /** Valid form data for a new venue. Pass $changes to break one field. */
    private function form(array $changes = []): array
    {
        $barangay = Barangay::first() ?? Barangay::forceCreate([
            'name' => 'Barangay Test',
            'latitude' => 14.147000,
            'longitude' => 121.315000,
        ]);

        return array_merge([
            'barangay_id' => $barangay->id,
            'name' => 'Sunrise Hall',
            'address' => '1 Rizal Street',
            'capacity' => 150,
            'base_price' => 20000,
            'down_payment' => 5000,
            'gcash_number' => '09171234567',
        ], $changes);
    }

    // ---- Create ----

    public function test_an_owner_can_create_a_venue_and_becomes_its_owner(): void
    {
        $owner = $this->approved('owner');
        $parking = Amenity::forceCreate(['name' => 'Parking']);

        $response = $this->actingAs($owner)->post(route('venues.store'), $this->form(['amenities' => [$parking->id]]));

        $venue = Venue::where('name', 'Sunrise Hall')->firstOrFail();
        $response->assertRedirect(route('venues.show', $venue));
        $this->assertTrue($venue->owners()->whereKey($owner->id)->exists());
        $this->assertTrue($venue->amenities()->whereKey($parking->id)->exists());
    }

    public function test_an_admin_can_create_a_venue_without_an_owner(): void
    {
        $this->actingAs($this->approved('admin'))->post(route('venues.store'), $this->form())
            ->assertSessionHasNoErrors();

        $venue = Venue::where('name', 'Sunrise Hall')->firstOrFail();
        $this->assertSame(0, $venue->owners()->count());
    }

    public function test_an_owner_who_is_not_approved_cannot_create_a_venue(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_approved' => false]);

        $this->actingAs($owner)->post(route('venues.store'), $this->form())->assertForbidden();

        $this->assertSame(0, Venue::count());
    }

    public function test_a_customer_cannot_create_a_venue(): void
    {
        $this->actingAs($this->customer())->post(route('venues.store'), $this->form())->assertForbidden();

        $this->assertSame(0, Venue::count());
    }

    public function test_a_visitor_cannot_create_a_venue(): void
    {
        $this->post(route('venues.store'), $this->form())->assertRedirect(route('login'));

        $this->assertSame(0, Venue::count());
    }

    // ---- Validation ----

    public function test_a_venue_needs_a_name_and_a_valid_barangay(): void
    {
        $this->actingAs($this->approved('owner'))
            ->post(route('venues.store'), $this->form(['name' => '', 'barangay_id' => 999999]))
            ->assertSessionHasErrors(['name', 'barangay_id']);

        $this->assertSame(0, Venue::count());
    }

    public function test_the_capacity_must_be_at_least_one(): void
    {
        $this->actingAs($this->approved('owner'))
            ->post(route('venues.store'), $this->form(['capacity' => 0]))
            ->assertSessionHasErrors('capacity');
    }

    public function test_the_down_payment_cannot_be_more_than_the_base_price(): void
    {
        $this->actingAs($this->approved('owner'))
            ->post(route('venues.store'), $this->form(['base_price' => 1000, 'down_payment' => 5000]))
            ->assertSessionHasErrors('down_payment');
    }

    public function test_the_gcash_number_must_look_like_a_mobile_number(): void
    {
        $this->actingAs($this->approved('owner'))
            ->post(route('venues.store'), $this->form(['gcash_number' => '12345']))
            ->assertSessionHasErrors('gcash_number');
    }

    // ---- Mass assignment ----

    public function test_the_form_cannot_set_is_verified(): void
    {
        $this->actingAs($this->approved('owner'))
            ->post(route('venues.store'), $this->form(['is_verified' => true]));

        $this->assertFalse((bool) Venue::where('name', 'Sunrise Hall')->firstOrFail()->is_verified);
    }

    // ---- Read ----

    public function test_a_visitor_can_read_the_venue_page(): void
    {
        $venue = $this->venue($this->owner(), ['name' => 'Garden Hall']);

        $this->get(route('venues.show', $venue))->assertOk()->assertSee('Garden Hall');
    }

    // ---- Update ----

    public function test_an_owner_can_update_their_own_venue(): void
    {
        $owner = $this->owner();
        $venue = $this->venue($owner, ['name' => 'Old Name']);

        $this->actingAs($owner)
            ->put(route('venues.update', $venue), $this->form(['name' => 'New Name', 'capacity' => 200]))
            ->assertRedirect(route('venues.show', $venue));

        $venue->refresh();
        $this->assertSame('New Name', $venue->name);
        $this->assertSame(200, $venue->capacity);
    }

    public function test_an_owner_cannot_update_another_owners_venue(): void
    {
        $venue = $this->venue($this->owner(), ['name' => 'Not Yours']);

        $this->actingAs($this->owner())
            ->put(route('venues.update', $venue), $this->form(['name' => 'Hijacked']))
            ->assertForbidden();

        $this->assertSame('Not Yours', $venue->fresh()->name);
    }

    public function test_an_update_with_bad_data_changes_nothing(): void
    {
        $owner = $this->owner();
        $venue = $this->venue($owner, ['name' => 'Stays The Same']);

        $this->actingAs($owner)
            ->put(route('venues.update', $venue), $this->form(['name' => '']))
            ->assertSessionHasErrors('name');

        $this->assertSame('Stays The Same', $venue->fresh()->name);
    }

    // ---- Delete ----

    public function test_an_owner_can_delete_their_own_venue(): void
    {
        $owner = $this->owner();
        $venue = $this->venue($owner);

        $this->actingAs($owner)->delete(route('venues.destroy', $venue))
            ->assertRedirect(route('owner.index'));

        $this->assertDatabaseMissing('venues', ['id' => $venue->id]);
    }

    public function test_an_owner_cannot_delete_another_owners_venue(): void
    {
        $venue = $this->venue($this->owner());

        $this->actingAs($this->owner())->delete(route('venues.destroy', $venue))->assertForbidden();

        $this->assertDatabaseHas('venues', ['id' => $venue->id]);
    }

    public function test_an_admin_can_delete_any_venue(): void
    {
        $venue = $this->venue($this->owner());

        $this->actingAs($this->admin())->delete(route('venues.destroy', $venue));

        $this->assertDatabaseMissing('venues', ['id' => $venue->id]);
    }

    public function test_a_customer_cannot_delete_a_venue(): void
    {
        $venue = $this->venue($this->owner());

        $this->actingAs($this->customer())->delete(route('venues.destroy', $venue))->assertForbidden();

        $this->assertDatabaseHas('venues', ['id' => $venue->id]);
    }

    public function test_deleting_a_venue_also_deletes_its_reservations(): void
    {
        $owner = $this->owner();
        $venue = $this->venue($owner);
        $reservation = $this->reservation($venue, $this->customer());

        $this->actingAs($owner)->delete(route('venues.destroy', $venue));

        $this->assertDatabaseMissing('reservations', ['id' => $reservation->id]);
    }
}