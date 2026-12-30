@extends('layouts.app')

@php
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', 'مختارات من الشعر العربي - د. عبد الكريم الشويطر')
@section('meta_description', 'مختارات من الشعر العربي كما انتقاها د. عبد الكريم الشويطر، مرتبة أبجدياً حسب الحروف العربية.')
@section('canonical', $canonicalBase.'/poems')
@section('og_title', 'مختارات من الشعر العربي - د. عبد الكريم الشويطر')
@section('og_description', 'مختارات من الشعر العربي كما انتقاها د. عبد الكريم الشويطر.')

@push('structured_data')
    @include('partials.structured-data', ['schemas' => $structuredData ?? []])
@endpush

@section('content')
<div class="poems-hero text-center py-5 mb-4">
    <div class="container py-4">
        <div class="title-divider mx-auto mb-3"><span></span><i class="fas fa-feather-pointed" aria-hidden="true"></i><span></span></div>
        <h1 class="poems-main-title brand-font display-4">مختارات من الشعر العربي</h1>
        <p class="poems-subtitle mt-3 fs-5">مختارات من الشعر العربي كما انتقاها د. عبد الكريم الشويطر</p>
    </div>
</div>

<div class="container my-5">
    <div class="poems-hub-wrapper">
        @if ($letters !== [])
            <div class="row g-3 justify-content-center">
                @foreach ($letters as $letter)
                    <div class="col-6 col-sm-4 col-md-3 col-lg-2">
                        <a href="{{ $letter->url }}" class="letter-card">
                            <span class="letter-number">{{ $loop->iteration }}</span>
                            <span class="letter-name">{{ $letter->letterName }}</span>
                            <i class="fas fa-chevron-left letter-icon" aria-hidden="true"></i>
                        </a>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-5">
                <i class="fas fa-feather-pointed fa-3x text-muted mb-3" aria-hidden="true"></i>
                <p class="text-muted fs-5">لا توجد مختارات شعرية متاحة حالياً</p>
            </div>
        @endif

        @include('partials.contextual-essays', [
            'essays' => $essays,
            'heading' => 'مقدمة المختارات الشعرية',
        ])

        <div class="text-center mt-5">
            <a href="/" class="btn btn-gold rounded-pill px-4">
                <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i> العودة للرئيسية
            </a>
        </div>
    </div>
</div>
@endsection
