<?php

namespace Database\Factories;

use App\Enums\OperatingEntityStatus;
use App\Enums\SubscriptionPayer;
use App\Models\OperatingEntity;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<OperatingEntity>
 */
class OperatingEntityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->company();

        return [
            'organization_id' => Organization::factory(),
            'name' => $name,
            'code' => 'OE-'.Str::upper(Str::random(6)),
            'timezone' => 'Asia/Kolkata',
            'subscription_payer' => SubscriptionPayer::Brand,
            'status' => OperatingEntityStatus::Active,
        ];
    }
}
