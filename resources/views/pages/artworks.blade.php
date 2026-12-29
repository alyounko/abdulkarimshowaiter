@extends('layouts.app')

@section('title', 'الأعمال الفنية - د.عبد الكريم الشويطر')
@section('meta_description', 'معرض لوحات فنية تشكيلية من إبداع الطبيب الشاعر الفنان د. عبد الكريم الشويطر.')
@section('canonical', url('/artworks'))
@section('og_title', 'الأعمال الفنية - د. عبد الكريم الشويطر')
@section('og_description', 'لوحات فنية تشكيلية من إبداع الطبيب الشاعر الفنان د. عبد الكريم الشويطر.')
@if ($items !== [])
    @section('og_image', url($items[0]->imagePath))
@endif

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
