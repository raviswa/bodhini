<?php

namespace Database\Factories;

use App\Enums\WhatsappConnectionState;
use App\Models\Organization;
use App\Models\WhatsappConnection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsappConnection>
 */
class WhatsappConnectionFactory extends Factory
{
    protected $model = WhatsappConnection::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'state' => WhatsappConnectionState::NotStarted,
            'ownership_model' => 'company_owned',
            'phone_numbers' => [],
            'checklist' => [],
            'template_counts' => ['approved' => 0, 'pending' => 0, 'rejected' => 0],
        ];
    }
}
