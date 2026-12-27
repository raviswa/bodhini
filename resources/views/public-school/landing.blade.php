@extends('public-school.layout')

@section('title', $school->name.' forms')
@section('lead', 'Enter the mobile number the school knows, so we can open the right form.')

@section('content')
    <form method="POST" action="{{ route('public-school.identify', $school->public_id) }}" class="space-y-4">
        @csrf
        <input type="text" name="website" value="" class="hidden" tabindex="-1" autocomplete="off">

        <div>
            <label for="phone" class="mb-1 block text-sm font-medium">Mobile number</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required
                class="w-full rounded-lg border px-3 py-2" {{ field_error_bindings('phone') }}>
            <x-field-error name="phone" />
        </div>

        <button type="submit" class="w-full rounded-lg bg-foreground px-4 py-2 font-semibold text-background">
            Continue
        </button>
    </form>
@endsection
