@extends('layouts.app')

@php
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', 'الكتب - د. عبد الكريم الشويطر')
@section('meta_description', 'مجموعة من المؤلفات والكتب من إبداع الدكتور عبد الكريم الشويطر - اقرأ عبر الإنترنت أو نزّل بصيغة PDF.')
@section('canonical', $canonicalBase.'/books')
@section('og_title', 'الكتب - د. عبد الكريم الشويطر')
@section('og_description', 'مجموعة من المؤلفات والكتب من إبداع الدكتور عبد الكريم الشويطر.')

@push('structured_data')
    @include('partials.structured-data', ['schemas' => $structuredData ?? []])
@endpush

@push('styles')
    @vite(['resources/css/bookshelf.css', 'resources/css/books.css'])
@endpush

@section('content')
<section class="books-hero py-5">
    <div class="container text-center">
        <h1 class="books-title">الكتب</h1>
        <div class="title-divider mx-auto"><span></span><i class="fas fa-book"></i><span></span></div>
        <p class="books-lead">مجموعة من المؤلفات والكتب من إبداع الدكتور عبد الكريم الشويطر</p>
    </div>
</section>

<div class="container my-5">
    <div class="books-grid row g-4 justify-content-center">
        @foreach ($books as $book)
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="book-card" style="--delay: {{ $loop->index * 0.1 }}s">
                    <div class="book-spine"></div>
                    <div class="book-cover-wrap{{ $book->isLandscapeCover ? ' cover-landscape' : '' }}">
                        <span class="cover-ornament cover-ornament-top"></span>
                        <span class="cover-ornament cover-ornament-bottom"></span>
                        <picture>
                            <source srcset="{{ $book->coverWebpPath }}" type="image/webp">
                            <source srcset="{{ $book->coverPath }}" type="{{ $book->coverFallbackMimeType() }}">
                            <img src="{{ $book->coverPath }}" alt="{{ $book->title }}" class="book-cover-img" width="{{ $book->coverWidth }}" height="{{ $book->coverHeight }}" decoding="async"@if ($loop->index >= 3) loading="lazy"@endif>
                        </picture>
                        <div class="book-cover-shine"></div>
                    </div>
                    <div class="book-info">
                        <h3 class="book-title">{{ $book->title }}</h3>
                        <div class="book-actions">
                            <a href="{{ $book->readerPath() }}" class="btn btn-read-online" aria-label="اقرأ {{ $book->title }}">
                                <i class="fas fa-book-reader" aria-hidden="true"></i>
                                <span>اقرأ الآن</span>
                            </a>
                            <a href="{{ $book->downloadPath() }}" class="btn btn-download" download="{{ $book->downloadFilename() }}" data-pdf-download data-download-title="{{ $book->title }}" data-download-size="{{ $book->formattedPdfSize() ?? '' }}" aria-label="تنزيل {{ $book->title }} (PDF)">
                                <i class="fas fa-download" aria-hidden="true"></i>
                                <span>تنزيل</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($books === [])
        <div class="text-center py-5">
            <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
            <p class="text-muted fs-5">لا توجد كتب حالياً</p>
        </div>
    @endif

    <div class="text-center mt-5">
        <a href="/" class="btn btn-gold rounded-pill px-4">
            <i class="fas fa-arrow-right ms-2"></i> العودة للرئيسية
        </a>
    </div>
</div>
@endsection
