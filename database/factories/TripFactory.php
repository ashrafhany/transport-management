<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Trip>
 */
class TripFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $company = Company::inRandomOrder()->first() ?? Company::factory()->create();
        $driver = Driver::where('company_id', $company->id)->inRandomOrder()->first() ?? Driver::factory()->create(['company_id' => $company->id]);
        $vehicle = Vehicle::where('company_id', $company->id)->where('status', Vehicle::STATUS_ACTIVE)->inRandomOrder()->first() ?? Vehicle::factory()->active()->create(['company_id' => $company->id]);

        $startTime = $this->faker->dateTimeBetween('-1 month', '+1 month');
        $tripDuration = $this->faker->numberBetween(1, 24); // Trip duration in hours
        $endTime = (clone $startTime)->modify("+{$tripDuration} hours");

        return [
            'company_id' => $company->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'origin' => $this->faker->city(),
            'destination' => $this->faker->city(),
            'status' => $this->faker->randomElement([
                Trip::STATUS_SCHEDULED,
                Trip::STATUS_IN_PROGRESS,
                Trip::STATUS_COMPLETED,
                Trip::STATUS_CANCELLED,
            ]),
            'notes' => $this->faker->optional(0.7)->sentence(),
        ];
    }

    /**
     * Indicate that the trip is scheduled.
     *
     * @return static
     */
    public function scheduled()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => Trip::STATUS_SCHEDULED,
            ];
        });
    }

    /**
     * Indicate that the trip is in progress.
     *
     * @return static
     */
    public function inProgress()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => Trip::STATUS_IN_PROGRESS,
            ];
        });
    }

    /**
     * Indicate that the trip is completed.
     *
     * @return static
     */
    public function completed()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => Trip::STATUS_COMPLETED,
            ];
        });
    }

    /**
     * Set the trip to be in the current time period (happening now).
     *
     * @return static
     */
    public function currentlyActive()
    {
        return $this->state(function (array $attributes) {
            $now = now();
            $startTime = (clone $now)->subHours($this->faker->numberBetween(1, 3));
            $endTime = (clone $now)->addHours($this->faker->numberBetween(1, 3));

            return [
                'start_time' => $startTime,
                'end_time' => $endTime,
                'status' => Trip::STATUS_IN_PROGRESS,
            ];
        });
    }
}
