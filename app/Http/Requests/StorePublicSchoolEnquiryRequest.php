<?php

namespace App\Http\Requests;

use App\Models\School;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePublicSchoolEnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $school = $this->school();

        return [
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'max:20'],
            'child_name' => ['nullable', 'string', 'max:120'],
            'academic_level_id' => [
                'nullable',
                'integer',
                Rule::exists('academic_levels', 'id')->where('school_id', $school->id),
            ],
            'program_id' => [
                'nullable',
                'integer',
                Rule::exists('programs', 'id')->where('school_id', $school->id)->where('is_active', true),
            ],
            'intent' => ['nullable', 'string', Rule::in(['enquiry', 'visit'])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    public function school(): School
    {
        $school = School::query()->where('public_id', (string) $this->route('schoolPublicId'))->first();

        abort_if($school === null, 404);

        return $school;
    }
}
