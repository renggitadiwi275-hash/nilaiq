<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffd3e8">
    <title>@yield('title', 'NILAIQ') · NILAIQ</title>
    <meta name="description" content="NILAIQ — Sistem Informasi Penilaian Hasil Belajar SMK. Beyond Grades, Towards Growth.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script>
        // Terapkan tema tersimpan sebelum halaman digambar (mencegah kedipan).
        (function () { try { var t = localStorage.getItem('nilaiq-theme'); if (t === 'dark' || t === 'light') document.documentElement.setAttribute('data-theme', t); } catch (e) {} })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@500;600;700;800&family=Poppins:wght@600;700;800&display=swap">
    <link rel="stylesheet" href="{{ nq_asset('css/nilaiq.css') }}">
</head>
<body data-theme-url="">
    @include('partials.background')

    @yield('content')

    @include('partials.loader')
    @include('partials.flash')
    <script src="{{ nq_asset('js/nilaiq.js') }}"></script>
    @stack('scripts')
</body>
</html>
