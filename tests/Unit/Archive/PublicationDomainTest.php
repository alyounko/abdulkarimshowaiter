<?php

declare(strict_types=1);

use Src\Archive\Application\PublicationView;
use Src\Archive\Domain\Publication\CoverImage;
use Src\Archive\Domain\Publication\Publication;
use Src\Archive\Domain\Publication\PublicationType;

it('models PublicationType enum values for Book and Diwan', function (): void {
    expect(PublicationType::Book->value)->toBe('book')
        ->and(PublicationType::Diwan->value)->toBe('diwan')
        ->and(PublicationType::from('book'))->toBe(PublicationType::Book)
        ->and(PublicationType::from('diwan'))->toBe(PublicationType::Diwan);
});

it('derives CoverImage landscape orientation from pixel dimensions and detects fallback mime type', function (): void {
    $portrait = new CoverImage(
        fallbackPath: '/media/publications/mahrajan-al-huruf-cover.png',
        webpPath: '/media/publications/mahrajan-al-huruf-cover.webp',
        width: 752,
        height: 1080,
    );

    $landscape = new CoverImage(
        fallbackPath: '/media/publications/hiwariyah-shiriyah-cover.jpg',
        webpPath: '/media/publications/hiwariyah-shiriyah-cover.webp',
        width: 560,
        height: 420,
    );

    $square = new CoverImage(
        fallbackPath: '/media/publications/square-cover.png',
        webpPath: '/media/publications/square-cover.webp',
        width: 600,
        height: 600,
    );

    expect($portrait->isLandscape())->toBeFalse()
        ->and($portrait->fallbackMimeType())->toBe('image/png')
        ->and($landscape->isLandscape())->toBeTrue()
        ->and($landscape->fallbackMimeType())->toBe('image/jpeg')
        ->and($square->isLandscape())->toBeFalse();
});

it('rejects invalid CoverImage paths or non-positive dimensions', function (): void {
    expect(fn (): CoverImage => new CoverImage(
        fallbackPath: 'media/publications/cover.png',
        webpPath: '/media/publications/cover.webp',
        width: 752,
        height: 1080,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn (): CoverImage => new CoverImage(
        fallbackPath: '/media/publications/cover.png',
        webpPath: 'media/publications/cover.webp',
        width: 752,
        height: 1080,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn (): CoverImage => new CoverImage(
        fallbackPath: '/media/publications/cover.png',
        webpPath: '/media/publications/cover.webp',
        width: 0,
        height: 1080,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn (): CoverImage => new CoverImage(
        fallbackPath: '/media/publications/cover.png',
        webpPath: '/media/publications/cover.webp',
        width: 752,
        height: -10,
    ))->toThrow(InvalidArgumentException::class);
});

it('constructs a valid Publication and exposes landscape cover state', function (): void {
    $cover = new CoverImage(
        fallbackPath: '/media/publications/hiwariyah-shiriyah-cover.jpg',
        webpPath: '/media/publications/hiwariyah-shiriyah-cover.webp',
        width: 560,
        height: 420,
    );

    $publication = new Publication(
        slug: 'hiwariyah-shiriyah',
        type: PublicationType::Diwan,
        title: 'حوارية شعرية',
        cover: $cover,
        pdfPath: '/media/publications/hiwariyah-shiriyah.pdf',
        pdfSizeBytes: 503486,
        legacyPdfPath: '2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a9.pdf',
        sortOrder: 5,
    );

    expect($publication->slug)->toBe('hiwariyah-shiriyah')
        ->and($publication->type)->toBe(PublicationType::Diwan)
        ->and($publication->title)->toBe('حوارية شعرية')
        ->and($publication->isLandscapeCover())->toBeTrue()
        ->and($publication->pdfPath)->toBe('/media/publications/hiwariyah-shiriyah.pdf')
        ->and($publication->pdfSizeBytes)->toBe(503486)
        ->and($publication->legacyPdfPath)->toBe('2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a9.pdf')
        ->and($publication->sortOrder)->toBe(5);
});

it('rejects invalid Publication invariants', function (): void {
    $validCover = new CoverImage(
        fallbackPath: '/media/publications/book-cover.png',
        webpPath: '/media/publications/book-cover.webp',
        width: 752,
        height: 1080,
    );

    expect(fn (): Publication => new Publication(
        slug: 'Not_A_Slug',
        type: PublicationType::Book,
        title: 'مهرجان الحروف',
        cover: $validCover,
        pdfPath: '/media/publications/book.pdf',
        pdfSizeBytes: 1000,
        legacyPdfPath: null,
        sortOrder: 1,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn (): Publication => new Publication(
        slug: 'mahrajan-al-huruf',
        type: PublicationType::Book,
        title: '   ',
        cover: $validCover,
        pdfPath: '/media/publications/book.pdf',
        pdfSizeBytes: 1000,
        legacyPdfPath: null,
        sortOrder: 1,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn (): Publication => new Publication(
        slug: 'mahrajan-al-huruf',
        type: PublicationType::Book,
        title: 'مهرجان الحروف',
        cover: $validCover,
        pdfPath: '/media/publications/book.txt',
        pdfSizeBytes: 1000,
        legacyPdfPath: null,
        sortOrder: 1,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn (): Publication => new Publication(
        slug: 'mahrajan-al-huruf',
        type: PublicationType::Book,
        title: 'مهرجان الحروف',
        cover: $validCover,
        pdfPath: '/media/publications/book.pdf',
        pdfSizeBytes: 0,
        legacyPdfPath: null,
        sortOrder: 1,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn (): Publication => new Publication(
        slug: 'mahrajan-al-huruf',
        type: PublicationType::Book,
        title: 'مهرجان الحروف',
        cover: $validCover,
        pdfPath: '/media/publications/book.pdf',
        pdfSizeBytes: 1000,
        legacyPdfPath: '/leading-slash.pdf',
        sortOrder: 1,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn (): Publication => new Publication(
        slug: 'mahrajan-al-huruf',
        type: PublicationType::Book,
        title: 'مهرجان الحروف',
        cover: $validCover,
        pdfPath: '/media/publications/book.pdf',
        pdfSizeBytes: 1000,
        legacyPdfPath: null,
        sortOrder: -1,
    ))->toThrow(InvalidArgumentException::class);
});

it('derives back navigation targets and sanitized download filenames on PublicationView', function (): void {
    $book = new PublicationView(
        slug: 'mahrajan-al-huruf',
        type: PublicationType::Book,
        title: 'مهرجان   الحروف: "نسخة" / أولى',
        coverPath: '/media/publications/mahrajan-al-huruf-cover.png',
        coverWebpPath: '/media/publications/mahrajan-al-huruf-cover.webp',
        coverWidth: 752,
        coverHeight: 1080,
        isLandscapeCover: false,
        pdfPath: '/media/publications/mahrajan-al-huruf.pdf',
        pdfSizeBytes: 1762864,
        legacyPdfPath: null,
        sortOrder: 1,
    );

    $diwan = new PublicationView(
        slug: 'hilal-al-ghurbah',
        type: PublicationType::Diwan,
        title: '!!!',
        coverPath: '/media/publications/hilal-al-ghurbah-cover.png',
        coverWebpPath: '/media/publications/hilal-al-ghurbah-cover.webp',
        coverWidth: 752,
        coverHeight: 1080,
        isLandscapeCover: false,
        pdfPath: '/media/publications/hilal-al-ghurbah.pdf',
        pdfSizeBytes: 2360579,
        legacyPdfPath: null,
        sortOrder: 1,
    );

    expect($book->backPath())->toBe('/books')
        ->and($book->backAriaLabel())->toBe('العودة للكتب')
        ->and($book->asciiDownloadFilename())->toBe('mahrajan-al-huruf.pdf')
        ->and($book->downloadFilename())->toBe('مهرجان الحروف نسخة أولى.pdf')
        ->and($diwan->backPath())->toBe('/diwans')
        ->and($diwan->backAriaLabel())->toBe('العودة للدواوين')
        ->and($diwan->asciiDownloadFilename())->toBe('hilal-al-ghurbah.pdf')
        ->and($diwan->downloadFilename())->toBe('hilal-al-ghurbah.pdf');
});
