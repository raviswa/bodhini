@extends('layouts.guest')

@section('title', $organization->name)

@section('body')
    <div class="min-h-screen bg-muted/30 px-4 py-10 sm:px-6">
        <div class="mx-auto w-full max-w-lg">
            <div class="mb-8 text-center">
                <img src="{{ asset(config('app.logo')) }}" alt="{{ config('app.name') }} logo" class="mx-auto mb-4 h-16 w-16 rounded-2xl border bg-background object-cover shadow-lg">
                <p class="text-sm font-semibold uppercase text-muted-foreground">{{ config('app.name') }}</p>
                <h1 class="mt-3 text-3xl font-semibold tracking-tight">{{ $organization->name }}</h1>
            </div>

            <april:card class="border-border/70 bg-card/95 shadow-xl shadow-black/5" header-class="border-0">
                <slot:content class="space-y-6">
                    <div>
                        <p class="text-sm font-medium uppercase text-muted-foreground">{{ $organization->subscription_status->label() }}</p>
                        <p class="mt-2 text-sm text-muted-foreground">{{ $organization->subscription_status->lockMessage() }}</p>
                    </div>

                    @if ($schools->isNotEmpty())
                        <div class="space-y-3">
                            <p class="text-sm font-medium">Continue at another campus</p>
                            @foreach ($schools as $school)
                                <form method="POST" action="{{ route('tenant.locked.continue') }}">
                                    @csrf
                                    <input type="hidden" name="school_id" value="{{ $school->id }}">
                                    <button type="submit" class="w-full rounded-md border border-input bg-background px-4 py-2.5 text-left text-sm font-medium hover:bg-muted/50">
                                        {{ $school->name }}
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-sm font-medium text-muted-foreground underline-offset-4 hover:underline">Sign out</button>
                    </form>
                </slot:content>
            </april:card>
        </div>
    </div>
@endsection
