<!DOCTYPE html>
<html lang="en" @class(['dark' => school_appearance()->value === 'dark']) data-school-theme="{{ school_appearance()->value }}" style="color-scheme: {{ school_appearance()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invalid ID card</title>
    <x-partials.theme-script />
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Georgia, "Times New Roman", serif;
            background: #F8FAFC;
            color: #1F2937;
        }
        main {
            max-width: 28rem;
            padding: 2rem 1.5rem;
            text-align: center;
        }
        h1 { font-size: 1.5rem; margin: 0 0 0.75rem; }
        p { color: #64748B; line-height: 1.45; }
        html.dark body { background: #09090b; color: #f4f4f5; }
        html.dark p { color: #a1a1aa; }
    </style>
</head>
<body>
<main>
    <h1>This card is not valid</h1>
    <p>It may have been replaced, deactivated, or mistyped. Ask the campus office for help.</p>
</main>
</body>
</html>
