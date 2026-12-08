@extends('layouts.guest')
@section('title', $code ?? 'Error')

@section('content')
<div class="error-shell">
    <div class="card page-enter" style="max-width:520px;padding:36px 30px">
        <x-logo class="mb-2" style="justify-content:center"/>
        <div class="error-code">{{ $code }}</div>
        <h1 style="font-size:24px;margin-top:6px">{{ $title }}</h1>
        <p class="muted mt-1" style="font-weight:600">{{ $message }}</p>
        <div class="form-actions" style="justify-content:center">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn btn-ghost"><x-icon name="arrow-left"/> Kembali</a>
            <a href="{{ url('/dashboard') }}" class="btn btn-primary"><x-icon name="home"/> Ke Dashboard</a>
        </div>
    </div>
</div>
@endsection
