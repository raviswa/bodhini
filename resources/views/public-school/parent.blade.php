@extends('public-school.layout')

@section('title', $school->name.' family forms')
@section('lead', 'These are the family pages this preschool has opened.')

@section('content')
    @if ($forms === [])
        <p class="text-sm text-muted-foreground">This school has not opened family pages yet. Please message the office on WhatsApp.</p>
    @else
        <ul class="space-y-2">
            @foreach ($forms as $form)
                <li>
                    <a href="{{ $form['href'] }}" class="block rounded-lg border px-3 py-2 text-sm">{{ $form['label'] }}</a>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="mt-5 space-y-2">
        <a href="{{ route('parent.app') }}" class="block w-full rounded-lg bg-foreground px-4 py-2 text-center font-semibold text-background">
            Open family forms
        </a>
        <a href="{{ route('login') }}" class="block w-full rounded-lg border px-4 py-2 text-center text-sm">
            Sign in to the parent portal
        </a>
    </div>
@endsection
