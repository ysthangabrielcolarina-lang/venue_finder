<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\TravelTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesVenueData;
use Tests\TestCase;

/**
 * The "Find my best match" page: the customer lists what they need
 * (guests, budget, amenities, where the guests live) and the venues are ranked.
 */
class MatchRankingTest extends TestCase
{
    use MakesVenueData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function amenity(string $name): Amenity
    {
        return Amenity::create(['name' => $name]);
    }

    public function test_anyone_can_open_the_page_and_it_lists_the_amenities_to_choose_from(): void
    {
        $this->amenity('Parking');
        $this->amenity('Videoke');

        $this->get(route('match'))
            ->assertOk()
            ->assertSee('Find my best match')
            ->assertSee('Amenities you need or want')
            ->assertSee('Parking')
            ->assertSee('Videoke')
            ->assertSee('Fill in at least one box');
    }

    public function test_venues_are_ranked_best_match_first(): void
    {
        $this->venue(null, ['name' => 'Cheap and snug', 'capacity' => 100, 'base_price' => 8000]);
        $this->venue(null, ['name' => 'Over budget', 'capacity' => 100, 'base_price' => 25000]);
        $this->venue(null, ['name' => 'Too small', 'capacity' => 20, 'base_price' => 5000]);

        $this->get(route('match', ['guests' => 80, 'budget' => 10000]))
            ->assertOk()
            ->assertSeeInOrder(['Cheap and snug', 'Over budget', 'Too small'])
            ->assertSee('100% match')
            ->assertSee('Why this score')
            ->assertSee('Within your budget');
    }

    public function test_wanted_amenities_raise_the_score_of_venues_that_have_them(): void
    {
        $parking = $this->amenity('Parking');
        $pool = $this->amenity('Swimming pool');

        $withBoth = $this->venue(null, ['name' => 'Resort hall']);
        $withBoth->amenities()->attach([$parking->id, $pool->id]);
        $this->venue(null, ['name' => 'Plain hall']);

        $this->get(route('match', ['amenities' => [$parking->id, $pool->id]]))
            ->assertOk()
            ->assertSeeInOrder(['Resort hall', '100% match', 'Plain hall', '0% match'])
            ->assertSee('Has 2 of 2 wanted amenities')
            ->assertSee('missing: Parking, Swimming pool');
    }

    public function test_a_saved_travel_time_is_used_for_the_score(): void
    {
        $venue = $this->venue(null, ['name' => 'Far hall']);
        $guestBarangay = \App\Models\Barangay::forceCreate(['name' => 'Guest barangay', 'latitude' => 14.2, 'longitude' => 121.4]);
        TravelTime::create(['barangay_id' => $guestBarangay->id, 'venue_id' => $venue->id, 'minutes' => 20]);

        $this->get(route('match', ['barangays' => [$guestBarangay->id]]))
            ->assertOk()
            ->assertSee('Guests travel about 20 min on average')
            ->assertSee('Travel 80%');
    }

    public function test_an_unknown_amenity_is_refused(): void
    {
        $this->from(route('match'))
            ->get(route('match', ['amenities' => [999999]]))
            ->assertSessionHasErrors('amenities.0');
    }

    public function test_a_negative_budget_is_refused(): void
    {
        $this->from(route('match'))
            ->get(route('match', ['budget' => -5]))
            ->assertSessionHasErrors('budget');
    }

    public function test_an_owner_only_sees_their_own_venues_in_the_ranking(): void
    {
        $owner = $this->owner();
        $this->venue($owner, ['name' => 'My hall']);
        $this->venue($this->owner(), ['name' => 'Someone elses hall']);

        $this->actingAs($owner)
            ->get(route('match', ['guests' => 50]))
            ->assertOk()
            ->assertSee('My hall')
            ->assertDontSee('Someone elses hall');
    }

    public function test_a_customer_sees_a_reserve_button_and_the_menu_link(): void
    {
        $this->venue($this->owner(), ['name' => 'Open hall']);

        $this->actingAs($this->customer())
            ->get(route('match', ['guests' => 50]))
            ->assertOk()
            ->assertSee('Find my match')
            ->assertSee('Reserve');
    }

    public function test_user_input_is_escaped(): void
    {
        $this->venue(null, ['name' => '<script>alert(1)</script>']);

        $this->get(route('match', ['guests' => 10]))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }
}