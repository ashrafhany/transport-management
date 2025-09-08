<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripOverlapTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_detects_overlapping_trips_for_drivers()
    {
        // Create test data
        $company = Company::factory()->create();
        $driver = Driver::factory()->create(['company_id' => $company->id]);
        $vehicle1 = Vehicle::factory()->active()->create(['company_id' => $company->id]);
        $vehicle2 = Vehicle::factory()->active()->create(['company_id' => $company->id]);

        // Create a trip for the driver
        $existingTrip = Trip::factory()->create([
            'company_id' => $company->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle1->id,
            'start_time' => now()->addHour(),
            'end_time' => now()->addHours(3),
        ]);

        // Create a new trip with overlapping time
        $newTrip = new Trip([
            'company_id' => $company->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle2->id, // Different vehicle
            'start_time' => now()->addHours(2), // Overlaps with existing trip
            'end_time' => now()->addHours(4),
            'origin' => 'Test Origin',
            'destination' => 'Test Destination',
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        // Check if overlap is detected
        $this->assertTrue($newTrip->hasOverlappingTrips());
    }

    /** @test */
    public function it_detects_overlapping_trips_for_vehicles()
    {
        // Create test data
        $company = Company::factory()->create();
        $driver1 = Driver::factory()->create(['company_id' => $company->id]);
        $driver2 = Driver::factory()->create(['company_id' => $company->id]);
        $vehicle = Vehicle::factory()->active()->create(['company_id' => $company->id]);

        // Create a trip for the vehicle
        $existingTrip = Trip::factory()->create([
            'company_id' => $company->id,
            'driver_id' => $driver1->id,
            'vehicle_id' => $vehicle->id,
            'start_time' => now()->addHour(),
            'end_time' => now()->addHours(3),
        ]);

        // Create a new trip with overlapping time
        $newTrip = new Trip([
            'company_id' => $company->id,
            'driver_id' => $driver2->id, // Different driver
            'vehicle_id' => $vehicle->id, // Same vehicle
            'start_time' => now()->addHours(2), // Overlaps with existing trip
            'end_time' => now()->addHours(4),
            'origin' => 'Test Origin',
            'destination' => 'Test Destination',
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        // Check if overlap is detected
        $this->assertTrue($newTrip->hasOverlappingTrips());
    }

    /** @test */
    public function it_allows_non_overlapping_trips()
    {
        // Create test data
        $company = Company::factory()->create();
        $driver = Driver::factory()->create(['company_id' => $company->id]);
        $vehicle = Vehicle::factory()->active()->create(['company_id' => $company->id]);

        // Create a trip for the driver and vehicle
        $existingTrip = Trip::factory()->create([
            'company_id' => $company->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'start_time' => now()->addHour(),
            'end_time' => now()->addHours(2),
        ]);

        // Create a new trip with non-overlapping time
        $newTrip = new Trip([
            'company_id' => $company->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'start_time' => now()->addHours(3), // After the existing trip ends
            'end_time' => now()->addHours(4),
            'origin' => 'Test Origin',
            'destination' => 'Test Destination',
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        // Check that no overlap is detected
        $this->assertFalse($newTrip->hasOverlappingTrips());
    }

    /** @test */
    public function it_ignores_cancelled_trips_when_checking_overlaps()
    {
        // Create test data
        $company = Company::factory()->create();
        $driver = Driver::factory()->create(['company_id' => $company->id]);
        $vehicle = Vehicle::factory()->active()->create(['company_id' => $company->id]);

        // Create a cancelled trip for the driver and vehicle
        $cancelledTrip = Trip::factory()->create([
            'company_id' => $company->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'start_time' => now()->addHour(),
            'end_time' => now()->addHours(3),
            'status' => Trip::STATUS_CANCELLED,
        ]);

        // Create a new trip with the same time as the cancelled trip
        $newTrip = new Trip([
            'company_id' => $company->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'start_time' => now()->addHours(2), // Would overlap with the cancelled trip
            'end_time' => now()->addHours(4),
            'origin' => 'Test Origin',
            'destination' => 'Test Destination',
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        // Check that no overlap is detected (cancelled trips should be ignored)
        $this->assertFalse($newTrip->hasOverlappingTrips());
    }

    /** @test */
    public function driver_isAvailable_method_works_correctly()
    {
        // Create test data
        $company = Company::factory()->create();
        $driver = Driver::factory()->create(['company_id' => $company->id]);
        $vehicle = Vehicle::factory()->active()->create(['company_id' => $company->id]);

        // Create a trip for the driver
        $trip = Trip::factory()->create([
            'company_id' => $company->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'start_time' => now()->addHour(),
            'end_time' => now()->addHours(3),
        ]);

        // Driver should not be available during the trip time
        $this->assertFalse($driver->isAvailable(
            now()->addHours(1)->toDateTime(),
            now()->addHours(2)->toDateTime()
        ));

        // Driver should be available before the trip
        $this->assertTrue($driver->isAvailable(
            now()->subHour()->toDateTime(),
            now()->subMinutes(30)->toDateTime()
        ));

        // Driver should be available after the trip
        $this->assertTrue($driver->isAvailable(
            now()->addHours(4)->toDateTime(),
            now()->addHours(5)->toDateTime()
        ));
    }

    /** @test */
    public function vehicle_isAvailable_method_works_correctly()
    {
        // Create test data
        $company = Company::factory()->create();
        $driver = Driver::factory()->create(['company_id' => $company->id]);
        $vehicle = Vehicle::factory()->active()->create(['company_id' => $company->id]);

        // Create a trip for the vehicle
        $trip = Trip::factory()->create([
            'company_id' => $company->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'start_time' => now()->addHour(),
            'end_time' => now()->addHours(3),
        ]);

        // Vehicle should not be available during the trip time
        $this->assertFalse($vehicle->isAvailable(
            now()->addHours(1)->toDateTime(),
            now()->addHours(2)->toDateTime()
        ));

        // Vehicle should be available before the trip
        $this->assertTrue($vehicle->isAvailable(
            now()->subHour()->toDateTime(),
            now()->subMinutes(30)->toDateTime()
        ));

        // Vehicle should be available after the trip
        $this->assertTrue($vehicle->isAvailable(
            now()->addHours(4)->toDateTime(),
            now()->addHours(5)->toDateTime()
        ));

        // Test vehicle status affects availability
        $vehicle->status = Vehicle::STATUS_MAINTENANCE;
        $vehicle->save();

        // Vehicle should not be available even with no trips scheduled
        $this->assertFalse($vehicle->isAvailable(
            now()->addHours(10)->toDateTime(),
            now()->addHours(11)->toDateTime()
        ));
    }
}
