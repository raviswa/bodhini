<?php

namespace App\Models;

use App\Enums\WhatsappChannelStatus;
use Database\Factories\TenantWhatsappChannelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * One Autom8 partner channel bound to an organization campus or org-default sender.
 */
class TenantWhatsappChannel extends Model
{
    /** @use HasFactory<TenantWhatsappChannelFactory> */
    use HasFactory;

    public const ORG_CAMPUS_KEY = 'org';

    protected $fillable = [
        'webhook_channel_uuid',
        'organization_id',
        'school_id',
        'campus_key',
        'autom8_workspace_id',
        'autom8_channel_id',
        'api_key',
        'api_key_prefix',
        'webhook_secret_primary',
        'webhook_secret_secondary',
        'webhook_secret_primary_version',
        'webhook_secret_secondary_version',
        'webhook_secret_id',
        'waba_id',
        'phone_number_id',
        'display_phone_number',
        'meta_pin',
        'status',
        'quality_rating',
        'messaging_limit_tier',
        'messaging_limit_snapshot',
        'template_statuses',
        'enabled_workflows',
        'marketing_module_enabled',
        'marketing_broadcasts_enabled',
        'utility_templates_enabled',
        'connected_at',
        'disconnected_at',
        'last_usage_synced_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => WhatsappChannelStatus::Disconnected->value,
        'webhook_secret_primary_version' => 1,
        'marketing_module_enabled' => false,
        'marketing_broadcasts_enabled' => false,
        'utility_templates_enabled' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'webhook_channel_uuid' => 'string',
            'status' => WhatsappChannelStatus::class,
            'api_key' => 'encrypted',
            'webhook_secret_primary' => 'encrypted',
            'webhook_secret_secondary' => 'encrypted',
            'meta_pin' => 'encrypted',
            'messaging_limit_snapshot' => 'array',
            'template_statuses' => 'array',
            'enabled_workflows' => 'array',
            'marketing_module_enabled' => 'boolean',
            'marketing_broadcasts_enabled' => 'boolean',
            'utility_templates_enabled' => 'boolean',
            'connected_at' => 'datetime',
            'disconnected_at' => 'datetime',
            'last_usage_synced_at' => 'datetime',
            'webhook_secret_primary_version' => 'integer',
            'webhook_secret_secondary_version' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(static function (self $channel): void {
            if ($channel->webhook_channel_uuid === null) {
                $channel->webhook_channel_uuid = (string) Str::uuid();
            }

            if ($channel->enabled_workflows === null) {
                $channel->enabled_workflows = self::defaultWorkflowMap();
            }
        });
    }

    /**
     * @return array<string, bool>
     */
    public static function defaultWorkflowMap(): array
    {
        $map = [];

        foreach (config('autom8.default_workflow_slugs', []) as $slug) {
            $map[$slug] = true;
        }

        return $map;
    }

    public static function campusKeyForSchool(School $school): string
    {
        return $school->public_id;
    }

    public function isOrgDefault(): bool
    {
        return $this->campus_key === self::ORG_CAMPUS_KEY;
    }

    public function hasCredentials(): bool
    {
        return $this->api_key !== null
            && $this->webhook_secret_primary !== null
            && $this->autom8_channel_id !== null;
    }

    public function canSendMessages(): bool
    {
        return $this->hasCredentials() && $this->status->canSendUtilityMessages();
    }

    public function workflowEnabled(string $slug): bool
    {
        $workflows = $this->enabled_workflows ?? [];

        if (array_key_exists($slug, $workflows)) {
            return (bool) $workflows[$slug];
        }

        return in_array($slug, config('autom8.default_workflow_slugs', []), true);
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return HasMany<Autom8OutboxEvent, $this>
     */
    public function outboxEvents(): HasMany
    {
        return $this->hasMany(Autom8OutboxEvent::class);
    }

    /**
     * @return HasMany<WhatsappTemplateBinding, $this>
     */
    public function templateBindings(): HasMany
    {
        return $this->hasMany(WhatsappTemplateBinding::class);
    }
}
