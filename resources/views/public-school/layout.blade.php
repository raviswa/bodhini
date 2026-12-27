<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => school_appearance()->value === 'dark']) data-school-theme="{{ school_appearance()->value }}" style="color-scheme: {{ school_appearance()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $school->name)</title>
    <x-partials.theme-script />
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-muted/30 text-foreground">
    <main class="mx-auto flex min-h-screen w-full max-w-lg flex-col gap-6 px-4 py-10">
        <header class="text-center">
            <p class="text-sm font-semibold uppercase tracking-wide text-muted-foreground">{{ config('app.name') }}</p>
            <h1 class="mt-2 text-2xl font-semibold">{{ $school->name }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">@yield('lead')</p>
        </header>

        @if (session('status'))
            <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif

        <section class="rounded-xl border bg-background p-5 shadow-sm">
            @yield('content')
        </section>
    </main>
</body>
</html>
