@extends('layouts.app')

@section('title', 'تحوُّلات فنية بالذكاء الاصطناعي - د.عبد الكريم الشويطر')
@section('meta_description', 'بورتريهات مُتقَنة خلّفها لقاء بين فن الدكتور عبد الكريم الشويطر وإمكانيات الذكاء الاصطناعي.')
@section('canonical', url('/ai-portraits'))
@section('og_title', 'تحوُّلات فنية بالذكاء الاصطناعي - د. عبد الكريم الشويطر')
@section('og_description', 'بورتريهات مُتقَنة خلّفها لقاء بين فن الدكتور عبد الكريم الشويطر وإمكانيات الذكاء الاصطناعي.')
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
        'heading' => 'تحوُّلات فنية بالذكاء الاصطناعي',
        'subtitle' => 'بورتريهات مُتقَنة خلّفها لقاء بين فن الدكتور عبد الكريم الشويطر وإمكانيات الذكاء الاصطناعي',
        'iconClass' => 'fas fa-wand-magic-sparkles',
        'unitLabel' => 'بورتريه',
        'items' => $items,
    ])
@endsection
