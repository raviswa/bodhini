<?php

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->company();
        $code = $this->faker->unique()->bothify('ORG-#####');

        return [
            'name' => $name,
            'code' => $code,
            'slug' => Str::slug($code).'-'.$this->faker->unique()->numerify('###'),
            'address' => $this->faker->address(),
            'email' => $this->faker->companyEmail(),
            'phone' => $this->faker->phoneNumber(),
            // Leave app_branding unset so Organization::creating builds defaults
            // from the final name after factory state overrides.
            'subscription_status' => SubscriptionStatus::Active,
            'timezone' => 'Asia/Kolkata',
        ];
    }
}
