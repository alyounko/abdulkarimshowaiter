@extends('layouts.app')

@php
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', $profile->heroTitle.' - د. عبد الكريم الشويطر')
@section('meta_description', $profile->heroSubtitle.' - طبيب وشاعر وفنان تشكيلي يمني.')
@section('canonical', $canonicalBase.'/about')
@section('og_title', $profile->heroTitle.' - د. عبد الكريم الشويطر')
@section('og_description', $profile->heroSubtitle.' - طبيب وشاعر وفنان تشكيلي يمني.')
@section('og_image', $canonicalBase.$profile->portraitFallbackPath)
@section('og_image_type', 'image/png')
@section('og_image_width', '640')
@section('og_image_height', '960')
@section('og_image_alt', $profile->portraitAlt)

@push('structured_data')
    @include('partials.structured-data', ['schemas' => $structuredData ?? []])
@endpush

@push('styles')
    @vite(['resources/css/about.css'])
@endpush

@section('content')
<div class="about-wrapper">
    <!-- About Hero -->
    <div class="about-hero text-center py-5">
        <div class="container py-4">
            <div class="title-divider mx-auto mb-3"><span></span><i class="fas fa-user-pen"></i><span></span></div>
            <h1 class="about-title brand-font display-4">{{ $profile->heroTitle }}</h1>
            <p class="text-muted mt-3 fs-5">{{ $profile->heroSubtitle }}</p>
        </div>
    </div>

    <div class="container py-5">
        <!-- Photo + All Text - Same Level -->
        <div class="row align-items-start mt-4">
            <!-- Photo - Right -->
            <div class="col-lg-6 text-center mb-4 mb-lg-0 order-lg-2">
                <div class="about-photo-wrap">
                    <picture>
                        <source srcset="{{ $profile->portraitWebpPath }}" type="image/webp">
                        <source srcset="{{ $profile->portraitFallbackPath }}" type="image/png">
                        <img src="{{ $profile->portraitFallbackPath }}" alt="{{ $profile->portraitAlt }}" width="640" height="960" class="about-photo shadow-lg" decoding="async">
                    </picture>
                </div>
            </div>

            <!-- All Text - Left -->
            <div class="col-lg-6 order-lg-1">
                <h2 class="about-subtitle">السيرة الذاتية</h2>

                <div class="about-info-list mb-4">
                    <div>
                        <div class="mb-2">
                            <span class="about-info-label">الاسم:</span> {{ $profile->fullName }}
                        </div>
                        <div class="mb-2">
                            <span class="about-info-label">تاريخ الميلاد:</span> {{ $profile->birthDate }}
                        </div>
                        <div class="mb-2">
                            <span class="about-info-label">الحالة الاجتماعية:</span> {{ $profile->socialStatus }}
                        </div>
                    </div>
                </div>

                <hr class="my-4 opacity-25">

                <div class="about-bio">
                    @foreach ($profile->biographyParagraphs as $paragraph)
                        <p class="mb-3">{{ $paragraph }}</p>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="text-center mt-4">
            <a href="/" class="btn btn-gold rounded-pill px-5 py-2">
                <i class="fas fa-arrow-right ms-2"></i> العودة للرئيسية
            </a>
        </div>
    </div>
</div>
@endsection
