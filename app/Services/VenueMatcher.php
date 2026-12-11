<?php

namespace App\Services;

use App\Models\Barangay;
use App\Models\Venue;
use Illuminate\Support\Collection;

/**
 * Gives every venue a match score from 0 to 100 for what the customer asked for.
 *
 * Four things can be scored. Each has a weight, and only the things the customer
 * filled in count (their weights are shared out again so the score stays out of 100):
 *
 *   budget    30   inside the budget = 100. Each 1% over the budget takes off 2 points.
 *   capacity  25   cannot hold the guests = 0. Up to 1.5 times the guests = 100.
 *                  Bigger than that takes off 40 points for each extra "1 times the guests".
 *   amenities 25   the share of wanted amenities the venue has.
 *   travel    20   average minutes from the guests' barangays. 5 minutes or less = 100.
 *                  Each extra minute takes off 5 points (25 minutes or more = 0).
 *                  Calauan is small, so a stricter scale is needed to tell venues apart.
 *
 * A venue that cannot hold the guests never scores above 40, whatever else it offers.
 */
class VenueMatcher
{
    public const WEIGHTS = ['budget' => 30, 'capacity' => 25, 'amenities' => 25, 'travel' => 20];

    // Used only when no stored travel time exists for a barangay and venue.
    // Straight-line distance x 1.3 (roads bend) at an average of 30 km/h.
    private const ROAD_FACTOR = 1.3;

    private const AVERAGE_KMH = 30;

    private const MINIMUM_MINUTES = 5;

    private const TOO_SMALL_CAP = 40;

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
            ->map(fn (Venue $venue) => $this->score($venue, $criteria, $guestBarangays, $storedMinutes))
            // Best score first. When scores tie, the names go in A to Z order.
            ->sort(fn (array $a, array $b) => $b['score'] <=> $a['score'] ?: strcmp($a['venue']->name, $b['venue']->name))
            ->values();
    }

    public function score(Venue $venue, array $criteria, Collection $guestBarangays, Collection $storedMinutes): array
    {
        $parts = [];

        if ($criteria['budget'] !== null) {
            $parts['budget'] = $this->budgetPart((float) $venue->base_price, (float) $criteria['budget']);
        }

        if ($criteria['guests'] !== null) {
            $parts['capacity'] = $this->capacityPart((int) $venue->capacity, (int) $criteria['guests']);
        }

        if ($criteria['amenities']->isNotEmpty()) {
            $parts['amenities'] = $this->amenitiesPart($venue, $criteria['amenities']);
        }

        $minutes = null;
        if ($guestBarangays->isNotEmpty()) {
            $minutes = $this->minutesFor($venue, $guestBarangays, $storedMinutes);
            $parts['travel'] = $this->travelPart($minutes);
        }

        $total = 0;
        $weights = 0;
        foreach ($parts as $key => $part) {
            $total += $part['score'] * self::WEIGHTS[$key];
            $weights += self::WEIGHTS[$key];
        }

        $score = $weights > 0 ? (int) round($total / $weights) : 0;

        $tooSmall = $criteria['guests'] !== null && $venue->capacity < $criteria['guests'];
        if ($tooSmall) {
            $score = min($score, self::TOO_SMALL_CAP);
        }

        return [
            'venue' => $venue,
            'score' => $score,
            'parts' => $parts,
            'minutes' => $minutes,
            'why' => $this->why($parts, $tooSmall),
        ];
    }

    // Inside the budget = 100. Each 1% over takes off 2 points.
    private function budgetPart(float $price, float $budget): array
    {
        if ($price <= $budget) {
            return ['score' => 100, 'text' => 'Within your budget (₱'.number_format($price).' of ₱'.number_format($budget).')'];
        }

        $overPercent = $budget > 0 ? ($price - $budget) / $budget * 100 : 100;
        $score = (int) max(0, round(100 - $overPercent * 2));

        return ['score' => $score, 'text' => number_format($overPercent).'% over your budget (₱'.number_format($price).')'];
    }

    private function capacityPart(int $capacity, int $guests): array
    {
        if ($capacity < $guests) {
            return ['score' => 0, 'text' => 'Too small: holds '.number_format($capacity).' guests, you need '.number_format($guests)];
        }

        $ratio = $capacity / $guests;

        if ($ratio <= 1.5) {
            return ['score' => 100, 'text' => 'Holds '.number_format($capacity).' guests, a good fit for '.number_format($guests)];
        }

        $score = (int) max(0, round(100 - ($ratio - 1.5) * 40));

        return ['score' => $score, 'text' => 'Holds '.number_format($capacity).' guests, much bigger than the '.number_format($guests).' you need'];
    }

    private function amenitiesPart(Venue $venue, Collection $wanted): array
    {
        $have = $venue->amenities->pluck('id');
        $missing = $wanted->reject(fn ($amenity) => $have->contains($amenity->id));
        $matched = $wanted->count() - $missing->count();
        $score = (int) round($matched / $wanted->count() * 100);

        $text = 'Has '.$matched.' of '.$wanted->count().' wanted '.($wanted->count() === 1 ? 'amenity' : 'amenities');
        if ($missing->isNotEmpty()) {
            $text .= ' (missing: '.$missing->pluck('name')->implode(', ').')';
        }

        return ['score' => $score, 'text' => $text];
    }

    /**
     * Minutes from each guest barangay to the venue.
     * A time saved in the travel_times table wins. If there is none, it is estimated.
     *
     * @return array{average: int, longest: int}
     */
    private function minutesFor(Venue $venue, Collection $guestBarangays, Collection $storedMinutes): array
    {
        $times = $guestBarangays->map(function (Barangay $from) use ($venue, $storedMinutes) {
            $stored = $storedMinutes->get($from->id.'-'.$venue->id);

            return $stored !== null ? (int) $stored : $this->estimateMinutes($from, $venue->barangay);
        });

        return ['average' => (int) round($times->avg()), 'longest' => (int) $times->max()];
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

    private function travelPart(array $minutes): array
    {
        $score = (int) max(0, min(100, round(100 - ($minutes['average'] - 5) * 5)));

        return [
            'score' => $score,
            'text' => 'Guests travel about '.$minutes['average'].' min on average (longest '.$minutes['longest'].' min)',
        ];
    }

    // One short sentence that explains the score, in the same order every time.
    private function why(array $parts, bool $tooSmall): string
    {
        $text = collect(['budget', 'capacity', 'amenities', 'travel'])
            ->filter(fn ($key) => isset($parts[$key]))
            ->map(fn ($key) => $parts[$key]['text'])
            ->implode('. ');

        if ($text === '') {
            return '';
        }

        return $text.'.'.($tooSmall ? ' The score is capped at '.self::TOO_SMALL_CAP.' because it cannot hold your guests.' : '');
    }
}