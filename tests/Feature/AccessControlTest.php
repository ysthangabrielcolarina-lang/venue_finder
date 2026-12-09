<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesVenueData;
use Tests\TestCase;

/**
 * Who may open what: login, roles, policies, and output escaping.
 */
class AccessControlTest extends TestCase
{
    use MakesVenueData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_a_visitor_must_log_in_to_reserve(): void
    {
        $venue = $this->venue($this->owner());

        $this->post(route('reservations.store', $venue), [
            'start_date' => $this->day(10),
            'end_date' => $this->day(12),
            'guest_count' => 50,
        ])->assertRedirect(route('login'));
    }

    public function test_an_owner_cannot_send_a_reservation(): void
    {
        $owner = $this->owner();
        $venue = $this->venue($owner);

        $this->actingAs($owner)->post(route('reservations.store', $venue), [
            'start_date' => $this->day(10),
            'end_date' => $this->day(12),
            'guest_count' => 50,
        ])->assertForbidden();
    }

    public function test_a_venue_without_an_owner_cannot_be_reserved(): void
    {
        $venue = $this->venue(); // information only, no owner

        $this->actingAs($this->customer())->post(route('reservations.store', $venue), [
            'start_date' => $this->day(10),
            'end_date' => $this->day(12),
            'guest_count' => 50,
        ])->assertForbidden();
    }

    public function test_a_customer_cannot_view_someone_elses_reservation(): void
    {
        $reservation = $this->reservation($this->venue($this->owner()), $this->customer());

        $this->actingAs($this->customer())
            ->get(route('reservations.show', $reservation))
            ->assertForbidden();
    }

    public function test_a_customer_can_view_their_own_reservation(): void
    {
        $customer = $this->customer();
        $reservation = $this->reservation($this->venue($this->owner()), $customer);

        $this->actingAs($customer)
            ->get(route('reservations.show', $reservation))
            ->assertOk();
    }

    public function test_the_venue_owner_can_view_a_reservation_for_their_venue(): void
    {
        $owner = $this->owner();
        $reservation = $this->reservation($this->venue($owner), $this->customer());

        $this->actingAs($owner)
            ->get(route('reservations.show', $reservation))
            ->assertOk();
    }

    public function test_another_owner_cannot_view_the_reservation(): void
    {
        $reservation = $this->reservation($this->venue($this->owner()), $this->customer());

        $this->actingAs($this->owner())
            ->get(route('reservations.show', $reservation))
            ->assertForbidden();
    }

    public function test_a_customer_cannot_confirm_their_own_request(): void
    {
        $customer = $this->customer();
        $reservation = $this->reservation($this->venue($this->owner()), $customer);

        $this->actingAs($customer)
            ->patch(route('reservations.confirm', $reservation))
            ->assertForbidden();

        $this->assertSame('pending', $reservation->fresh()->status);
    }

    public function test_another_owner_cannot_confirm_the_request(): void
    {
        $reservation = $this->reservation($this->venue($this->owner()), $this->customer());

        $this->actingAs($this->owner())
            ->patch(route('reservations.confirm', $reservation))
            ->assertForbidden();

        $this->assertSame('pending', $reservation->fresh()->status);
    }

    public function test_another_customer_cannot_cancel_the_reservation(): void
    {
        $reservation = $this->reservation($this->venue($this->owner()), $this->customer());

        $this->actingAs($this->customer())
            ->patch(route('reservations.cancel', $reservation))
            ->assertForbidden();

        $this->assertSame('pending', $reservation->fresh()->status);
    }

    public function test_an_admin_can_confirm_any_request(): void
    {
        $reservation = $this->reservation($this->venue($this->owner()), $this->customer());

        $this->actingAs($this->admin())->patch(route('reservations.confirm', $reservation));

        $this->assertSame('confirmed', $reservation->fresh()->status);
    }

    public function test_a_customer_cannot_open_the_owner_or_admin_areas(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->get(route('owner.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.index'))->assertForbidden();
    }

    public function test_a_customer_cannot_add_a_venue(): void
    {
        $this->actingAs($this->customer())->get(route('venues.create'))->assertForbidden();
    }

    public function test_an_owner_can_edit_their_own_venue_but_not_another_owners(): void
    {
        $owner = $this->owner();
        $mine = $this->venue($owner);
        $theirs = $this->venue($this->owner());

        $this->actingAs($owner)->get(route('venues.edit', $mine))->assertOk();
        $this->actingAs($owner)->get(route('venues.edit', $theirs))->assertForbidden();
    }

    public function test_an_owner_only_sees_their_own_venues_in_the_list(): void
    {
        $owner = $this->owner();
        $this->venue($owner, ['name' => 'My Own Hall']);
        $this->venue($this->owner(), ['name' => 'Someone Elses Hall']);

        $this->actingAs($owner)->get(route('venues.index'))
            ->assertOk()
            ->assertSee('My Own Hall')
            ->assertDontSee('Someone Elses Hall');
    }

    public function test_html_in_a_venue_name_is_escaped(): void
    {
        $venue = $this->venue($this->owner(), ['name' => '<script>alert("xss")</script>']);

        $this->get(route('venues.show', $venue))
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_the_main_pages_open_for_each_role(): void
    {
        $owner = $this->owner();
        $customer = $this->customer();
        $venue = $this->venue($owner);

        $this->get(route('home'))->assertOk();
        $this->get(route('venues.show', $venue))->assertOk();

        foreach ([$customer, $owner, $this->admin()] as $user) {
            $this->actingAs($user)->get(route('dashboard'))->assertOk();
            $this->actingAs($user)->get(route('reservations.index'))->assertOk();
        }

        $this->actingAs($customer)->get(route('reservations.create', $venue))->assertOk();
        $this->actingAs($owner)->get(route('owner.index'))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.index'))->assertOk();
    }
}