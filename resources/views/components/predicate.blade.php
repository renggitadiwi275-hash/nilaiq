@props(['value' => null])
<span class="pred {{ $value ? 'pred-'.$value : 'pred-none' }}" title="{{ $value ? \App\Services\GradeService::PREDICATE_LABELS[$value] : 'Belum lengkap' }}">{{ $value ?? '–' }}</span>
