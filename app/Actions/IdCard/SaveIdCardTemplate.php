<?php

namespace App\Actions\IdCard;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\IdCardOrientation;
use App\Enums\IdCardPattern;
use App\Models\IdCardTemplate;
use App\Models\School;
use App\Models\User;
use App\Services\IdCard\IdCardDesignCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Create or update the campus default ID card template.
 */
class SaveIdCardTemplate
{
    public function __construct(
        private IdCardDesignCatalog $designs,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * @param  array{
     *     design_key: string,
     *     name?: string,
     *     colours?: array{primary?: string, secondary?: string, accent?: string, text?: string, background?: string}|null,
     *     orientation?: string,
     *     pattern?: string,
     *     show_logo?: bool,
     *     remove_logo_background?: bool,
     *     show_blood_group?: bool,
     *     show_admission_number?: bool,
     *     show_role_or_programme?: bool,
     *     show_guardian_details?: bool,
     *     show_academic_year?: bool,
     *     back_phone?: ?string,
     *     back_text?: ?string,
     * }  $data
     */
    public function save(School $school, array $data, ?User $actor = null): IdCardTemplate
    {
        $actor ??= auth()->user();
        $design = $this->designs->get($data['design_key']);

        $colours = $data['colours'] ?? null;
        if (is_array($colours)) {
            $colours = $this->validatedColours($colours);
        }

        return DB::transaction(function () use ($school, $data, $design, $colours, $actor): IdCardTemplate {
            $template = IdCardTemplate::query()
                ->where('school_id', $school->id)
                ->where('is_default', true)
                ->first();

            $orientation = isset($data['orientation'])
                ? IdCardOrientation::from($data['orientation'])
                : $design['orientation'];

            $pattern = isset($data['pattern'])
                ? IdCardPattern::from($data['pattern'])
                : ($template instanceof IdCardTemplate ? $template->pattern : IdCardPattern::Corners);

            $payload = [
                'organization_id' => $school->organization_id,
                'school_id' => $school->id,
                'design_key' => $design['key'],
                'orientation' => $orientation,
                'name' => $data['name'] ?? ($template instanceof IdCardTemplate ? $template->name : 'Default card'),
                'is_default' => true,
                'colours' => $colours,
                'pattern' => $pattern,
                'show_logo' => (bool) ($data['show_logo'] ?? ($template instanceof IdCardTemplate ? $template->show_logo : true)),
                'remove_logo_background' => (bool) ($data['remove_logo_background'] ?? ($template instanceof IdCardTemplate ? $template->remove_logo_background : false)),
                'show_blood_group' => (bool) ($data['show_blood_group'] ?? ($template instanceof IdCardTemplate ? $template->show_blood_group : true)),
                'show_admission_number' => (bool) ($data['show_admission_number'] ?? ($template instanceof IdCardTemplate ? $template->show_admission_number : true)),
                'show_role_or_programme' => (bool) ($data['show_role_or_programme'] ?? ($template instanceof IdCardTemplate ? $template->show_role_or_programme : true)),
                'show_guardian_details' => (bool) ($data['show_guardian_details'] ?? ($template instanceof IdCardTemplate ? $template->show_guardian_details : true)),
                'show_academic_year' => (bool) ($data['show_academic_year'] ?? ($template instanceof IdCardTemplate ? $template->show_academic_year : true)),
                'back_phone' => $data['back_phone'] ?? ($template instanceof IdCardTemplate ? $template->back_phone : null),
                'back_text' => $data['back_text'] ?? ($template instanceof IdCardTemplate ? $template->back_text : null),
            ];

            if ($template === null) {
                $template = IdCardTemplate::query()->create($payload);
            } else {
                $template->update($payload);
            }

            IdCardTemplate::query()
                ->where('school_id', $school->id)
                ->whereKeyNot($template->id)
                ->where('is_default', true)
                ->update(['is_default' => false]);

            $this->recordAuditEvent->record(
                AuditAction::IdCardTemplateSaved,
                $template,
                [
                    'design_key' => $template->design_key,
                    'orientation' => $template->orientation->value,
                ],
                $actor,
                $school,
            );

            return $template->refresh();
        });
    }

    /**
     * @param  array{primary?: string, secondary?: string, accent?: string, text?: string, background?: string}  $colours
     * @return array{primary?: string, secondary?: string, accent?: string, text?: string, background?: string}
     */
    private function validatedColours(array $colours): array
    {
        $out = [];

        foreach (['primary', 'secondary', 'accent', 'text', 'background'] as $key) {
            if (!isset($colours[$key]) || $colours[$key] === '') {
                continue;
            }

            $value = strtoupper((string) $colours[$key]);

            if (!preg_match('/^#[0-9A-F]{6}$/', $value)) {
                throw ValidationException::withMessages([
                    "colours.{$key}" => "The {$key} colour must be a hex value like #C45C26.",
                ]);
            }

            $out[$key] = $value;
        }

        return $out;
    }
}
