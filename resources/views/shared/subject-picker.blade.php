{{-- Pilihan mata pelajaran (checkbox chip), dikelompokkan Umum / Kejuruan / Muatan Lokal --}}
@php($grouped = $subjects->groupBy('group'))
@forelse(collect(\App\Models\Subject::GROUPS)->filter(fn ($label, $key) => $grouped->has($key)) as $group => $label)
    <div class="pick-group">
        <span class="pick-label">{{ $label }}</span>
        <div class="pick-grid">
            @foreach($grouped[$group] as $subject)
                <label class="pick">
                    <input type="checkbox" name="{{ $name ?? 'subjects[]' }}" value="{{ $subject->id }}" @checked(in_array($subject->id, $selected ?? [], true))>
                    <span><x-icon name="check"/> {{ $subject->name }}@if($subject->studyProgram) <small>{{ $subject->studyProgram->code }}</small>@endif</span>
                </label>
            @endforeach
        </div>
    </div>
@empty
    <p class="muted">Belum ada mata pelajaran. Hubungi admin sekolah.</p>
@endforelse
