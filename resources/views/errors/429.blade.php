@extends('layouts.app')

@section('title', 'تجاوزت الحد المسموح من المحاولات | موقع د. عبد الكريم الشويطر')
@section('meta_description', 'تم تجاوز الحد المسموح من الطلبات مؤقتاً. يرجى الانتظار قليلاً ثم المحاولة مرة أخرى.')
@section('robots', 'noindex, nofollow')
@section('body_class', 'error-page')

@section('content')
    <div class="error-page-section">
        <div class="container d-flex justify-content-center">
            <section class="error-card" aria-labelledby="error-heading">
                <p class="error-code" aria-hidden="true">429</p>
                <div class="title-divider" aria-hidden="true">
                    <span></span>
                    <i class="fas fa-hourglass-half"></i>
                    <span></span>
                </div>
                <h1 id="error-heading" class="error-title">تجاوزت الحد المسموح من المحاولات</h1>
                <p class="error-message">
                    لقد أرسلت عدداً كبيراً من الطلبات خلال فترة وجيزة. يرجى الانتظار قليلاً ثم المحاولة مرة أخرى.
                </p>
                <div class="error-actions">
                    <a href="/" class="btn btn-gold">
                        <i class="fas fa-house ms-2" aria-hidden="true"></i>
                        العودة إلى الصفحة الرئيسية
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection
