<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create 5 companies
        $companies = Company::factory(5)->create();

        foreach ($companies as $company) {
            // Create 10 drivers for each company
            $drivers = Driver::factory(10)->create([
                'company_id' => $company->id,
            ]);

            // Create 10 vehicles for each company
            $vehicles = Vehicle::factory(10)->create([
                'company_id' => $company->id,
            ]);

            // Create trips for each company with random drivers and vehicles
            // Scheduled trips (future)
            Trip::factory(5)->scheduled()->create([
                'company_id' => $company->id,
                'driver_id' => $drivers->random()->id,
                'vehicle_id' => $vehicles->random()->id,
                'start_time' => now()->addDays(1),
                'end_time' => now()->addDays(1)->addHours(4),
            ]);

            // In progress trips (current)
            Trip::factory(3)->inProgress()->create([
                'company_id' => $company->id,
                'driver_id' => $drivers->random()->id,
                'vehicle_id' => $vehicles->random()->id,
                'start_time' => now()->subHours(2),
                'end_time' => now()->addHours(2),
            ]);

            // Completed trips (past)
            Trip::factory(10)->completed()->create([
                'company_id' => $company->id,
                'driver_id' => $drivers->random()->id,
                'vehicle_id' => $vehicles->random()->id,
                'start_time' => now()->subDays(rand(1, 30)),
                'end_time' => now()->subDays(rand(1, 30))->addHours(4),
            ]);

            // Completed trips this month
            Trip::factory(7)->completed()->create([
                'company_id' => $company->id,
                'driver_id' => $drivers->random()->id,
                'vehicle_id' => $vehicles->random()->id,
                'start_time' => now()->startOfMonth()->addDays(rand(1, 15)),
                'end_time' => now()->startOfMonth()->addDays(rand(1, 15))->addHours(4),
            ]);
        }

        // Create default admin user
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);
    }
}
