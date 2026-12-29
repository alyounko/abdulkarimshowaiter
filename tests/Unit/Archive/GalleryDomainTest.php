<?php

declare(strict_types=1);

use Src\Archive\Domain\Gallery\GalleryCollection;
use Src\Archive\Domain\Gallery\GalleryItem;

it('defines the Artwork and AiPortrait gallery collections', function (): void {
    expect(GalleryCollection::Artwork->value)->toBe('artwork')
        ->and(GalleryCollection::AiPortrait->value)->toBe('ai_portrait')
        ->and(GalleryCollection::cases())->toHaveCount(2);
});

it('constructs valid Artwork and AI Portrait gallery items with inferred fallback MIME types', function (): void {
    $pngArtwork = new GalleryItem(
        collection: GalleryCollection::Artwork,
        slug: 'artwork-01',
        label: 'لوحة 1',
        imagePath: '/media/artworks/artwork-01.png',
        webpPath: '/media/artworks/artwork-01.webp',
        sortOrder: 1,
    );

    $jpgArtwork = new GalleryItem(
        collection: GalleryCollection::Artwork,
        slug: 'artwork-42',
        label: 'لوحة 42',
        imagePath: '/media/artworks/artwork-42.jpg',
        webpPath: '/media/artworks/artwork-42.webp',
        sortOrder: 42,
    );

    $portrait = new GalleryItem(
        collection: GalleryCollection::AiPortrait,
        slug: 'portrait-01',
        label: 'بورتريه 1',
        imagePath: '/media/ai-portraits/portrait-01.png',
        webpPath: '/media/ai-portraits/portrait-01.webp',
        sortOrder: 1,
    );

    expect($pngArtwork->collection)->toBe(GalleryCollection::Artwork)
        ->and($pngArtwork->slug)->toBe('artwork-01')
        ->and($pngArtwork->label)->toBe('لوحة 1')
        ->and($pngArtwork->imagePath)->toBe('/media/artworks/artwork-01.png')
        ->and($pngArtwork->webpPath)->toBe('/media/artworks/artwork-01.webp')
        ->and($pngArtwork->sortOrder)->toBe(1)
        ->and($pngArtwork->imageMimeType())->toBe('image/png')
        ->and($jpgArtwork->imageMimeType())->toBe('image/jpeg')
        ->and($portrait->collection)->toBe(GalleryCollection::AiPortrait)
        ->and($portrait->imageMimeType())->toBe('image/png');
});

it('rejects invalid GalleryItem invariants', function (): void {
    // Non-ASCII or malformed slug
    expect(fn (): GalleryItem => new GalleryItem(
        collection: GalleryCollection::Artwork,
        slug: 'Artwork_01',
        label: 'لوحة 1',
        imagePath: '/media/artworks/artwork-01.png',
        webpPath: '/media/artworks/artwork-01.webp',
        sortOrder: 1,
    ))->toThrow(InvalidArgumentException::class);

    // Blank label
    expect(fn (): GalleryItem => new GalleryItem(
        collection: GalleryCollection::Artwork,
        slug: 'artwork-01',
        label: '   ',
        imagePath: '/media/artworks/artwork-01.png',
        webpPath: '/media/artworks/artwork-01.webp',
        sortOrder: 1,
    ))->toThrow(InvalidArgumentException::class);

    // Relative image path
    expect(fn (): GalleryItem => new GalleryItem(
        collection: GalleryCollection::Artwork,
        slug: 'artwork-01',
        label: 'لوحة 1',
        imagePath: 'media/artworks/artwork-01.png',
        webpPath: '/media/artworks/artwork-01.webp',
        sortOrder: 1,
    ))->toThrow(InvalidArgumentException::class);

    // WebP path passed as fallback image path
    expect(fn (): GalleryItem => new GalleryItem(
        collection: GalleryCollection::Artwork,
        slug: 'artwork-76',
        label: 'لوحة 76',
        imagePath: '/media/artworks/artwork-76.webp',
        webpPath: '/media/artworks/artwork-76.webp',
        sortOrder: 76,
    ))->toThrow(InvalidArgumentException::class);

    // Non-WebP path passed as webpPath
    expect(fn (): GalleryItem => new GalleryItem(
        collection: GalleryCollection::AiPortrait,
        slug: 'portrait-01',
        label: 'بورتريه 1',
        imagePath: '/media/ai-portraits/portrait-01.png',
        webpPath: '/media/ai-portraits/portrait-01.png',
        sortOrder: 1,
    ))->toThrow(InvalidArgumentException::class);

    // Non-positive sort order
    expect(fn (): GalleryItem => new GalleryItem(
        collection: GalleryCollection::AiPortrait,
        slug: 'portrait-01',
        label: 'بورتريه 1',
        imagePath: '/media/ai-portraits/portrait-01.png',
        webpPath: '/media/ai-portraits/portrait-01.webp',
        sortOrder: 0,
    ))->toThrow(InvalidArgumentException::class);
});
