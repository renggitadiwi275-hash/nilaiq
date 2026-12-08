{{-- Pilihan kelas (checkbox chip), dikelompokkan per tingkat X / XI / XII --}}
@forelse($classrooms->groupBy('level_label') as $level => $items)
    <div class="pick-group">
        <span class="pick-label">Kelas {{ $level }}</span>
        <div class="pick-grid">
            @foreach($items as $classroom)
                <label class="pick">
                    <input type="checkbox" name="{{ $name ?? 'classrooms[]' }}" value="{{ $classroom->id }}" @checked(in_array($classroom->id, $selected ?? [], true))>
                    <span><x-icon name="check"/> {{ $classroom->name }}</span>
                </label>
            @endforeach
        </div>
    </div>
@empty
    <p class="muted">Belum ada kelas pada tahun ajaran aktif. Hubungi admin sekolah.</p>
@endforelse
