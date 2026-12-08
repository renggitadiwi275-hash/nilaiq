<article class="card team-card hoverable reveal">
    <div class="photo">
        @if($member->photo_url)
            <img src="{{ $member->photo_url }}" alt="Foto {{ $member->name }}" loading="lazy" width="320" height="320">
        @else
            <span class="ph"><x-icon name="camera"/> Foto belum diunggah</span>
        @endif
    </div>
    <h3>{{ $member->name }}</h3>
    <span class="chip chip-primary nim">NIM {{ $member->nim }}</span>
    @php($duties = $member->responsibilities)
    @if(count($duties) > 1)
        <div class="duties">
            <span class="duties-title">Tanggung jawab utama</span>
            <ul>
                @foreach($duties as $duty)
                    <li><x-icon name="check"/> <span>{{ $duty }}</span></li>
                @endforeach
            </ul>
        </div>
    @else
        <p>{{ $duties[0] ?? '' }}</p>
    @endif
    {{ $slot ?? '' }}
</article>
