@php
    /** @var list<\Src\Archive\Application\EditorialEssaySummaryView> $essays */
    $essays = $essays ?? [];
    $sectionHeading = $heading ?? (count($essays) === 1 ? 'قراءة ومقدمة مرتبطة بالقسم' : 'قراءات ومقدمات مرتبطة بالقسم');
@endphp

@if ($essays !== [])
    <section class="contextual-essays" aria-label="{{ $sectionHeading }}">
        <div class="contextual-essays-header text-center">
            <span class="contextual-essays-eyebrow">
                <i class="fas fa-feather-pointed ms-2" aria-hidden="true"></i>
                {{ $sectionHeading }}
            </span>
        </div>

        <div class="row g-4 justify-content-center">
            @foreach ($essays as $essay)
                <div class="{{ count($essays) === 1 ? 'col-12 col-lg-8' : 'col-12 col-md-6' }}">
                    <a href="{{ $essay->url }}" class="contextual-essay-card">
                        <div class="contextual-essay-meta">
                            <span class="contextual-essay-tag">نص تمهيدي</span>
                            @if ($essay->publishedDate !== null)
                                <span class="contextual-essay-date">
                                    <i class="far fa-calendar-alt ms-1" aria-hidden="true"></i>
                                    {{ $essay->publishedDate }}
                                </span>
                            @endif
                        </div>
                        <h3 class="contextual-essay-title">{{ $essay->title }}</h3>
                        <p class="contextual-essay-excerpt">{{ $essay->excerpt }}</p>
                        <span class="contextual-essay-cta">
                            اقرأ النص
                            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
                        </span>
                    </a>
                </div>
            @endforeach
        </div>
    </section>
@endif
