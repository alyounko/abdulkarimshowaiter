@extends('layouts.app')

@php
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', 'الدواوين - د. عبد الكريم الشويطر')
@section('meta_description', 'دواوين شعرية من إبداع الدكتور عبد الكريم الشويطر - اقرأ عبر الإنترنت أو نزّل بصيغة PDF.')
@section('canonical', $canonicalBase.'/diwans')
@section('og_title', 'الدواوين - د. عبد الكريم الشويطر')
@section('og_description', 'دواوين شعرية من إبداع الدكتور عبد الكريم الشويطر.')

@push('structured_data')
    @include('partials.structured-data', ['schemas' => $structuredData ?? []])
@endpush

@push('styles')
    @vite(['resources/css/bookshelf.css', 'resources/css/diwans.css'])
@endpush

@section('content')
<section class="diwans-hero py-5">
    <div class="container text-center">
        <h1 class="diwans-title">الدواوين</h1>
        <div class="title-divider mx-auto"><span></span><i class="fas fa-feather-pointed"></i><span></span></div>
        <p class="diwans-lead">دواوين شعرية من إبداع الدكتور عبد الكريم الشويطر</p>
    </div>
</section>

<div class="container my-5">
    <div class="diwans-grid row g-4 justify-content-center">
        @foreach ($diwans as $diwan)
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="diwan-card" style="--delay: {{ $loop->index * 0.1 }}s">
                    <div class="diwan-spine"></div>
                    <div class="diwan-cover-wrap{{ $diwan->isLandscapeCover ? ' cover-landscape' : '' }}">
                        <span class="cover-ornament cover-ornament-top"></span>
                        <span class="cover-ornament cover-ornament-bottom"></span>
                        <picture>
                            <source srcset="{{ $diwan->coverWebpPath }}" type="image/webp">
                            <source srcset="{{ $diwan->coverPath }}" type="{{ $diwan->coverFallbackMimeType() }}">
                            <img src="{{ $diwan->coverPath }}" alt="{{ $diwan->title }}" class="diwan-cover-img" width="{{ $diwan->coverWidth }}" height="{{ $diwan->coverHeight }}" decoding="async"@if ($loop->index >= 3) loading="lazy"@endif>
                        </picture>
                        <div class="diwan-cover-shine"></div>
                    </div>
                    <div class="diwan-info">
                        <h3 class="diwan-title">{{ $diwan->title }}</h3>
                        <div class="diwan-actions">
                            <a href="{{ $diwan->readerPath() }}" class="btn btn-read-online" aria-label="اقرأ {{ $diwan->title }}">
                                <i class="fas fa-book-reader" aria-hidden="true"></i>
                                <span>اقرأ الآن</span>
                            </a>
                            <a href="{{ $diwan->downloadPath() }}" class="btn btn-download" download="{{ $diwan->downloadFilename() }}" data-pdf-download data-download-title="{{ $diwan->title }}" data-download-size="{{ $diwan->formattedPdfSize() ?? '' }}" aria-label="تنزيل {{ $diwan->title }} (PDF)">
                                <i class="fas fa-download" aria-hidden="true"></i>
                                <span>تنزيل</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($diwans === [])
        <div class="text-center py-5">
            <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
            <p class="text-muted fs-5">لا توجد دواوين حالياً</p>
        </div>
    @endif

    @include('partials.contextual-essays', [
        'essays' => $essays,
        'heading' => 'تقديم وقراءة نقدية للدواوين',
    ])

    <div class="text-center mt-5">
        <a href="/" class="btn btn-gold rounded-pill px-4">
            <i class="fas fa-arrow-right ms-2"></i> العودة للرئيسية
        </a>
    </div>
</div>
@endsection
