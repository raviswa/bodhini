<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => school_appearance()->value === 'dark']) data-school-theme="{{ school_appearance()->value }}" style="color-scheme: {{ school_appearance()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ school_appearance()->value === 'dark' ? '#0f172a' : '#f8fafc' }}">
    <link rel="manifest" href="{{ asset('parent-manifest.webmanifest') }}">
    <title>Family — {{ config('app.name') }}</title>
    <x-partials.theme-script />
    @vite(['resources/css/parent-pwa.css', 'resources/js/parent-pwa.js'])
</head>
<body class="parent-pwa">
    <main data-parent-app class="mx-auto flex min-h-dvh max-w-lg flex-col gap-4 p-4">
        <header>
            <p class="text-xs uppercase tracking-wide text-slate-400">Bodhini family</p>
            <h1 class="text-xl font-semibold text-slate-50">Parent app</h1>
        </header>
        <section data-login-panel class="rounded-xl border border-slate-700 bg-slate-900 p-4"></section>
        <section data-children-panel class="hidden rounded-xl border border-slate-700 bg-slate-900 p-4"></section>
        <section data-detail-panel class="hidden rounded-xl border border-slate-700 bg-slate-900 p-4"></section>
    </main>
</body>
</html>