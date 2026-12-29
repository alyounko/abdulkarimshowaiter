@extends('layouts.app')

@section('title', 'تم تجاوز الحد المسموح - د. عبد الكريم الشويطر')
@section('body_class', 'contact-page')

@section('content')
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-7 text-center">
                <div class="contact-card p-5 shadow-sm rounded-4">
                    <div class="mb-3" style="font-size: 2.5rem; color: var(--primary-color);">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                    <h1 class="brand-font fw-bold mb-3">تم تجاوز الحد المسموح من المحاولات</h1>
                    <p class="lead text-muted mb-4">
                        لقد أرسلت عدداً كبيراً من الرسائل خلال فترة قصيرة. يرجى الانتظار بضع دقائق ثم المحاولة مرة أخرى.
                    </p>
                    <a href="{{ route('contact.show') }}" class="btn btn-gold px-4">العودة إلى صفحة التواصل</a>
                </div>
            </div>
        </div>
    </main>
@endsection
