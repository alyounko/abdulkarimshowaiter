@extends('layouts.app')

@php
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', 'موقع د.عبد الكريم الشويطر')
@section('canonical', $canonicalBase)
@section('body_class', 'home-page')

@section('content')
    <main class="container py-5 text-center">
        <h1 class="display-4 brand-font fw-bold mb-3">د. عبد الكريم الشويطر</h1>
        <p class="lead text-muted">الأرشيف الأدبي والفني للدكتور عبد الكريم الشويطر</p>
    </main>
@endsection
