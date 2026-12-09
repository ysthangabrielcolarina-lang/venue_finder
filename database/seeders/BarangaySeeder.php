<?php

namespace Database\Seeders;

use App\Models\Barangay;
use Illuminate\Database\Seeder;

class BarangaySeeder extends Seeder
{
    public function run(): void
    {
        // TODO: the coordinates are placeholders. Replace each pair with the real
        // center point: in Google Maps, right-click the barangay and click the numbers.
        $barangays = [
            'Balayhangin', 'Bangyas', 'Dayap', 'Hanggan', 'Imok', 'Lamot 1',
            'Lamot 2', 'Limao', 'Mabacan', 'Masiit', 'Paliparan', 'Perez',
            'Kanluran', 'Silangan', 'Prinza', 'San Isidro', 'Santo Tomas',
        ];

        // firstOrCreate: running the seeder again never fails or makes duplicates.
        // This matters in production, where "db:seed" may be run more than once.
        foreach ($barangays as $name) {
            Barangay::firstOrCreate(
                ['name' => $name],
                ['latitude' => 14.147000, 'longitude' => 121.315000]
            );
        }
    }
}