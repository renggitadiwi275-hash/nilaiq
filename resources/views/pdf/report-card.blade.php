<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor {{ $student->name }}</title>
    <style>
        @page { margin: 26px 30px; }
        body { margin: 0; }
    </style>
</head>
<body>
    @include('shared.report-card-sheet', ['forPdf' => true])
</body>
</html>
