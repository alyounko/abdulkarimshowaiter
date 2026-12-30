@extends('layouts.app')

@php
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', 'المقالات - د. عبد الكريم الشويطر')
@section('meta_description', 'مجموعة من المقالات الفكرية والأدبية والوطنية بقلم الدكتور عبد الكريم الشويطر.')
@section('canonical', $canonicalBase.'/articles')
@section('og_title', 'المقالات - د. عبد الكريم الشويطر')
@section('og_description', 'مجموعة من المقالات الفكرية والأدبية والوطنية بقلم الدكتور عبد الكريم الشويطر.')

@push('structured_data')
    @include('partials.structured-data', ['schemas' => $structuredData ?? []])
@endpush

@section('content')
<div class="standard-hero text-center py-4">
    <div class="container py-3">
        <div class="title-divider mx-auto mb-3"><span></span><i class="fas fa-book-open"></i><span></span></div>
        <h1 class="brand-font display-5 mb-2">المقالات</h1>
    </div>
</div>

<div class="container pt-3 pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="article-content standard-wrapper">
                <div class="content-body" data-slug="articles">
                    @if ($articles === [])
                        <div class="text-center py-5">
                            <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                            <p class="text-muted fs-5">لا توجد مقالات حالياً</p>
                        </div>
                    @else
                        <div class="articles-grid">
                            @foreach ($articles as $article)
                                <a href="{{ $article->url }}" class="article-card-link">
                                    <div class="article-card-item">
                                        <span class="article-num">{{ sprintf('%02d', $article->sortOrder) }}</span>
                                        <span class="article-card-title">{{ $article->title }}</span>
                                        <i class="fas fa-arrow-left article-card-arrow" aria-hidden="true"></i>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="mt-4 text-center">
                    <a href="/literature" class="btn btn-gold rounded-pill px-4 me-2" id="back-btn">
                        <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i> العودة إلى الأعمال الأدبية
                    </a>
                    <a href="/" class="btn btn-outline-secondary rounded-pill px-4">الرئيسية</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
