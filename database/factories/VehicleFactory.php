<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $vehicleMakes = ['Toyota', 'Honda', 'Ford', 'Chevrolet', 'Volkswagen', 'Nissan', 'Mercedes-Benz', 'BMW', 'Audi', 'Hyundai'];
        $vehicleModels = ['Camry', 'Civic', 'F-150', 'Silverado', 'Jetta', 'Altima', 'Sprinter', 'X5', 'Q7', 'Tucson'];

        return [
            'company_id' => Company::factory(),
            'make' => $this->faker->randomElement($vehicleMakes),
            'model' => $this->faker->randomElement($vehicleModels),
            'year' => $this->faker->numberBetween(2015, 2023),
            'license_plate' => $this->faker->unique()->bothify('??-####'),
            'capacity' => $this->faker->numberBetween(4, 50),
            'status' => $this->faker->randomElement([
                Vehicle::STATUS_ACTIVE,
                Vehicle::STATUS_MAINTENANCE,
                Vehicle::STATUS_OUT_OF_SERVICE,
            ]),
            'last_maintenance_date' => function() {
                $date = $this->faker->optional(0.8)->dateTimeBetween('-1 year', 'now');
                return $date ? $date->format('Y-m-d') : null;
            },
        ];
    }

    /**
     * Indicate that the vehicle is active.
     *
     * @return static
     */
    public function active()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => Vehicle::STATUS_ACTIVE,
            ];
        });
    }
}
