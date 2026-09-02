<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->name,
            'email' => $this->faker->unique()->safeEmail,
            'phone' => '01'.$this->faker->numerify('########'),
            'password_hash' => Customer::hashPassword('password'),
            'address' => $this->faker->streetAddress,
            'city' => $this->faker->city,
        ];
    }
}
