<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CachePerformanceTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function active_trips_are_cached_correctly()
    {
        // Clear any existing cache
        Cache::forget('active_trips_count');

        // Create test data
        $company = Company::factory()->create();
        $driver = Driver::factory()->create(['company_id' => $company->id]);
        $vehicle = Vehicle::factory()->active()->create(['company_id' => $company->id]);

        // Create active trips
        Trip::factory(3)->inProgress()->create([
            'company_id' => $company->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
        ]);

        // Get the count directly from the database
        $dbCount = Trip::inProgress()->count();

        // This will use the cache
        $cachedCount = Cache::remember('active_trips_count', 600, function () {
            return Trip::inProgress()->count();
        });

        // Both counts should be the same
        $this->assertEquals($dbCount, $cachedCount);
        $this->assertEquals(3, $cachedCount);

        // Add another active trip
        Trip::factory()->inProgress()->create([
            'company_id' => $company->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
        ]);

        // The cached count should still be 3
        $this->assertEquals(3, Cache::get('active_trips_count'));

        // Clear the cache
        Cache::forget('active_trips_count');

        // Get a fresh count from the database via the cache mechanism
        $freshCachedCount = Cache::remember('active_trips_count', 600, function () {
            return Trip::inProgress()->count();
        });

        // Now it should be 4
        $this->assertEquals(4, $freshCachedCount);
    }

    /** @test */
    public function available_drivers_and_vehicles_are_cached_correctly()
    {
        // Clear any existing cache
        Cache::forget('available_drivers_count');
        Cache::forget('available_vehicles_count');

        // Create test data
        $company = Company::factory()->create();

        // Create 5 drivers
        $drivers = Driver::factory(5)->create(['company_id' => $company->id]);

        // Create 5 active vehicles
        $vehicles = Vehicle::factory(5)->active()->create(['company_id' => $company->id]);

        // Create trips for 2 drivers and 2 vehicles
        for ($i = 0; $i < 2; $i++) {
            Trip::factory()->inProgress()->create([
                'company_id' => $company->id,
                'driver_id' => $drivers[$i]->id,
                'vehicle_id' => $vehicles[$i]->id,
                'start_time' => now()->subHour(),
                'end_time' => now()->addHour(),
            ]);
        }

        // Get counts directly from the database
        $availableDriversCount = Driver::whereDoesntHave('trips', function ($query) {
            $now = now();
            $oneHourLater = $now->copy()->addHour();

            $query->where(function ($q) use ($now, $oneHourLater) {
                $q->where(function ($q) use ($now, $oneHourLater) {
                    $q->where('start_time', '>=', $now)
                      ->where('start_time', '<', $oneHourLater);
                })->orWhere(function ($q) use ($now, $oneHourLater) {
                    $q->where('end_time', '>', $now)
                      ->where('end_time', '<=', $oneHourLater);
                })->orWhere(function ($q) use ($now, $oneHourLater) {
                    $q->where('start_time', '<=', $now)
                      ->where('end_time', '>=', $oneHourLater);
                });
            })->whereNotIn('status', [Trip::STATUS_CANCELLED]);
        })->count();

        $availableVehiclesCount = Vehicle::where('status', Vehicle::STATUS_ACTIVE)
            ->whereDoesntHave('trips', function ($query) {
                $now = now();
                $oneHourLater = $now->copy()->addHour();

                $query->where(function ($q) use ($now, $oneHourLater) {
                    $q->where(function ($q) use ($now, $oneHourLater) {
                        $q->where('start_time', '>=', $now)
                          ->where('start_time', '<', $oneHourLater);
                    })->orWhere(function ($q) use ($now, $oneHourLater) {
                        $q->where('end_time', '>', $now)
                          ->where('end_time', '<=', $oneHourLater);
                    })->orWhere(function ($q) use ($now, $oneHourLater) {
                        $q->where('start_time', '<=', $now)
                          ->where('end_time', '>=', $oneHourLater);
                    });
                })->whereNotIn('status', [Trip::STATUS_CANCELLED]);
            })->count();

        // This will use the cache
        $cachedDriversCount = Cache::remember('available_drivers_count', 600, function () use ($availableDriversCount) {
            return $availableDriversCount;
        });

        $cachedVehiclesCount = Cache::remember('available_vehicles_count', 600, function () use ($availableVehiclesCount) {
            return $availableVehiclesCount;
        });

        // Assertions
        $this->assertEquals($availableDriversCount, $cachedDriversCount);
        $this->assertEquals($availableVehiclesCount, $cachedVehiclesCount);
        $this->assertEquals(3, $cachedDriversCount); // 5 drivers - 2 on trips
        $this->assertEquals(3, $cachedVehiclesCount); // 5 vehicles - 2 on trips
    }
}
