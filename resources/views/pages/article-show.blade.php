@extends('layouts.app')

@php
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', $article->title.' - د. عبد الكريم الشويطر')
@section('meta_description', $article->excerpt)
@section('canonical', $canonicalBase.'/articles/'.$article->slug)
@section('og_title', $article->title.' - د. عبد الكريم الشويطر')
@section('og_description', $article->excerpt)
@section('og_type', 'article')

@if ($article->publishedDate !== null)
    @push('og_extra')
        <meta property="article:published_time" content="{{ str_replace('/', '-', $article->publishedDate) }}">
        <meta property="article:author" content="د. عبد الكريم الشويطر">
    @endpush
@endif

@push('structured_data')
    @include('partials.structured-data', ['schemas' => $structuredData ?? []])
@endpush

@section('content')
<div class="standard-hero text-center py-4">
    <div class="container py-3">
        <div class="title-divider mx-auto mb-3"><span></span><i class="fas fa-book-open"></i><span></span></div>
        <h1 class="brand-font display-5 mb-2">{{ $article->title }}</h1>
        @if ($article->publishedDate !== null)
            <span class="article-meta-date small">
                <i class="far fa-calendar-alt ms-1"></i>
                {{ $article->publishedDate }}
            </span>
        @endif
    </div>
</div>

<div class="container pt-3 pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="article-content standard-wrapper">
                <article class="content-body" data-slug="{{ $article->slug }}">
                    {!! $article->bodyHtml !!}

                    @if (! $article->hasEmbeddedAuthorBlock() && $article->authorSignatureLines() !== [])
                        <div class="article-author">
                            @foreach ($article->authorSignatureLines() as $line)
                                <p class="text-center"><strong>{{ $line }}</strong></p>
                            @endforeach
                        </div>
                    @endif
                </article>

                <div class="mt-4 text-center">
                    <a href="/articles" class="btn btn-gold rounded-pill px-4 me-2" id="back-btn">
                        <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i> العودة إلى المقالات
                    </a>
                    <a href="/" class="btn btn-outline-secondary rounded-pill px-4">الرئيسية</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
