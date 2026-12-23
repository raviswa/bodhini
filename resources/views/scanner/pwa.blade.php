<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => school_appearance()->value === 'dark']) data-school-theme="{{ school_appearance()->value }}" style="color-scheme: {{ school_appearance()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ school_appearance()->value === 'dark' ? '#0f172a' : '#f8fafc' }}">
    <link rel="manifest" href="{{ asset('scanner-manifest.webmanifest') }}">
    <title>Scanner — {{ $campusName }}</title>
    <x-partials.theme-script />
    @vite(['resources/css/scanner-pwa.css', 'resources/js/scanner-pwa.js'])
</head>
<body class="scanner-pwa">
    <main data-scanner-app>
        <header class="flex flex-col gap-1">
            <p class="text-xs uppercase tracking-wide text-slate-400">Bodhini scanner</p>
            <h1 class="text-lg font-semibold">{{ $campusName }}</h1>
        </header>

        <div data-setup-panel class="flex flex-col gap-3 rounded-xl border border-slate-700 bg-slate-900 p-4">
            <p class="text-sm text-slate-300">Paste the device token from <strong>Scanner devices</strong> (shown once when registered).</p>
            <label class="flex flex-col gap-1 text-sm">
                <span class="text-slate-400">Device token</span>
                <input data-token-input type="password" class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2" autocomplete="off">
            </label>
            <button data-save-token type="button" class="rounded-lg bg-sky-600 px-4 py-3 text-sm font-medium">Save &amp; start</button>
        </div>

        <div data-scanner-panel class="hidden flex flex-col gap-3">
            <div class="flex items-center justify-between text-sm text-slate-400">
                <span>Queued: <strong data-queue-count class="text-slate-200">0</strong></span>
                <button data-sync type="button" class="text-sky-400 underline">Sync now</button>
            </div>

            <video data-video playsinline muted></video>

            <div data-result class="hidden text-sm" aria-live="polite"></div>
            <div data-pickup-banner class="alert-banner hidden"></div>

            <div class="flex gap-2">
                <button data-pickup-mode type="button" class="flex-1 rounded-lg border border-slate-600 px-3 py-2 text-sm">Pickup scan</button>
                <button data-clear-pickup type="button" class="rounded-lg border border-slate-600 px-3 py-2 text-sm">Clear pickup</button>
            </div>

            <label class="flex flex-col gap-1 text-sm">
                <span class="text-slate-400">Manual token / URL</span>
                <input data-manual-token type="text" class="rounded-lg border border-slate-600 bg-slate-950 px-3 py-2" placeholder="Paste QR payload">
            </label>
            <button data-manual-submit type="button" class="rounded-lg bg-slate-800 px-4 py-2 text-sm">Submit manual scan</button>

            <p class="text-xs text-slate-500">
                Allergy and medical flags appear after each child scan. Checkout can require a pickup QR when configured.
            </p>
        </div>
    </main>
</body>
</html>