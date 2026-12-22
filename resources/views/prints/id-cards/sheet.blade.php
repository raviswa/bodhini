<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>ID cards</title>
    @include('prints.id-cards.partials.fonts')
    <style>
        @page { margin: 0; }
        html, body {
            margin: 0;
            padding: 0;
            font-family: 'Noto Sans', 'Noto Sans Tamil', sans-serif;
            font-size: 8pt;
            line-height: 1.15;
            background: #ffffff;
        }
    </style>
</head>
<body>
@foreach ($faces as $face)
    <div style="page-break-after: always;">
        @include('prints.id-cards.face', ['face' => $face])
    </div>
    @if ($loop->last)
        @include('prints.id-cards.back', ['face' => $face])
    @else
        <div style="page-break-after: always;">
            @include('prints.id-cards.back', ['face' => $face])
        </div>
    @endif
@endforeach
</body>
</html>
