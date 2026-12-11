<?php

namespace Tests\Unit;

use App\Models\Amenity;
use App\Models\Barangay;
use App\Models\Venue;
use App\Services\VenueMatcher;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * The scoring rules of the match ranking. No database is used:
 * the venues and barangays are built in memory.
 */
class VenueMatcherTest extends TestCase
{
    private function barangay(int $id, float $lat = 14.15, float $lon = 121.32): Barangay
    {
        $barangay = new Barangay();
        $barangay->forceFill(['id' => $id, 'name' => 'Barangay '.$id, 'latitude' => $lat, 'longitude' => $lon]);

        return $barangay;
    }

    private function venue(int $id, string $name, int $capacity, float $price, ?Barangay $barangay = null, array $amenities = []): Venue
    {
        $venue = new Venue();
        $venue->forceFill(['id' => $id, 'name' => $name, 'capacity' => $capacity, 'base_price' => $price]);
        $venue->setRelation('barangay', $barangay ?? $this->barangay(1));
        $venue->setRelation('amenities', collect($amenities));

        return $venue;
    }

    private function amenity(int $id, string $name): Amenity
    {
        $amenity = new Amenity();
        $amenity->forceFill(['id' => $id, 'name' => $name]);

        return $amenity;
    }

    private function criteria(?int $guests = null, ?float $budget = null, array $amenities = []): array
    {
        return ['guests' => $guests, 'budget' => $budget, 'amenities' => collect($amenities)];
    }

    private function score(Venue $venue, array $criteria, ?Collection $barangays = null, ?Collection $stored = null): array
    {
        return (new VenueMatcher())->score($venue, $criteria, $barangays ?? collect(), $stored ?? collect());
    }

    public function test_a_venue_inside_the_budget_scores_100_for_budget(): void
    {
        $result = $this->score($this->venue(1, 'A', 100, 15000), $this->criteria(null, 20000));

        $this->assertSame(100, $result['parts']['budget']['score']);
        $this->assertSame(100, $result['score']);
    }

    public function test_each_percent_over_the_budget_takes_off_two_points(): void
    {
        $tenOver = $this->score($this->venue(1, 'A', 100, 11000), $this->criteria(null, 10000));
        $farOver = $this->score($this->venue(2, 'B', 100, 30000), $this->criteria(null, 10000));

        $this->assertSame(80, $tenOver['parts']['budget']['score']);
        $this->assertSame(0, $farOver['parts']['budget']['score']);
        $this->assertStringContainsString('10% over your budget', $tenOver['why']);
    }

    public function test_capacity_up_to_one_and_a_half_times_the_guests_is_a_full_fit(): void
    {
        $result = $this->score($this->venue(1, 'A', 120, 1), $this->criteria(100));

        $this->assertSame(100, $result['parts']['capacity']['score']);
    }

    public function test_a_venue_much_bigger_than_needed_scores_lower(): void
    {
        // 200 guests in a hall for 400: ratio 2, so 100 - (2 - 1.5) x 40 = 80.
        $result = $this->score($this->venue(1, 'A', 400, 1), $this->criteria(200));

        $this->assertSame(80, $result['parts']['capacity']['score']);
    }

    public function test_a_venue_that_cannot_hold_the_guests_is_capped_at_40(): void
    {
        $amenity = $this->amenity(1, 'Parking');
        $venue = $this->venue(1, 'Small hall', 50, 5000, null, [$amenity]);

        $result = $this->score($venue, $this->criteria(100, 20000, [$amenity]));

        $this->assertSame(0, $result['parts']['capacity']['score']);
        $this->assertLessThanOrEqual(40, $result['score']);
        $this->assertStringContainsString('cannot hold your guests', $result['why']);
    }

    public function test_amenities_score_is_the_share_of_wanted_amenities_the_venue_has(): void
    {
        $parking = $this->amenity(1, 'Parking');
        $pool = $this->amenity(2, 'Swimming pool');
        $videoke = $this->amenity(3, 'Videoke');
        $venue = $this->venue(1, 'A', 100, 1, null, [$parking, $pool]);

        $result = $this->score($venue, $this->criteria(null, null, [$parking, $pool, $videoke]));

        $this->assertSame(67, $result['parts']['amenities']['score']);
        $this->assertStringContainsString('Has 2 of 3 wanted amenities (missing: Videoke)', $result['why']);
    }

    public function test_a_venue_in_the_guests_own_barangay_scores_full_for_travel(): void
    {
        $home = $this->barangay(1);
        $result = $this->score($this->venue(1, 'A', 100, 1, $home), $this->criteria(), collect([$home]));

        $this->assertSame(5, $result['minutes']['average']);
        $this->assertSame(100, $result['parts']['travel']['score']);
    }

    public function test_a_farther_venue_scores_lower_for_travel(): void
    {
        $guests = $this->barangay(1, 14.15, 121.32);
        $near = $this->venue(1, 'Near', 100, 1, $this->barangay(2, 14.16, 121.33));
        $far = $this->venue(2, 'Far', 100, 1, $this->barangay(3, 14.30, 121.50));

        $nearResult = $this->score($near, $this->criteria(), collect([$guests]));
        $farResult = $this->score($far, $this->criteria(), collect([$guests]));

        $this->assertGreaterThan($farResult['minutes']['average'], 100);
        $this->assertGreaterThan($farResult['parts']['travel']['score'], $nearResult['parts']['travel']['score']);
        $this->assertGreaterThan($nearResult['minutes']['average'], $farResult['minutes']['average']);
    }

    public function test_a_saved_travel_time_is_used_instead_of_the_estimate(): void
    {
        $guests = $this->barangay(1, 14.15, 121.32);
        $venue = $this->venue(7, 'Far hall', 100, 1, $this->barangay(3, 14.30, 121.50));

        $result = $this->score($venue, $this->criteria(), collect([$guests]), collect(['1-7' => 20]));

        $this->assertSame(20, $result['minutes']['average']);
        $this->assertSame(25, $result['parts']['travel']['score']);
    }

    public function test_only_the_filled_in_boxes_count_towards_the_score(): void
    {
        // Only guests are given, so the score is exactly the capacity score.
        $result = $this->score($this->venue(1, 'A', 400, 99999), $this->criteria(200));

        $this->assertSame(['capacity'], array_keys($result['parts']));
        $this->assertSame(80, $result['score']);
    }

    public function test_the_weights_are_shared_out_again_when_boxes_are_missing(): void
    {
        // Budget 100 (weight 30) and capacity 80 (weight 25): (100 x 30 + 80 x 25) / 55 = 91.
        $result = $this->score($this->venue(1, 'A', 400, 5000), $this->criteria(200, 10000));

        $this->assertSame(91, $result['score']);
    }

    public function test_venues_are_sorted_best_first_and_ties_go_by_name(): void
    {
        $venues = collect([
            $this->venue(1, 'Zeta hall', 100, 5000),
            $this->venue(2, 'Alpha hall', 100, 5000),
            $this->venue(3, 'Too small', 10, 5000),
            $this->venue(4, 'Pricey hall', 100, 20000),
        ]);

        $ranked = (new VenueMatcher())->rank($venues, $this->criteria(100, 10000), collect(), collect());

        $this->assertSame(['Alpha hall', 'Zeta hall', 'Pricey hall', 'Too small'], $ranked->pluck('venue.name')->all());
        $this->assertSame([100, 100], $ranked->take(2)->pluck('score')->all());
    }

    public function test_the_why_line_follows_a_fixed_order(): void
    {
        $parking = $this->amenity(1, 'Parking');
        $venue = $this->venue(1, 'A', 100, 5000, null, [$parking]);

        $why = $this->score($venue, $this->criteria(80, 10000, [$parking]))['why'];

        $this->assertLessThan(strpos($why, 'Holds'), strpos($why, 'Within your budget'));
        $this->assertLessThan(strpos($why, 'Has 1 of 1'), strpos($why, 'Holds'));
    }
}   