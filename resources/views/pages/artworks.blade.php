@extends('layouts.app')

@php
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', 'الأعمال الفنية - د. عبد الكريم الشويطر')
@section('meta_description', 'معرض لوحات فنية تشكيلية من إبداع الطبيب الشاعر الفنان د. عبد الكريم الشويطر.')
@section('canonical', $canonicalBase.'/artworks')
@section('og_title', 'الأعمال الفنية - د. عبد الكريم الشويطر')
@section('og_description', 'لوحات فنية تشكيلية من إبداع الطبيب الشاعر الفنان د. عبد الكريم الشويطر.')
@if ($items !== [])
    @section('og_image', $canonicalBase.$items[0]->imagePath)
    @section('og_image_type', $items[0]->imageMimeType())
    @section('og_image_width', '440')
    @section('og_image_height', '585')
    @section('og_image_alt', $items[0]->label.' - د. عبد الكريم الشويطر')
@endif

@push('structured_data')
    @include('partials.structured-data', ['schemas' => $structuredData ?? []])
@endpush

@push('styles')
    @vite(['resources/css/artworks.css'])
@endpush

@push('scripts')
    @vite(['resources/js/artworks.js'])
@endpush

@section('content')
    @include('partials.gallery-page', [
        'heading' => 'الأعمال الفنية',
        'subtitle' => 'لوحات فنية تشكيلية من إبداع الطبيب الشاعر الفنان د. عبد الكريم الشويطر',
        'iconClass' => 'fas fa-palette',
        'unitLabel' => 'لوحة',
        'items' => $items,
        'essays' => $essays,
        'essaysHeading' => 'قراءات ومقدمات حول التجربة الفنية',
    ])
@endsection
