<?php

namespace App\Services;

use App\Models\Barangay;
use App\Models\Venue;
use Illuminate\Support\Collection;

/**
 * Ranks venues by how many of the customer's needs they meet. No percentages.
 *
 * Up to three needs can be checked (only the ones the customer filled in count):
 *
 *   budget     met when the price is within the budget.
 *   capacity   met when the venue holds all the guests.
 *   amenities  met when the venue has at least 3 out of 4 of the wanted amenities.
 *
 * The label comes from how many needs are met:
 *   all = Great match, two thirds or more = Good match, one third or more = Fair match,
 *   less = Poor match. A venue that cannot hold the guests is labelled "Too small"
 *   and always goes last.
 *
 * Travel time is NOT a need. It is shown as its own analysis on every venue
 * (average, longest, and the time from each barangay) and only breaks ties.
 */
class VenueMatcher
{
    // Used only when no stored travel time exists for a barangay and venue.
    // Straight-line distance x 1.3 (roads bend) at an average of 30 km/h.
    private const ROAD_FACTOR = 1.3;

    private const AVERAGE_KMH = 30;

    private const MINIMUM_MINUTES = 5;

    // The amenities need is met when the venue has at least this share of the wanted ones.
    public const AMENITIES_MET_SHARE = 0.75;

    /**
     * @param  Collection<int, Venue>  $venues  with the barangay and amenities loaded
     * @param  array{guests: ?int, budget: ?float, amenities: Collection}  $criteria  amenities = the wanted Amenity models
     * @param  Collection<int, Barangay>  $guestBarangays  where the guests live
     * @param  Collection<string, int>  $storedMinutes  "barangayId-venueId" => minutes, from the travel_times table
     * @return Collection<int, array>
     */
    public function rank(Collection $venues, array $criteria, Collection $guestBarangays, Collection $storedMinutes): Collection
    {
        return $venues
            ->map(fn (Venue $venue) => $this->assess($venue, $criteria, $guestBarangays, $storedMinutes))
            ->sort(fn (array $a, array $b) => [$a['tooSmall'], $b['met'], $b['amenityShare'], $a['minutes']['average'] ?? 0, $a['venue']->name]
                <=> [$b['tooSmall'], $a['met'], $a['amenityShare'], $b['minutes']['average'] ?? 0, $b['venue']->name])
            ->values();
    }

    /**
     * @return array{venue: Venue, checks: array, met: int, asked: int, label: ?string, tooSmall: bool, amenityShare: float, minutes: ?array}
     */
    public function assess(Venue $venue, array $criteria, Collection $guestBarangays, Collection $storedMinutes): array
    {
        $checks = [];

        if ($criteria['budget'] !== null) {
            $checks['budget'] = $this->budgetCheck((float) $venue->base_price, (float) $criteria['budget']);
        }

        if ($criteria['guests'] !== null) {
            $checks['capacity'] = $this->capacityCheck((int) $venue->capacity, (int) $criteria['guests']);
        }

        $amenityShare = 0.0;
        if ($criteria['amenities']->isNotEmpty()) {
            $checks['amenities'] = $this->amenitiesCheck($venue, $criteria['amenities']);
            $amenityShare = $checks['amenities']['share'];
        }

        $minutes = $guestBarangays->isNotEmpty()
            ? $this->minutesFor($venue, $guestBarangays, $storedMinutes)
            : null;

        $met = collect($checks)->where('met', true)->count();
        $asked = count($checks);
        $tooSmall = $criteria['guests'] !== null && $venue->capacity < $criteria['guests'];

        return [
            'venue' => $venue,
            'checks' => $checks,
            'met' => $met,
            'asked' => $asked,
            'label' => $this->label($met, $asked, $tooSmall),
            'tooSmall' => $tooSmall,
            'amenityShare' => $amenityShare,
            'minutes' => $minutes,
        ];
    }

    private function label(int $met, int $asked, bool $tooSmall): ?string
    {
        if ($tooSmall) {
            return 'Too small';
        }

        if ($asked === 0) {
            return null;
        }

        $share = $met / $asked;

        return match (true) {
            $share >= 1 => 'Great match',
            $share >= 0.66 => 'Good match',
            $share >= 0.33 => 'Fair match',
            default => 'Poor match',
        };
    }

    // Met when the price is within the budget.
    private function budgetCheck(float $price, float $budget): array
    {
        if ($price <= $budget) {
            return ['met' => true, 'text' => 'Within your budget (₱'.number_format($price).' of ₱'.number_format($budget).')'];
        }

        return ['met' => false, 'text' => 'Over your budget (₱'.number_format($price).' is more than ₱'.number_format($budget).')'];
    }

    // Met when the venue holds all the guests.
    private function capacityCheck(int $capacity, int $guests): array
    {
        if ($capacity < $guests) {
            return ['met' => false, 'text' => 'Too small: holds '.number_format($capacity).' guests, you need '.number_format($guests)];
        }

        return ['met' => true, 'text' => 'Holds '.number_format($capacity).' guests, enough for '.number_format($guests)];
    }

    // Met when the venue has at least 3 out of 4 of the wanted amenities.
    private function amenitiesCheck(Venue $venue, Collection $wanted): array
    {
        $have = $venue->amenities->pluck('id');
        $missing = $wanted->reject(fn ($amenity) => $have->contains($amenity->id));
        $matched = $wanted->count() - $missing->count();
        $share = $matched / $wanted->count();

        $text = 'Has '.$matched.' of '.$wanted->count().' wanted '.($wanted->count() === 1 ? 'amenity' : 'amenities');
        if ($missing->isNotEmpty()) {
            $text .= ' (missing: '.$missing->pluck('name')->implode(', ').')';
        }

        return ['met' => $share >= self::AMENITIES_MET_SHARE, 'text' => $text, 'share' => $share];
    }

    /**
     * Minutes from each guest barangay to the venue.
     * A time saved in the travel_times table wins. If there is none, it is estimated.
     *
     * @return array{average: int, longest: int, each: array<int, array{name: string, minutes: int}>}
     */
    private function minutesFor(Venue $venue, Collection $guestBarangays, Collection $storedMinutes): array
    {
        $each = $guestBarangays->map(function (Barangay $from) use ($venue, $storedMinutes) {
            $stored = $storedMinutes->get($from->id.'-'.$venue->id);

            return [
                'name' => $from->name,
                'minutes' => $stored !== null ? (int) $stored : $this->estimateMinutes($from, $venue->barangay),
            ];
        })->values();

        return [
            'average' => (int) round($each->avg('minutes')),
            'longest' => (int) $each->max('minutes'),
            'each' => $each->all(),
        ];
    }

    public function estimateMinutes(Barangay $from, Barangay $to): int
    {
        if ($from->id === $to->id) {
            return self::MINIMUM_MINUTES;
        }

        $km = $this->distanceKm((float) $from->latitude, (float) $from->longitude, (float) $to->latitude, (float) $to->longitude);

        return (int) max(self::MINIMUM_MINUTES, round($km * self::ROAD_FACTOR / self::AVERAGE_KMH * 60));
    }

    // Haversine formula: straight-line distance between two points on the earth.
    private function distanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $radius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $radius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}