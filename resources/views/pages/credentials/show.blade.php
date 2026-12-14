<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $schoolName }} · ID card</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Georgia, "Times New Roman", serif;
            background: linear-gradient(160deg, #F4E6D8 0%, #FFFFFF 45%, #CCFBF1 100%);
            color: #1F2937;
        }
        main {
            max-width: 28rem;
            padding: 2rem 1.5rem;
            text-align: center;
        }
        h1 {
            font-size: 1.75rem;
            margin: 0 0 0.5rem;
            font-weight: 700;
        }
        p {
            margin: 0.35rem 0;
            line-height: 1.45;
        }
        .muted {
            color: #64748B;
            font-size: 0.95rem;
        }
    </style>
</head>
<body>
<main>
    <p class="muted">{{ $schoolName }}</p>
    <h1>{{ $personName }}</h1>
    <p>{{ $credential->subject_type->label() }} · {{ $credential->card_number }}</p>
    <p class="muted">This card is valid. Attendance is recorded with the campus scanner, not this page.</p>
</main>
</body>
</html>
