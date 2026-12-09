<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesVenueData;
use Tests\TestCase;

/**
 * The small JavaScript (Alpine.js) feature on the reservation form:
 * it checks the dates against the JSON API without reloading the page.
 * PHPUnit cannot run a browser, so these tests check that the page carries
 * the script, that it points at the right API address, and that the API
 * answers the way the script expects. The server still has the last word.
 */
class LiveAvailabilityTest extends TestCase
{
    use MakesVenueData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_the_reservation_form_has_the_availability_script(): void
    {
        $venue = $this->venue($this->owner());

        $this->actingAs($this->customer())
            ->get(route('reservations.create', $venue))
            ->assertOk()
            ->assertSee('data-availability-form', false)
            ->assertSee('x-model="start"', false)
            ->assertSee('x-model="end"', false)
            ->assertSee('x-on:change="check()"', false);
    }

    public function test_the_script_points_at_this_venues_availability_api(): void
    {
        $venue = $this->venue($this->owner());

        // @js writes the address with escaped slashes, so compare the escaped form.
        $url = json_encode(route('api.venues.availability', $venue));

        $this->actingAs($this->customer())
            ->get(route('reservations.create', $venue))
            ->assertSee(trim($url, '"'), false);
    }

    public function test_the_page_still_works_without_javascript(): void
    {
        $venue = $this->venue($this->owner());

        // The normal form fields and the CSRF token are still there.
        $this->actingAs($this->customer())
            ->get(route('reservations.create', $venue))
            ->assertSee('name="start_date"', false)
            ->assertSee('name="end_date"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_the_api_tells_the_script_when_dates_are_free_or_taken(): void
    {
        $owner = $this->owner();
        $venue = $this->venue($owner);
        $this->reservation($venue, $this->customer(), [
            'start_date' => $this->day(10),
            'end_date' => $this->day(12),
            'status' => 'confirmed',
        ]);

        $this->getJson(route('api.venues.availability', $venue).'?start_date='.$this->day(20).'&end_date='.$this->day(21))
            ->assertOk()
            ->assertJsonPath('available', true);

        $this->getJson(route('api.venues.availability', $venue).'?start_date='.$this->day(11).'&end_date='.$this->day(13))
            ->assertOk()
            ->assertJsonPath('available', false);
    }

    public function test_the_api_sends_a_422_message_the_script_can_show(): void
    {
        $venue = $this->venue($this->owner());

        $this->getJson(route('api.venues.availability', $venue).'?start_date='.$this->day(5).'&end_date='.$this->day(3))
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['end_date']]);
    }

    public function test_the_server_still_refuses_taken_dates_when_the_form_is_sent(): void
    {
        $owner = $this->owner();
        $venue = $this->venue($owner);
        $this->reservation($venue, $this->customer(), [
            'start_date' => $this->day(10),
            'end_date' => $this->day(12),
            'status' => 'confirmed',
        ]);

        $this->actingAs($this->customer())
            ->post(route('reservations.store', $venue), [
                'start_date' => $this->day(11),
                'end_date' => $this->day(13),
                'guest_count' => 20,
            ])
            ->assertSessionHasErrors();
    }
}