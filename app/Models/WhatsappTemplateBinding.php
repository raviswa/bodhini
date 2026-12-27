<?php

namespace App\Models;

use App\Enums\WhatsappTemplateBindingStatus;
use App\Enums\WhatsappTemplateCategory;
use Database\Factories\WhatsappTemplateBindingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property WhatsappTemplateBindingStatus $status
 * @property WhatsappTemplateCategory $category
 * @property string|null $template_name
 */
class WhatsappTemplateBinding extends Model
{
    /** @use HasFactory<WhatsappTemplateBindingFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_whatsapp_channel_id',
        'system_slug',
        'language',
        'template_name',
        'status',
        'category',
        'variables_schema_version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WhatsappTemplateBindingStatus::class,
            'category' => WhatsappTemplateCategory::class,
            'variables_schema_version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<TenantWhatsappChannel, $this>
     */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(TenantWhatsappChannel::class, 'tenant_whatsapp_channel_id');
    }
}
