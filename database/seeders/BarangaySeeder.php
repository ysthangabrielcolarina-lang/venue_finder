<?php

namespace Database\Seeders;

use App\Models\Barangay;
use Illuminate\Database\Seeder;

class BarangaySeeder extends Seeder
{
    public function run(): void
    {
        // These points are spread out over Calauan so that travel times between
        // barangays are different. They are APPROXIMATE. For exact values, right-click
        // the barangay in Google Maps and click the numbers, then replace them here.
        // Format: 'Name' => [latitude, longitude]
        $barangays = [
            'Balayhangin' => [14.172, 121.282],
            'Bangyas' => [14.165, 121.305],
            'Dayap' => [14.185, 121.295],
            'Hanggan' => [14.150, 121.290],
            'Imok' => [14.140, 121.320],
            'Lamot 1' => [14.150, 121.335],
            'Lamot 2' => [14.160, 121.345],
            'Limao' => [14.125, 121.300],
            'Mabacan' => [14.105, 121.310],
            'Masiit' => [14.130, 121.340],
            'Paliparan' => [14.115, 121.280],
            'Perez' => [14.145, 121.305],
            'Kanluran' => [14.147, 121.312],
            'Silangan' => [14.149, 121.318],
            'Prinza' => [14.175, 121.330],
            'San Isidro' => [14.095, 121.325],
            'Santo Tomas' => [14.100, 121.290],
        ];

        // updateOrCreate: running the seeder again never fails or makes duplicates,
        // and it also fixes the coordinates of barangays that already exist.
        foreach ($barangays as $name => [$latitude, $longitude]) {
            Barangay::updateOrCreate(
                ['name' => $name],
                ['latitude' => $latitude, 'longitude' => $longitude]
            );
        }
    }
}