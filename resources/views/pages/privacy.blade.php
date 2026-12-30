@extends('layouts.app')

@php
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', $policy->title.' - د. عبد الكريم الشويطر')
@section('meta_description', $policy->title.' - '.$policy->subtitle)
@section('canonical', $canonicalBase.'/privacy')
@section('og_title', $policy->title.' - د. عبد الكريم الشويطر')
@section('og_description', $policy->subtitle.' - '.$policy->description)

@push('styles')
    @vite(['resources/css/privacy.css'])
@endpush

@push('scripts')
    @vite(['resources/js/privacy.js'])
@endpush

@section('content')
<section class="privacy-hero py-5">
    <div class="container text-center">
        <div class="title-divider mx-auto mb-3"><span></span><i class="fas fa-shield-halved"></i><span></span></div>
        <h1 class="privacy-title brand-font display-4">{{ $policy->title }}</h1>
        <p class="privacy-subtitle mt-3 fs-5">{{ $policy->subtitle }}</p>
        <p class="text-muted mt-2">{{ $policy->description }}</p>
    </div>
</section>

<section class="privacy-body py-5">
    <div class="container">
        <div class="privacy-panel shadow-sm rounded-4 p-4 p-lg-5">
            <div class="privacy-content">
                {!! $policy->bodyHtml !!}
            </div>
        </div>
        <div class="text-center mt-4">
            <a href="/" class="btn btn-gold rounded-pill px-4">
                <i class="fas fa-arrow-right ms-2"></i> العودة للرئيسية
            </a>
        </div>
    </div>
</section>
@endsection
