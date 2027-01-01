<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
@foreach ($entries as $entry)
    <url>
        <loc>{{ $entry->url($baseUrl) }}</loc>
@if ($entry->lastModified !== null)
        <lastmod>{{ $entry->lastModified }}</lastmod>
@endif
        <changefreq>{{ $entry->changeFreq }}</changefreq>
        <priority>{{ $entry->priority }}</priority>
@foreach ($entry->imageUrls($baseUrl) as $imageUrl)
        <image:image>
            <image:loc>{{ $imageUrl }}</image:loc>
        </image:image>
@endforeach
    </url>
@endforeach
</urlset>
