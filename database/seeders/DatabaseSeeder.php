<?php

namespace Database\Seeders;

use App\Models\Route;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory(5)->create(); // staff

        $routes = [
            ['Kuala Lumpur', 'Penang',        240],
            ['Kuala Lumpur', 'Johor Bahru',   270],
            ['Kuala Lumpur', 'Ipoh',          135],
            ['Kuala Lumpur', 'Malacca',       120],
            ['Penang',       'Ipoh',          105],
            ['Johor Bahru',  'Singapore',      60],
        ];

        $times  = [[7, 30], [13, 0], [21, 15]];
        $prices = [35.00, 38.50, 42.00];

        foreach ($routes as $i => [$origin, $destination, $minutes]) {
            $route = Route::create([
                'origin'           => $origin,
                'destination'      => $destination,
                'duration_minutes' => $minutes,
            ]);

            // 2 or 3 trips per route, from tomorrow on
            foreach (array_slice($times, 0, 2 + ($i % 2)) as $j => [$h, $m]) {
                $route->trips()->create([
                    'departs_at' => now()->addDays($j + 1)->setTime($h, $m),
                    'bus_number' => sprintf('BUS-%03d', $i * 10 + $j + 1),
                    'price'      => $prices[$j] + $i,
                ]);
            }
        }
    }
}
