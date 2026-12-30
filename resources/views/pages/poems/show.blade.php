@extends('layouts.app')

@php
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', $letter->title.' - د. عبد الكريم الشويطر')
@section('meta_description', $letter->title.' - مختارات من الشعر العربي كما انتقاها د. عبد الكريم الشويطر.')
@section('canonical', $canonicalBase.'/poems/'.$letter->slug)
@section('og_title', $letter->title.' - مختارات من الشعر العربي - د. عبد الكريم الشويطر')
@section('og_description', 'مختارات شعرية عربية تحت '.$letter->title.' كما انتقاها د. عبد الكريم الشويطر.')

@push('structured_data')
    @include('partials.structured-data', ['schemas' => $structuredData ?? []])
@endpush

@section('content')
<div class="standard-hero text-center py-4">
    <div class="container py-3">
        <div class="title-divider mx-auto mb-3"><span></span><i class="fas fa-feather-pointed" aria-hidden="true"></i><span></span></div>
        <h1 class="brand-font display-5 mb-2">{{ $letter->title }}</h1>
    </div>
</div>

<div class="container pt-3 pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="article-content standard-wrapper">
                <div class="content-body" data-page-type="poetry-letter" data-slug="{{ $letter->slug }}">
                    {!! $letter->bodyHtml !!}
                </div>

                <div class="mt-4 text-center">
                    <a href="/poems" class="btn btn-gold rounded-pill px-4 me-2">
                        <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i> العودة إلى المختارات
                    </a>
                    <a href="/" class="btn btn-outline-secondary rounded-pill px-4">الرئيسية</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
