<?php

namespace Tests\Unit;

use App\Models\Amenity;
use App\Models\Barangay;
use App\Models\Venue;
use App\Services\VenueMatcher;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * The "needs met" rules of the match ranking. No database is used:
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
        return (new VenueMatcher())->assess($venue, $criteria, $barangays ?? collect(), $stored ?? collect());
    }

    public function test_a_venue_within_the_budget_meets_the_budget_need(): void
    {
        $result = $this->score($this->venue(1, 'A', 100, 20000), $this->criteria(null, 20000));

        $this->assertTrue($result['checks']['budget']['met']);
        $this->assertSame('Great match', $result['label']);
        $this->assertStringContainsString('Within your budget', $result['checks']['budget']['text']);
    }

    public function test_a_venue_even_one_peso_over_the_budget_does_not_meet_it(): void
    {
        $result = $this->score($this->venue(1, 'A', 100, 10001), $this->criteria(null, 10000));

        $this->assertFalse($result['checks']['budget']['met']);
        $this->assertSame('Poor match', $result['label']);
        $this->assertStringContainsString('Over your budget', $result['checks']['budget']['text']);
    }

    public function test_a_venue_that_holds_all_the_guests_meets_the_capacity_need(): void
    {
        $exact = $this->score($this->venue(1, 'A', 100, 1), $this->criteria(100));
        $muchBigger = $this->score($this->venue(2, 'B', 400, 1), $this->criteria(100));

        $this->assertTrue($exact['checks']['capacity']['met']);
        $this->assertTrue($muchBigger['checks']['capacity']['met']);
    }

    public function test_a_venue_that_cannot_hold_the_guests_is_labelled_too_small(): void
    {
        $result = $this->score($this->venue(1, 'Small hall', 50, 5000), $this->criteria(100, 20000));

        $this->assertFalse($result['checks']['capacity']['met']);
        $this->assertTrue($result['tooSmall']);
        $this->assertSame('Too small', $result['label']);
        $this->assertStringContainsString('Too small: holds 50 guests, you need 100', $result['checks']['capacity']['text']);
    }

    public function test_the_amenities_need_is_met_with_three_out_of_four_wanted(): void
    {
        $a = [$this->amenity(1, 'Parking'), $this->amenity(2, 'Pool'), $this->amenity(3, 'Videoke'), $this->amenity(4, 'WiFi')];

        $three = $this->score($this->venue(1, 'A', 100, 1, null, [$a[0], $a[1], $a[2]]), $this->criteria(null, null, $a));
        $two = $this->score($this->venue(2, 'B', 100, 1, null, [$a[0], $a[1]]), $this->criteria(null, null, $a));

        $this->assertTrue($three['checks']['amenities']['met']);
        $this->assertFalse($two['checks']['amenities']['met']);
        $this->assertStringContainsString('Has 2 of 4 wanted amenities (missing: Videoke, WiFi)', $two['checks']['amenities']['text']);
    }

    public function test_a_venue_in_the_guests_own_barangay_takes_five_minutes(): void
    {
        $home = $this->barangay(1);
        $result = $this->score($this->venue(1, 'A', 100, 1, $home), $this->criteria(), collect([$home]));

        $this->assertSame(5, $result['minutes']['average']);
        $this->assertSame(5, $result['minutes']['longest']);
    }

    public function test_a_farther_venue_takes_longer_to_reach(): void
    {
        $guests = $this->barangay(1, 14.15, 121.32);
        $near = $this->venue(1, 'Near', 100, 1, $this->barangay(2, 14.16, 121.33));
        $far = $this->venue(2, 'Far', 100, 1, $this->barangay(3, 14.30, 121.50));

        $nearResult = $this->score($near, $this->criteria(), collect([$guests]));
        $farResult = $this->score($far, $this->criteria(), collect([$guests]));

        $this->assertGreaterThan($nearResult['minutes']['average'], $farResult['minutes']['average']);
    }

    public function test_a_saved_travel_time_is_used_and_each_barangay_is_listed(): void
    {
        $dayap = $this->barangay(1, 14.15, 121.32);
        $mabacan = $this->barangay(2, 14.10, 121.31);
        $venue = $this->venue(7, 'Far hall', 100, 1, $this->barangay(3, 14.30, 121.50));

        $result = $this->score($venue, $this->criteria(), collect([$dayap, $mabacan]), collect(['1-7' => 20, '2-7' => 10]));

        $this->assertSame(15, $result['minutes']['average']);
        $this->assertSame(20, $result['minutes']['longest']);
        $this->assertSame(
            [['name' => 'Barangay 1', 'minutes' => 20], ['name' => 'Barangay 2', 'minutes' => 10]],
            $result['minutes']['each']
        );
    }

    public function test_travel_time_is_not_a_need(): void
    {
        $guests = $this->barangay(1, 14.15, 121.32);
        $far = $this->venue(1, 'Far', 100, 5000, $this->barangay(3, 14.30, 121.50));

        $result = $this->score($far, $this->criteria(null, 10000), collect([$guests]));

        $this->assertSame(['budget'], array_keys($result['checks']));
        $this->assertSame('Great match', $result['label']);
        $this->assertGreaterThan(30, $result['minutes']['average']);
    }

    public function test_only_the_filled_in_boxes_are_checked(): void
    {
        $result = $this->score($this->venue(1, 'A', 400, 99999), $this->criteria(200));

        $this->assertSame(['capacity'], array_keys($result['checks']));
        $this->assertSame(1, $result['asked']);
        $this->assertSame(1, $result['met']);
    }

    public function test_the_label_follows_how_many_needs_are_met(): void
    {
        $wanted = $this->amenity(1, 'Parking');
        $criteria = $this->criteria(100, 10000, [$wanted]);

        $all = $this->score($this->venue(1, 'A', 100, 5000, null, [$wanted]), $criteria);
        $two = $this->score($this->venue(2, 'B', 100, 5000), $criteria);
        $one = $this->score($this->venue(3, 'C', 100, 50000), $criteria);
        $none = $this->score($this->venue(4, 'D', 100, 50000), $this->criteria(null, 10000));

        $this->assertSame([3, 'Great match'], [$all['met'], $all['label']]);
        $this->assertSame([2, 'Good match'], [$two['met'], $two['label']]);
        $this->assertSame([1, 'Fair match'], [$one['met'], $one['label']]);
        $this->assertSame([0, 'Poor match'], [$none['met'], $none['label']]);
    }

    public function test_no_needs_means_no_label(): void
    {
        $result = $this->score($this->venue(1, 'A', 100, 1), $this->criteria(), collect([$this->barangay(1)]));

        $this->assertSame(0, $result['asked']);
        $this->assertNull($result['label']);
    }

    public function test_more_needs_met_comes_first_and_too_small_venues_go_last(): void
    {
        $venues = collect([
            $this->venue(1, 'Zeta hall', 100, 5000),
            $this->venue(2, 'Alpha hall', 100, 5000),
            $this->venue(3, 'Too small', 10, 5000),
            $this->venue(4, 'Pricey hall', 100, 20000),
        ]);

        $ranked = (new VenueMatcher())->rank($venues, $this->criteria(100, 10000), collect(), collect());

        $this->assertSame(['Alpha hall', 'Zeta hall', 'Pricey hall', 'Too small'], $ranked->pluck('venue.name')->all());
    }

    public function test_a_tie_goes_to_more_amenities_then_shorter_travel_then_name(): void
    {
        $parking = $this->amenity(1, 'Parking');
        $pool = $this->amenity(2, 'Pool');
        $guests = $this->barangay(1, 14.15, 121.32);

        $venues = collect([
            $this->venue(1, 'Far with pool', 100, 1, $this->barangay(2, 14.30, 121.50), [$parking, $pool]),
            $this->venue(2, 'Near no pool', 100, 1, $this->barangay(3, 14.16, 121.33), [$parking]),
            $this->venue(3, 'Far no pool', 100, 1, $this->barangay(4, 14.30, 121.50), [$parking]),
        ]);

        $ranked = (new VenueMatcher())->rank($venues, $this->criteria(null, null, [$parking, $pool]), collect([$guests]), collect());

        // Same needs met: more amenities first, then the shorter trip.
        $this->assertSame(['Far with pool', 'Near no pool', 'Far no pool'], $ranked->pluck('venue.name')->all());
    }
}