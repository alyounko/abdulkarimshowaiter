@extends('layouts.app')

@section('title', 'الصفحة غير موجودة | موقع د. عبد الكريم الشويطر')
@section('meta_description', 'الصفحة المطلوبة غير متوفرة في موقع الدكتور عبد الكريم الشويطر.')
@section('robots', 'noindex, nofollow')
@section('body_class', 'error-page')

@section('content')
    <div class="error-page-section">
        <div class="container d-flex justify-content-center">
            <section class="error-card" aria-labelledby="error-heading">
                <p class="error-code" aria-hidden="true">404</p>
                <div class="title-divider" aria-hidden="true">
                    <span></span>
                    <i class="fas fa-book-open"></i>
                    <span></span>
                </div>
                <h1 id="error-heading" class="error-title">الصفحة غير موجودة</h1>
                <p class="error-message">
                    عذراً، الصفحة التي تبحث عنها غير متوفرة أو ربما تم نقلها إلى عنوان آخر في الأرشيف.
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
