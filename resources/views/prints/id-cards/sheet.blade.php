<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>ID cards</title>
    <style>
        @page { margin: 0; }
        html, body {
            margin: 0;
            padding: 0;
        }
        .id-card:last-child {
            page-break-after: auto;
        }
    </style>
</head>
<body>
@foreach ($faces as $face)
    @include('prints.id-cards.face', ['face' => $face])
@endforeach
</body>
</html>
