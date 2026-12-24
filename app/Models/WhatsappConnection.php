<?php

namespace App\Models;

use App\Enums\WhatsappConnectionState;
use Database\Factories\WhatsappConnectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Read-only mirror of the Autom8 WhatsApp connection for one organization.
 *
 * @property WhatsappConnectionState $state
 * @property list<array{phone_number_id?: string|null, display_phone_number?: string|null, branch_keys?: list<string>}>|null $phone_numbers
 */
class WhatsappConnection extends Model
{
    /** @use HasFactory<WhatsappConnectionFactory> */
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'state',
        'reason',
        'next_step',
        'path',
        'ownership_model',
        'meta_portfolio_id',
        'messaging_account_id',
        'whatsapp_account_id',
        'autom8_tenant_id',
        'guardian_overlay_enabled',
        'phone_numbers',
        'checklist',
        'template_counts',
        'quality_rating',
        'messaging_limit_tier',
        'business_verification_complete',
        'previous_provider_still_routing',
        'test_send_succeeded',
        'webhook_received',
        'mirrored_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => WhatsappConnectionState::class,
            'phone_numbers' => 'array',
            'checklist' => 'array',
            'template_counts' => 'array',
            'business_verification_complete' => 'boolean',
            'previous_provider_still_routing' => 'boolean',
            'test_send_succeeded' => 'boolean',
            'webhook_received' => 'boolean',
            'guardian_overlay_enabled' => 'boolean',
            'mirrored_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function currentDisplayNumber(): ?string
    {
        if (in_array($this->state, [
            WhatsappConnectionState::NotLinked,
            WhatsappConnectionState::NotStarted,
            WhatsappConnectionState::Disconnected,
        ], true)) {
            return null;
        }

        $phone = $this->phone_numbers[0]['display_phone_number'] ?? null;

        return is_string($phone) && $phone !== '' ? $phone : null;
    }
}
