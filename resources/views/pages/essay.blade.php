@extends('layouts.app')

@section('title', $essay->title.' - د.عبد الكريم الشويطر')
@section('meta_description', $essay->excerpt)
@section('canonical', url($essay->url()))
@section('og_title', $essay->title.' - د. عبد الكريم الشويطر')
@section('og_description', $essay->excerpt)
@section('og_type', 'article')

@section('content')
<div class="standard-hero text-center py-4">
    <div class="container py-3 position-relative">
        <nav class="essay-breadcrumb" aria-label="مسار التنقل">
            <ol class="breadcrumb justify-content-center mb-3">
                <li class="breadcrumb-item"><a href="/">الرئيسية</a></li>
                <li class="breadcrumb-item"><a href="{{ $essay->hubPath() }}">{{ $essay->hubLabel() }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $essay->title }}</li>
            </ol>
        </nav>
        <div class="title-divider mx-auto mb-3"><span></span><i class="fas fa-book-open"></i><span></span></div>
        <h1 class="brand-font display-5 mb-2">{{ $essay->title }}</h1>
        @if ($essay->publishedDate !== null)
            <span class="standard-hero-date small">
                <i class="far fa-calendar-alt ms-1" aria-hidden="true"></i>
                {{ $essay->publishedDate }}
            </span>
        @endif
    </div>
</div>

<div class="container pt-4 pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <article class="article-content standard-wrapper">
                <div class="content-body" data-slug="{{ $essay->slug }}">
                    {!! $essay->bodyHtml !!}
                </div>

                <div class="mt-4 pt-3 border-top d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ $essay->hubPath() }}" class="btn btn-gold rounded-pill px-4">
                        <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i> العودة إلى {{ $essay->hubLabel() }}
                    </a>
                    <a href="/" class="btn btn-outline-secondary rounded-pill px-4">الرئيسية</a>
                </div>
            </article>
        </div>
    </div>
</div>
@endsection
