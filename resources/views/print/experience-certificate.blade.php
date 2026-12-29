<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Experience Certificate - {{ $certificate['employee'] }}</title>
    <style>
        @page { margin: 18mm; }
        body { margin: 0; }
    </style>
    @include('print.experience-certificate-styles')
</head>
<body>
    @include('print.experience-certificate-body')
</body>
</html>
