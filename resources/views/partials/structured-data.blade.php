@php
    /** @var list<array<string, mixed>> $schemas */
    $schemas = $schemas ?? [];
@endphp
@foreach ($schemas as $schema)
    <script type="application/ld+json">{!! \Src\Archive\Application\Seo\StructuredDataBuilder::encode($schema) !!}</script>
@endforeach
