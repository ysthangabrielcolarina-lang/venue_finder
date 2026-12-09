<?php

namespace Tests\Feature;

use App\Models\Amenity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesVenueData;
use Tests\TestCase;

/**
 * The read-only JSON API under /api.
 */
class ApiTest extends TestCase
{
    use MakesVenueData;
    use RefreshDatabase;

    public function test_the_venue_list_returns_json_with_paging(): void
    {
        $this->venue($this->owner(), ['name' => 'Hall One']);
        $this->venue(null, ['name' => 'Hall Two']);

        $this->getJson('/api/venues')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonStructure(['data' => [['id', 'name', 'address', 'barangay', 'capacity', 'base_price', 'down_payment', 'reservable']], 'meta']);
    }

    public function test_the_list_can_be_filtered_by_price_and_guests(): void
    {
        $this->venue(null, ['name' => 'Cheap Hall', 'base_price' => 5000, 'capacity' => 50]);
        $this->venue(null, ['name' => 'Grand Hall', 'base_price' => 50000, 'capacity' => 500]);

        $this->getJson('/api/venues?max_price=10000')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Cheap Hall');

        $this->getJson('/api/venues?guests=300')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Grand Hall');
    }

    public function test_the_api_does_not_show_private_fields(): void
    {
        $venue = $this->venue($this->owner(), ['gcash_number' => '09171234567']);

        $this->getJson("/api/venues/{$venue->id}")
            ->assertOk()
            ->assertJsonMissingPath('data.gcash_number')
            ->assertJsonMissingPath('data.owners')
            ->assertJsonMissingPath('data.is_verified');
    }

    public function test_one_venue_shows_its_amenities(): void
    {
        $venue = $this->venue($this->owner());
        $venue->amenities()->attach(Amenity::forceCreate(['name' => 'Parking'])->id);

        $this->getJson("/api/venues/{$venue->id}")
            ->assertOk()
            ->assertJsonPath('data.reservable', true)
            ->assertJsonPath('data.amenities.0', 'Parking');
    }

    public function test_an_unknown_venue_is_a_json_404(): void
    {
        $this->getJson('/api/venues/999999')->assertNotFound();
        $this->get('/api/venues/999999')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }

    public function test_availability_says_no_for_taken_dates_and_yes_for_free_dates(): void
    {
        $venue = $this->venue($this->owner());
        $this->reservation($venue, $this->customer(), [
            'start_date' => $this->day(10),
            'end_date' => $this->day(12),
            'status' => 'confirmed',
            'expires_at' => null,
        ]);

        $this->getJson("/api/venues/{$venue->id}/availability?start_date={$this->day(11)}&end_date={$this->day(13)}")
            ->assertOk()
            ->assertJsonPath('available', false);

        $this->getJson("/api/venues/{$venue->id}/availability?start_date={$this->day(13)}&end_date={$this->day(14)}")
            ->assertOk()
            ->assertJsonPath('available', true);
    }

    public function test_availability_checks_the_dates_it_receives(): void
    {
        $venue = $this->venue($this->owner());

        $this->getJson("/api/venues/{$venue->id}/availability")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['start_date', 'end_date']);

        $this->getJson("/api/venues/{$venue->id}/availability?start_date={$this->day(-3)}&end_date={$this->day(2)}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('start_date');

        $this->getJson("/api/venues/{$venue->id}/availability?start_date={$this->day(10)}&end_date={$this->day(8)}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('end_date');
    }

    public function test_the_api_is_read_only(): void
    {
        $venue = $this->venue($this->owner());

        $this->postJson('/api/venues', ['name' => 'Sneaky'])->assertStatus(405);
        $this->deleteJson("/api/venues/{$venue->id}")->assertStatus(405);
        $this->assertDatabaseHas('venues', ['id' => $venue->id]);
    }
}