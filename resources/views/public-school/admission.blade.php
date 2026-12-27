@extends('public-school.layout')

@section('title', $school->name.' admission')
@section('lead', 'Apply for a class this school currently runs.')

@section('content')
    <form method="POST" action="{{ route('public-school.admission.store', $school->public_id) }}" class="space-y-4">
        @csrf
        <input type="text" name="website" value="" class="hidden" tabindex="-1" autocomplete="off">

        <div>
            <label for="contact_name" class="mb-1 block text-sm font-medium">Parent name</label>
            <input id="contact_name" name="contact_name" value="{{ old('contact_name') }}" required
                class="w-full rounded-lg border px-3 py-2" {{ field_error_bindings('contact_name') }}>
            <x-field-error name="contact_name" />
        </div>

        <div>
            <label for="contact_phone" class="mb-1 block text-sm font-medium">Mobile number</label>
            <input id="contact_phone" name="contact_phone" type="tel" value="{{ old('contact_phone', $phone) }}" required
                class="w-full rounded-lg border px-3 py-2" {{ field_error_bindings('contact_phone') }}>
            <x-field-error name="contact_phone" />
        </div>

        <div>
            <label for="child_name" class="mb-1 block text-sm font-medium">Child’s name</label>
            <input id="child_name" name="child_name" value="{{ old('child_name') }}" required
                class="w-full rounded-lg border px-3 py-2" {{ field_error_bindings('child_name') }}>
            <x-field-error name="child_name" />
        </div>

        <div>
            <label for="child_date_of_birth" class="mb-1 block text-sm font-medium">Date of birth</label>
            <input id="child_date_of_birth" name="child_date_of_birth" type="date" value="{{ old('child_date_of_birth') }}"
                class="w-full rounded-lg border px-3 py-2" {{ field_error_bindings('child_date_of_birth') }}>
            <x-field-error name="child_date_of_birth" />
        </div>

        <div>
            <label for="academic_level_id" class="mb-1 block text-sm font-medium">Class</label>
            <select id="academic_level_id" name="academic_level_id" required class="w-full rounded-lg border px-3 py-2" {{ field_error_bindings('academic_level_id') }}>
                <option value="">Choose a class</option>
                @foreach ($classes as $class)
                    <option value="{{ $class['id'] }}" @selected((string) old('academic_level_id') === (string) $class['id'])>{{ $class['name'] }}</option>
                @endforeach
            </select>
            <x-field-error name="academic_level_id" />
        </div>

        <div>
            <label for="notes" class="mb-1 block text-sm font-medium">Anything else</label>
            <textarea id="notes" name="notes" rows="3" class="w-full rounded-lg border px-3 py-2" {{ field_error_bindings('notes') }}>{{ old('notes') }}</textarea>
            <x-field-error name="notes" />
        </div>

        <button type="submit" class="w-full rounded-lg bg-foreground px-4 py-2 font-semibold text-background">
            Send application
        </button>
    </form>
@endsection
