<!DOCTYPE html>
<html lang="en" @class(['dark' => school_appearance()->value === 'dark']) data-school-theme="{{ school_appearance()->value }}" style="color-scheme: {{ school_appearance()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <x-partials.theme-script />
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; background: #f6f7f9; color: #111; }
        main { max-width: 28rem; margin: 4rem auto; padding: 1.5rem; background: #fff; border-radius: 0.75rem; border: 1px solid #e5e7eb; }
        h1 { font-size: 1.25rem; margin: 0 0 0.5rem; }
        p { color: #555; margin: 0; }
        html.dark body { background: #09090b; color: #fafafa; }
        html.dark main { background: #18181b; border-color: #3f3f46; }
        html.dark p { color: #a1a1aa; }
    </style>
</head>
<body>
<main>
    <h1>{{ $title }}</h1>
    <p>{{ $message }}</p>
</main>
</body>
</html>
