@extends('layouts.app')

@php
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', 'تحوُّلات فنية بالذكاء الاصطناعي - د. عبد الكريم الشويطر')
@section('meta_description', 'بورتريهات مُتقَنة خلّفها لقاء بين فن الدكتور عبد الكريم الشويطر وإمكانيات الذكاء الاصطناعي.')
@section('canonical', $canonicalBase.'/ai-portraits')
@section('og_title', 'تحوُّلات فنية بالذكاء الاصطناعي - د. عبد الكريم الشويطر')
@section('og_description', 'بورتريهات مُتقَنة خلّفها لقاء بين فن الدكتور عبد الكريم الشويطر وإمكانيات الذكاء الاصطناعي.')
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
        'heading' => 'تحوُّلات فنية بالذكاء الاصطناعي',
        'subtitle' => 'بورتريهات مُتقَنة خلّفها لقاء بين فن الدكتور عبد الكريم الشويطر وإمكانيات الذكاء الاصطناعي',
        'iconClass' => 'fas fa-wand-magic-sparkles',
        'unitLabel' => 'بورتريه',
        'items' => $items,
    ])
@endsection
