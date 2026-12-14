<?php

namespace Database\Factories;

use App\Enums\ScannerDeviceStatus;
use App\Models\Organization;
use App\Models\ScannerDevice;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ScannerDevice>
 */
class ScannerDeviceFactory extends Factory
{
    protected $model = ScannerDevice::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $school = School::query()->first() ?? School::factory()->create();
        $user = User::factory()->create();

        return [
            'organization_id' => $school->organization_id ?? Organization::factory(),
            'school_id' => $school->id,
            'name' => 'Test scanner',
            'device_uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'api_token_hash' => hash('sha256', 'test-scanner-token'),
            'status' => ScannerDeviceStatus::Active,
            'registered_by' => $user->id,
            'platform' => 'android',
            'app_version' => '1.0.0',
        ];
    }
}
