<?php

namespace App\Services\Autom8;

use App\Enums\WhatsappTemplateCategory;
use App\Models\TenantWhatsappChannel;
use App\Models\WhatsappTemplateBinding;

/**
 * Picks the template slug Autom8 should use and records fallback warnings.
 */
class Autom8TemplateSendResolver
{
    public function __construct(private Autom8EventSlugRegistry $slugRegistry) {}

    /**
     * @return array{
     *     template_slug: string,
     *     category_intent: 'utility'|'marketing',
     *     warnings: list<string>,
     * }
     */
    public function resolve(
        TenantWhatsappChannel $channel,
        string $slug,
        string $language,
        string $requestedIntent,
    ): array {
        if (!in_array($requestedIntent, ['utility', 'marketing'], true)) {
            throw new \InvalidArgumentException('Invalid category intent: '.$requestedIntent);
        }
        $definition = $this->slugRegistry->definition($slug);
        $categoryIntent = $requestedIntent !== 'marketing' ? $definition['category_intent'] : $requestedIntent;

        $binding = WhatsappTemplateBinding::query()
            ->where('tenant_whatsapp_channel_id', $channel->id)
            ->where('system_slug', $slug)
            ->where('language', $language)
            ->first();

        $warnings = [];
        $templateSlug = $slug;
        $fallbackSlug = (string) config('autom8.default_utility_fallback_slug', 'test_message');

        if ($requestedIntent === 'marketing') {
            if (
                $binding === null
                || !$binding->status->canBindUtilitySend()
                || $binding->category !== WhatsappTemplateCategory::Marketing
            ) {
                $warnings[] = $binding === null
                    ? 'marketing_template_unbound'
                    : "template_binding_{$binding->status->value}";
            } else {
                $templateSlug = filled($binding->template_name) ? (string) $binding->template_name : $slug;
            }

            return [
                'template_slug' => $templateSlug,
                'category_intent' => 'marketing',
                'warnings' => $warnings,
            ];
        }

        if ($binding !== null && !$binding->status->canBindUtilitySend()) {
            $warnings[] = "template_binding_{$binding->status->value}";
            $templateSlug = $fallbackSlug;
            $categoryIntent = 'utility';
        } elseif (
            $binding !== null
            && $binding->category === WhatsappTemplateCategory::Marketing
        ) {
            $warnings[] = 'template_recategorized_to_marketing';
            $templateSlug = $fallbackSlug;
            $categoryIntent = 'utility';
        } elseif ($binding !== null && filled($binding->template_name)) {
            $templateSlug = (string) $binding->template_name;
        } elseif ($binding === null && $definition['category_intent'] === 'utility') {
            // Default Autom8 pack for the slug — no local binding row required.
        }

        return [
            'template_slug' => $templateSlug,
            'category_intent' => $categoryIntent,
            'warnings' => $warnings,
        ];
    }
}
