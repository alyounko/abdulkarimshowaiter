@extends('layouts.app')

@php
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', 'المقابلات المرئية - د. عبد الكريم الشويطر')
@section('meta_description', 'أجرى د. عبد الكريم الشويطر عدداً من المقابلات المرئية واللقاءات التلفزيونية.')
@section('canonical', $canonicalBase.'/interviews')
@section('og_title', 'المقابلات المرئية - د. عبد الكريم الشويطر')
@section('og_description', 'أجرى د. عبد الكريم الشويطر عدداً من المقابلات المرئية واللقاءات التلفزيونية.')

@push('head')
    <link rel="dns-prefetch" href="https://img.youtube.com">
@endpush

@push('structured_data')
    @include('partials.structured-data', ['schemas' => $structuredData ?? []])
@endpush

@push('styles')
    @vite(['resources/css/interviews.css'])
@endpush

@push('scripts')
    @vite(['resources/js/interviews.js'])
@endpush

@section('content')
<div class="interviews-wrapper">

    <!-- Page Header -->
    <div class="interviews-header text-center">
        <div class="container py-5">
            <h1 class="interviews-title">المقابلات المرئية</h1>
            <div class="title-divider"><span></span><i class="fas fa-video"></i><span></span></div>
            <p class="interviews-subtitle">
                أجرى د. عبد الكريم الشويطر عدداً من المقابلات المرئية أبرزها
            </p>
        </div>
    </div>

    <!-- Video Grid -->
    <div class="container py-5">
        @if ($interviews !== [])
            <div class="row g-4">
                @foreach ($interviews as $interview)
                    @php
                        $isOdd = ($loop->index % 2 === 0);
                        $hasStartOffset = $interview->startSeconds !== null && $interview->startSeconds > 0;
                    @endphp
                    <div class="col-12">
                        <div class="interview-card{{ $isOdd ? '' : ' interview-card--alt' }}">
                            <div class="row g-0 align-items-center">

                                <!-- Thumbnail / Embed -->
                                <div class="col-12 col-md-5 {{ $isOdd ? 'order-md-2' : 'order-md-1' }}">
                                    <div class="interview-thumb" data-video-id="{{ $interview->youtubeId }}"@if ($hasStartOffset) data-start-seconds="{{ $interview->startSeconds }}"@endif>
                                        <img src="{{ $interview->thumbnailUrl() }}"
                                             alt="{{ $interview->title }}"
                                             width="480"
                                             height="270"
                                             class="interview-thumb-img"
                                             decoding="async"@if ($loop->index > 0)
                                             loading="lazy"@endif>
                                        <button type="button" class="play-btn" aria-label="تشغيل الفيديو">
                                            <i class="fas fa-play"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Text -->
                                <div class="col-12 col-md-7 {{ $isOdd ? 'order-md-1' : 'order-md-2' }}">
                                    <div class="interview-info">
                                        <span class="interview-number">{{ str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                        <h2 class="interview-vid-title">{{ $interview->title }}</h2>
                                        <p class="interview-desc">{{ $interview->description }}</p>
                                        <a href="{{ $interview->watchUrl() }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="interview-yt-btn">
                                            <i class="fab fa-youtube me-2"></i> مشاهدة على يوتيوب
                                        </a>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-center text-muted my-5">لا توجد مقابلات مرئية متاحة حالياً.</p>
        @endif

        <div class="text-center mt-5">
            <a href="/" class="btn btn-gold rounded-pill px-4">
                <i class="fas fa-arrow-right ms-2"></i> العودة للرئيسية
            </a>
        </div>
    </div>
</div>

<!-- Lightbox overlay for in-page playback -->
<div id="video-overlay" class="video-overlay" style="display:none;" role="dialog" aria-modal="true" aria-label="مشغل الفيديو">
    <div class="video-overlay-inner">
        <button type="button" class="video-close" id="video-close-btn" aria-label="إغلاق الفيديو"><i class="fas fa-times"></i></button>
        <div class="ratio ratio-16x9">
            <iframe id="video-iframe" src="" title="مشغل فيديو يوتيوب" allowfullscreen frameborder="0"></iframe>
        </div>
    </div>
</div>
@endsection
