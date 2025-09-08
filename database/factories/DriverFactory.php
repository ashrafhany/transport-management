<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Driver>
 */
class DriverFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => $this->faker->name(),
            'license_number' => $this->faker->unique()->bothify('DL-#####-#####'),
            'contact_number' => $this->faker->phoneNumber(),
            'email' => $this->faker->email(),
            'date_of_birth' => $this->faker->date('Y-m-d', '-25 years'),
            'license_expiry_date' => $this->faker->dateTimeBetween('+1 month', '+5 years')->format('Y-m-d'),
        ];
    }
}
