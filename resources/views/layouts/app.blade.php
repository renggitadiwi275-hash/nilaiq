<!DOCTYPE html>
<html lang="id" data-theme="{{ $authUser?->theme ?? 'light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ ($authUser?->theme ?? 'light') === 'dark' ? '#0d1d57' : '#ffd3e8' }}">
    <title>@yield('title', 'Dashboard') · NILAIQ</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@500;600;700;800&family=Poppins:wght@600;700;800&display=swap">
    <link rel="stylesheet" href="{{ nq_asset('css/nilaiq.css') }}">
    <script>try{localStorage.setItem('nilaiq-theme', document.documentElement.getAttribute('data-theme'));}catch(e){}</script>
    @stack('head')
</head>
<body data-theme-url="{{ route('theme.update') }}">
    @include('partials.background')

    <div class="nq-app">
        @include('partials.sidebar')

        <div class="nq-main">
            @include('partials.topbar')

            <main class="nq-content page-enter" id="main">
                @yield('content')
            </main>

            <footer class="nq-footer">
                © {{ date('Y') }} NILAIQ — {{ setting('app_tagline', config('app.tagline')) }}
                · <a href="{{ route('about') }}" class="strong">Tentang</a>
                · <a href="{{ route('team') }}" class="strong">Tim Pengembang</a>
            </footer>
        </div>
    </div>
    <div class="sidebar-backdrop" aria-hidden="true"></div>

    @include('partials.loader')
    @include('partials.confirm')
    @include('partials.preview')
    @include('partials.flash')

    <script src="{{ nq_asset('js/nilaiq.js') }}"></script>
    @stack('scripts')
</body>
</html>
