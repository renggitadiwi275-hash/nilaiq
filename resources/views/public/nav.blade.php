<nav class="public-nav">
    <a href="{{ route('login') }}"><x-logo/></a>
    <div class="links">
        <a href="{{ route('about') }}" class="btn btn-sm {{ request()->routeIs('about') ? 'btn-soft' : 'btn-ghost' }}"><x-icon name="info"/> Tentang</a>
        <a href="{{ route('team') }}" class="btn btn-sm {{ request()->routeIs('team') ? 'btn-soft' : 'btn-ghost' }}"><x-icon name="users"/> Tim Pengembang</a>
        @auth
            <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm"><x-icon name="home"/> Dashboard</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary btn-sm"><x-icon name="arrow-right"/> Masuk</a>
        @endauth
        @include('partials.theme-toggle')
    </div>
</nav>
