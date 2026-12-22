<?php

namespace App\Services\IdCard;

use App\Enums\IdCardPattern;
use App\Models\AcademicYear;
use App\Models\School;

/**
 * Sample ID card face for the campus template screen.
 *
 * Printed cards use a real child or staff record. The template picker needs
 * the same layout, colours, and pattern without inventing a child's photo.
 */
class IdCardPreviewFace
{
    public function __construct(
        private IdCardDesignCatalog $designs,
    ) {}

    /**
     * @param  array{
     *     design_key: string,
     *     orientation?: string,
     *     pattern?: string,
     *     colours?: array<string, string|null>,
     *     logo_src?: ?string,
     *     show_logo?: bool,
     *     show_blood_group?: bool,
     *     show_admission_number?: bool,
     *     show_role_or_programme?: bool,
     *     show_guardian_details?: bool,
     *     show_academic_year?: bool,
     *     back_phone?: ?string,
     *     back_text?: ?string
     * }  $options
     * @return array<string, mixed>
     */
    public function build(School $school, array $options): array
    {
        $design = $this->designs->get($options['design_key']);
        $colours = $this->colours($design['colours'], $options['colours'] ?? []);
        $orientation = $options['orientation'] ?? $design['orientation']->value;
        $showLogo = $options['show_logo'] ?? true;
        $logoSrc = $showLogo ? ($options['logo_src'] ?? null) : null;
        $backPhone = filled($options['back_phone'] ?? null)
            ? (string) $options['back_phone']
            : (string) ($school->phone ?? '');

        return [
            'design_key' => $design['key'],
            'layout' => $design['layout'],
            'motif' => $design['motif'],
            'orientation' => $orientation,
            'pattern' => $options['pattern'] ?? IdCardPattern::Corners->value,
            'colours' => $colours,
            'school_name' => $school->name,
            'school_logo_data_uri' => $logoSrc,
            'school_address' => $this->schoolAddress($school),
            'school_phone' => $backPhone !== '' ? $backPhone : $school->phone,
            'academic_year' => $this->academicYearLabel(),
            'person_name' => 'Sample child',
            'role_or_programme' => 'Nursery · A',
            'admission_or_staff_number' => 'SAMPLE-001',
            'blood_group' => 'O Positive',
            'mother_name' => 'Sample mother',
            'father_name' => 'Sample father',
            'guardian_phone' => '9000000000',
            'emergency_contact' => '9000000000',
            'emergency_contact_name' => 'Sample mother',
            'card_number' => 'PREVIEW',
            'photo_data_uri' => null,
            'has_photo' => false,
            'qr_data_uri' => null,
            'public_url' => null,
            'back_phone' => $backPhone !== '' ? $backPhone : $school->phone,
            'back_text' => filled($options['back_text'] ?? null)
                ? (string) $options['back_text']
                : 'If found, please return to the campus office.',
            'show_logo' => $showLogo,
            'show_blood_group' => $options['show_blood_group'] ?? true,
            'show_admission_number' => $options['show_admission_number'] ?? true,
            'show_role_or_programme' => $options['show_role_or_programme'] ?? true,
            'show_guardian_details' => $options['show_guardian_details'] ?? true,
            'show_academic_year' => $options['show_academic_year'] ?? true,
            'subject_label' => 'Student',
            'date_of_birth' => '01-01-2022',
            'person_address' => 'Sample address',
            'person_email' => null,
        ];
    }

    /**
     * @param  array{primary: string, secondary: string, accent: string, text: string, background: string}  $defaults
     * @param  array<string, string|null>  $overrides
     * @return array{primary: string, secondary: string, accent: string, text: string, background: string}
     */
    private function colours(array $defaults, array $overrides): array
    {
        $colours = $defaults;

        foreach (['primary', 'secondary', 'accent', 'text', 'background'] as $key) {
            $value = $overrides[$key] ?? null;

            if (is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1) {
                $colours[$key] = strtoupper($value);
            }
        }

        return $colours;
    }

    private function academicYearLabel(): ?string
    {
        $year = current_academic_year();

        if (!$year instanceof AcademicYear) {
            return null;
        }

        $start = $year->starts_on?->format('Y') ?? (string) $year->start_year;
        $end = $year->ends_on?->format('Y') ?? (string) $year->stop_year;

        return $end !== $start ? $start.'-'.$end : $start;
    }

    private function schoolAddress(School $school): string
    {
        $parts = [];
        $address = trim((string) $school->address);

        if ($address !== '') {
            $parts[] = $address;
        }

        foreach ([$school->city, $school->state] as $part) {
            $value = trim((string) $part);

            if ($value === '') {
                continue;
            }

            $haystack = mb_strtolower(implode(', ', $parts));

            if (!str_contains($haystack, mb_strtolower($value))) {
                $parts[] = $value;
            }
        }

        $line = implode(', ', $parts);
        $postalCode = trim((string) $school->postal_code);

        if ($postalCode !== '' && !str_contains($line, $postalCode)) {
            return $line !== '' ? $line.' - '.$postalCode : $postalCode;
        }

        return $line;
    }
}
