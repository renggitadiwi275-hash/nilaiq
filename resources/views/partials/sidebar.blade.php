<aside class="nq-sidebar" id="sidebar" aria-label="Navigasi utama">
    <a href="{{ route('dashboard') }}" class="nq-brand" aria-label="Beranda NILAIQ"><x-logo/></a>

    <a href="{{ route('profile.edit') }}" class="nq-usercard" title="Profil saya">
        <x-avatar :user="$authUser" :size="56"/>
        <div class="meta">
            <strong>{{ $authUser->name }}</strong>
            <span>{{ $authUser->subtitle }}</span>
        </div>
    </a>

    @if($authUser->isHomeroom())
        @php($mode = \App\Support\Navigation::teacherMode($authUser))
        <div class="mode-switch" role="tablist" aria-label="Pilih mode">
            <a href="{{ route('guru.dashboard') }}" role="tab" aria-selected="{{ $mode === 'guru' ? 'true' : 'false' }}" class="{{ $mode === 'guru' ? 'is-on' : '' }}" data-tip="Mode Guru"><x-icon name="book"/><span>Guru</span></a>
            <a href="{{ route('wali.dashboard') }}" role="tab" aria-selected="{{ $mode === 'wali' ? 'true' : 'false' }}" class="{{ $mode === 'wali' ? 'is-on' : '' }}" data-tip="Mode Wali Kelas"><x-icon name="users"/><span>Wali Kelas</span></a>
        </div>
    @endif

    <nav class="nq-nav">
        @foreach($navGroups as $group)
            @if($group['title'])
                <div class="nq-nav-title">{{ $group['title'] }}</div>
            @endif
            @foreach($group['items'] as $item)
                @php($isActive = request()->routeIs(...explode('|', $item['active'])))
                <a href="{{ route($item['route']) }}" class="nq-nav-item {{ $isActive ? 'is-active' : '' }}" data-tip="{{ $item['label'] }}" @if($isActive) aria-current="page" @endif>
                    <x-icon :name="$item['icon']"/>
                    <span>{{ $item['label'] }}</span>
                    @if(! empty($item['badge']))<b class="nav-badge" aria-label="{{ $item['badge'] }} menunggu">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</b>@endif
                </a>
            @endforeach
        @endforeach
    </nav>

    <div class="nq-side-art" aria-hidden="true">
        <img class="art-light-only" src="{{ asset('images/illustrations/side-light.webp') }}" alt="">
        <img class="art-dark-only" src="{{ asset('images/illustrations/side-dark.webp') }}" alt="">
    </div>

    <form method="POST" action="{{ route('logout') }}" class="nq-logout">
        @csrf
        <button type="submit" class="nq-nav-item" data-tip="Keluar"><x-icon name="logout"/><span>Keluar</span></button>
    </form>
</aside>
