@extends('layouts.app')
@section('title', 'Pratinjau Rapor')
@section('page-title', 'Rapor Digital')

@section('content')
<x-page-head title="Pratinjau Rapor Digital" :sub="$student->name.' · '.($semester?->label ?? '')" :crumbs="['Rapor' => $backUrl, 'Pratinjau' => null]">
    <a href="{{ $backUrl }}" class="btn btn-ghost"><x-icon name="arrow-left"/> Kembali</a>
    <a href="{{ $pdfUrl }}" class="btn btn-ghost" data-preview="Rapor {{ $student->name }}" data-no-transition><x-icon name="eye"/> Pratinjau PDF</a>
    <a href="{{ $pdfUrl }}" class="btn btn-primary" data-no-transition><x-icon name="download"/> Unduh PDF</a>
</x-page-head>

<div class="paper reveal">
    @include('shared.report-card-sheet')
</div>
@endsection
