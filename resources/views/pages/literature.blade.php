@extends('layouts.app')

@php
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', 'الأعمال الأدبية - د. عبد الكريم الشويطر')
@section('meta_description', 'مجموعة أعمال الدكتور عبد الكريم الشويطر الأدبية: المقالات، الدواوين، الكتب، ومختارات من الشعر العربي.')
@section('canonical', $canonicalBase.'/literature')
@section('og_title', 'الأعمال الأدبية - د. عبد الكريم الشويطر')
@section('og_description', 'اكتشف أعمال الدكتور عبد الكريم الشويطر الأدبية المصنفة بعناية، من المقالات الإنسانية إلى الدواوين والكتب والمختارات الشعرية.')

@push('structured_data')
    @include('partials.structured-data', ['schemas' => $structuredData ?? []])
@endpush

@push('styles')
    @vite(['resources/css/literature.css'])
@endpush

@push('scripts')
    @vite(['resources/js/literature.js'])
@endpush

@section('content')
<section class="literature-hero py-5">
    <div class="container text-center position-relative">
        <div class="title-divider mx-auto mb-3"><span></span><i class="fas fa-book-open" aria-hidden="true"></i><span></span></div>
        <h1 class="literature-title">مجموعة أعمال د. عبد الكريم الشويطر الأدبية</h1>
        <p class="literature-lead">اكتشف اليوم أعماله الأدبية المصنفة بعناية، من المقالات الإنسانية إلى الدواوين والكتب المختارة.</p>
    </div>
</section>

<div class="container my-5">
    <div class="lit-hub-wrapper">
        <div class="row g-4 justify-content-center">
            @foreach ($sections as $section)
                <div class="col-12 col-sm-6 col-lg-3">
                    <a href="{{ $section['path'] }}" class="hub-card literature-card">
                        <div class="hub-card-img">
                            <picture>
                                <source srcset="{{ $section['webp'] }}" type="image/webp">
                                <source srcset="{{ $section['jpg'] }}" type="image/jpeg">
                                <img src="{{ $section['jpg'] }}" alt="{{ $section['title'] }}" width="600" height="400" class="hub-card-photo" decoding="async">
                            </picture>
                            <div class="hub-card-overlay" aria-hidden="true"></div>
                        </div>
                        <div class="hub-card-body">
                            <h3>{{ $section['title'] }}</h3>
                            <p>{{ $section['description'] }}</p>
                            <span class="hub-card-cta">تصفّح القسم <i class="fas fa-arrow-left ms-1" aria-hidden="true"></i></span>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        @include('partials.contextual-essays', [
            'essays' => $essays,
            'heading' => 'دراسة نقدية مرتبطة بالأعمال الأدبية',
        ])

        <div class="text-center mt-5">
            <a href="/" class="btn btn-gold rounded-pill px-4">
                <i class="fas fa-arrow-right ms-2"></i> العودة للرئيسية
            </a>
        </div>
    </div>
</div>
@endsection
