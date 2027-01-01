<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($entries as $entry)
    <url>
        <loc>{{ $entry->url($baseUrl) }}</loc>
@if ($entry->lastModified !== null)
        <lastmod>{{ $entry->lastModified }}</lastmod>
@endif
        <changefreq>{{ $entry->changeFreq }}</changefreq>
        <priority>{{ $entry->priority }}</priority>
    </url>
@endforeach
</urlset>
