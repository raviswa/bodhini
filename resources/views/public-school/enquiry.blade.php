@extends('public-school.layout')

@section('title', $school->name.' enquiry')
@section('lead', 'Ask about a class or programme. Enrolled families are sent to the school’s parent forms.')

@section('content')
    <form method="POST" action="{{ route('public-school.enquiry.store', $school->public_id) }}" class="space-y-4">
        @csrf
        <input type="text" name="website" value="" class="hidden" tabindex="-1" autocomplete="off">
        <input type="hidden" name="intent" value="{{ $visit ? 'visit' : 'enquiry' }}">

        <div>
            <label for="contact_name" class="mb-1 block text-sm font-medium">Your name</label>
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
            <input id="child_name" name="child_name" value="{{ old('child_name') }}"
                class="w-full rounded-lg border px-3 py-2" {{ field_error_bindings('child_name') }}>
            <x-field-error name="child_name" />
        </div>

        @if ($classes !== [])
            <div>
                <label for="academic_level_id" class="mb-1 block text-sm font-medium">Class</label>
                <select id="academic_level_id" name="academic_level_id" class="w-full rounded-lg border px-3 py-2" {{ field_error_bindings('academic_level_id') }}>
                    <option value="">Choose a class</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class['id'] }}" @selected((string) old('academic_level_id') === (string) $class['id'])>{{ $class['name'] }}</option>
                    @endforeach
                </select>
                <x-field-error name="academic_level_id" />
            </div>
        @endif

        @if ($programmes !== [])
            <div>
                <label for="program_id" class="mb-1 block text-sm font-medium">Programme</label>
                <select id="program_id" name="program_id" class="w-full rounded-lg border px-3 py-2" {{ field_error_bindings('program_id') }}>
                    <option value="">Choose a programme</option>
                    @foreach ($programmes as $programme)
                        <option value="{{ $programme['id'] }}" @selected((string) old('program_id') === (string) $programme['id'])>{{ $programme['name'] }}</option>
                    @endforeach
                </select>
                <x-field-error name="program_id" />
            </div>
        @endif

        <div>
            <label for="notes" class="mb-1 block text-sm font-medium">Anything else</label>
            <textarea id="notes" name="notes" rows="3" class="w-full rounded-lg border px-3 py-2" {{ field_error_bindings('notes') }}>{{ old('notes') }}</textarea>
            <x-field-error name="notes" />
        </div>

        <button type="submit" class="w-full rounded-lg bg-foreground px-4 py-2 font-semibold text-background">
            {{ $visit ? 'Book a visit' : 'Send enquiry' }}
        </button>
    </form>

    <p class="mt-4 text-center text-sm">
        <a href="{{ route('public-school.admission', $school->public_id) }}" class="underline">Admission application</a>
    </p>
@endsection
