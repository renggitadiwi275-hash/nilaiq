<header class="nq-topbar">
    <button type="button" class="icon-btn" data-toggle-sidebar aria-label="Buka atau tutup menu"><x-icon name="menu"/></button>
    <div class="page-title hide-sm">@yield('page-title')</div>

    <div class="nq-top-actions">
        @if($activeSemester)
            <span class="chip chip-primary hide-sm" title="Semester aktif"><x-icon name="calendar"/> {{ $activeSemester->label }}</span>
        @endif

        <div class="dropdown" data-dropdown>
            <button type="button" class="icon-btn {{ $unreadCount ? 'has-unread' : '' }}" data-dropdown-toggle aria-label="Notifikasi ({{ $unreadCount }} belum dibaca)" aria-expanded="false">
                <x-icon name="bell"/>
                @if($unreadCount)
                    <span class="bell-badge">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                @endif
            </button>
            <div class="dropdown-menu" role="menu">
                <div class="dd-head">
                    <strong>Notifikasi</strong>
                    @if($unreadCount)
                        <form method="POST" action="{{ route('notifications.read-all') }}">
                            @csrf
                            <button class="btn btn-soft btn-sm" type="submit">Tandai dibaca</button>
                        </form>
                    @endif
                </div>
                <div class="dd-list">
                    @forelse($latestNotifications as $note)
                        <a href="{{ route('notifications.open', $note) }}" class="dd-item {{ $note->read_at ? '' : 'unread' }}">
                            <span class="ic"><x-icon :name="$note->icon"/></span>
                            <div class="grow">
                                <strong>{{ $note->title }}</strong>
                                <p>{{ $note->message }}</p>
                                <time datetime="{{ $note->created_at->toIso8601String() }}">{{ $note->created_at->diffForHumans() }}</time>
                            </div>
                        </a>
                    @empty
                        <div class="dd-empty">Belum ada notifikasi. Semua beres! ✨</div>
                    @endforelse
                </div>
                <a href="{{ route('notifications.index') }}" class="dd-foot">Lihat semua notifikasi</a>
            </div>
        </div>

        @include('partials.theme-toggle')
    </div>
</header>
