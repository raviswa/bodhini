<?php

namespace Database\Factories;

use App\Enums\WhatsappTemplateBindingStatus;
use App\Enums\WhatsappTemplateCategory;
use App\Models\TenantWhatsappChannel;
use App\Models\WhatsappTemplateBinding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsappTemplateBinding>
 */
class WhatsappTemplateBindingFactory extends Factory
{
    protected $model = WhatsappTemplateBinding::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_whatsapp_channel_id' => TenantWhatsappChannel::factory()->connected(),
            'system_slug' => 'fee_due_reminder',
            'language' => 'en',
            'template_name' => 'custom_fee_due',
            'status' => WhatsappTemplateBindingStatus::Approved,
            'category' => WhatsappTemplateCategory::Utility,
            'variables_schema_version' => 1,
        ];
    }
}
