@extends('layouts.app')

@php
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', 'تواصل معنا - د. عبد الكريم الشويطر')
@section('meta_description', 'تواصل مع إدارة موقع الدكتور عبد الكريم الشويطر للإبلاغ عن الأخطاء أو إرسال الاستفسارات.')
@section('canonical', $canonicalBase.'/contact')
@section('og_title', 'تواصل معنا - د. عبد الكريم الشويطر')
@section('og_description', 'تواصل مع إدارة موقع الدكتور عبد الكريم الشويطر للإبلاغ عن الأخطاء أو إرسال الاستفسارات.')
@section('body_class', 'contact-page')

@push('styles')
    @vite(['resources/css/contact.css'])
@endpush

@push('scripts')
    @vite(['resources/js/contact.js'])
@endpush

@section('content')
    <section class="contact-hero py-5">
        <div class="container text-center position-relative">
            <div class="title-divider mx-auto mb-3"><span></span><i class="fas fa-envelope" aria-hidden="true"></i><span></span></div>
            <h1 class="contact-title brand-font display-4">للتواصل مع إدارة الموقع</h1>
            <p class="contact-description">لإبلاغنا عن أي أخطاء أو استفسارات، يرجى استخدام النموذج أدناه.</p>
            <p class="contact-phone"><strong>رقم الهاتف:</strong> <a href="tel:+967777403800" class="contact-phone-link"><bdi dir="ltr">+967 777-403-800</bdi></a></p>
        </div>
    </section>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                @if (session('inquiry_sent'))
                    <div class="contact-alert contact-alert-success" role="status">
                        <div class="contact-alert-icon"><i class="fa-solid fa-circle-check"></i></div>
                        <div class="contact-alert-text">
                            <strong>تم الإرسال بنجاح</strong>
                            <span>شكراً لتواصلكم معنا. سنعود إليكم في أقرب وقت ممكن.</span>
                        </div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="contact-alert contact-alert-error" role="alert">
                        <div class="contact-alert-icon"><i class="fa-solid fa-circle-xmark"></i></div>
                        <div class="contact-alert-text">
                            <strong>يرجى مراجعة الحقول المحددة أدناه قبل الإرسال</strong>
                        </div>
                    </div>
                @endif

                <div class="contact-card p-4 shadow-sm rounded-4">
                    <form id="contact-form" method="post" action="{{ route('contact.submit') }}" novalidate>
                        @csrf
                        <x-honeypot />
                        <div class="mb-4">
                            <label for="contact-name" class="form-label">الاسم</label>
                            <input id="contact-name" name="name" type="text"
                                class="form-control form-control-lg @error('name') is-invalid @enderror"
                                value="{{ old('name') }}" placeholder="أدخل اسمك">
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label for="contact-email" class="form-label">البريد الإلكتروني</label>
                            <input id="contact-email" name="email" type="email" dir="ltr"
                                class="form-control form-control-lg contact-email-input @error('email') is-invalid @enderror"
                                value="{{ old('email') }}" placeholder="email@example.com">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label for="contact-message" class="form-label">الرسالة</label>
                            <textarea id="contact-message" name="message" rows="7"
                                class="form-control form-control-lg @error('message') is-invalid @enderror"
                                placeholder="اكتب رسالتك هنا">{{ old('message') }}</textarea>
                            @error('message')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="text-center">
                            <button type="submit" class="btn btn-gold btn-lg rounded-pill px-5 contact-submit-btn">
                                <span class="btn-label-stack">
                                    <span class="btn-label-default">إرسال الرسالة</span>
                                    <span class="btn-label-pending" aria-hidden="true"><i class="fas fa-spinner fa-spin ms-2" aria-hidden="true"></i> جاري الإرسال...</span>
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
