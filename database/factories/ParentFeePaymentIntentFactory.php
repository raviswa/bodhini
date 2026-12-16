<?php

namespace Database\Factories;

use App\Enums\ParentFeePaymentIntentStatus;
use App\Models\ParentFeePaymentIntent;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ParentFeePaymentIntent>
 */
class ParentFeePaymentIntentFactory extends Factory
{
    protected $model = ParentFeePaymentIntent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $enrollment = StudentRecord::factory()->create();

        return [
            'public_id' => (string) Str::ulid(),
            'school_id' => $enrollment->school_id,
            'student_record_id' => $enrollment->id,
            'guardian_user_id' => User::factory(),
            'amount_paise' => 150000,
            'currency' => 'INR',
            'provider' => 'razorpay',
            'provider_order_id' => 'order_stub_'.Str::lower(Str::random(12)),
            'status' => ParentFeePaymentIntentStatus::Created,
            'confirmed_receipt_id' => null,
            'expires_at' => now()->addMinutes(30),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'status' => ParentFeePaymentIntentStatus::Expired,
            'expires_at' => now()->subMinute(),
        ]);
    }
}
