<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

it('renders the Books bookshelf page at /books with all 3 books, WebP covers, and publication links', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $response = $this->get('/books');

    $response
        ->assertOk()
        ->assertSee('<h1 class="books-title">الكتب</h1>', false)
        ->assertSee('مجموعة من المؤلفات والكتب من إبداع الدكتور عبد الكريم الشويطر', false)
        ->assertSeeInOrder([
            'مهرجان الحروف',
            'شعر الحلاج وفلسفته',
            'الأعراض والعلامات الطبية - كتاب طبي',
        ])
        ->assertDontSee('الأعراض والعلامات الطبية -  كتاب طبي', false)
        ->assertSee('/media/publications/mahrajan-al-huruf-cover.webp', false)
        ->assertSee('/media/publications/mahrajan-al-huruf-cover.png', false)
        ->assertSee('/media/publications/shir-al-hallaj-wa-falsafatuhu-cover.webp', false)
        ->assertSee('/media/publications/al-arad-wa-al-alamat-al-tibbiyah-cover.webp', false)
        ->assertSee('href="/publications/mahrajan-al-huruf/read"', false)
        ->assertSee('href="/publications/mahrajan-al-huruf/download"', false)
        ->assertSee('data-pdf-download data-download-title="مهرجان الحروف" data-download-size="1.7 MB"', false)
        ->assertSee('href="/publications/shir-al-hallaj-wa-falsafatuhu/read"', false)
        ->assertSee('href="/publications/shir-al-hallaj-wa-falsafatuhu/download"', false)
        ->assertSee('href="/publications/al-arad-wa-al-alamat-al-tibbiyah/read"', false)
        ->assertSee('href="/publications/al-arad-wa-al-alamat-al-tibbiyah/download"', false)
        ->assertSee('<link rel="canonical" href="http://localhost/books">', false)
        ->assertSee('href="/" class="btn btn-gold', false)
        ->assertDontSee('cover-landscape', false)
        ->assertDontSee('pdf-reader.php', false)
        ->assertDontSee('download.php', false)
        ->assertDontSee('index.php', false)
        ->assertDontSee('wp-block', false);

    $html = $response->getContent();
    expect($html)->toBeString()
        ->and(substr_count((string) $html, 'class="book-card"'))->toBe(3)
        ->and($html)->toMatch('/\/build\/assets\/bookshelf-[^"]+\.css/')
        ->and($html)->toMatch('/\/build\/assets\/books-[^"]+\.css/');
});

it('renders the Diwans bookshelf page at /diwans with 5 diwans and landscape cover framing only on the fifth diwan', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $response = $this->get('/diwans');

    $response
        ->assertOk()
        ->assertSee('<h1 class="diwans-title">الدواوين</h1>', false)
        ->assertSee('دواوين شعرية من إبداع الدكتور عبد الكريم الشويطر', false)
        ->assertSeeInOrder([
            'ديوان هلال الغربة',
            'ديوان رحيل في أبعاد الأبجدية',
            'ديوان دائرة الملح',
            'ديوان أطباق شعرية',
            'حوارية شعرية',
        ])
        ->assertSee('/media/publications/hilal-al-ghurbah-cover.webp', false)
        ->assertSee('/media/publications/hiwariyah-shiriyah-cover.webp', false)
        ->assertSee('/media/publications/hiwariyah-shiriyah-cover.jpg', false)
        ->assertSee('type="image/jpeg"', false)
        ->assertSee('href="/publications/hilal-al-ghurbah/read"', false)
        ->assertSee('href="/publications/hilal-al-ghurbah/download"', false)
        ->assertSee('href="/publications/hiwariyah-shiriyah/read"', false)
        ->assertSee('href="/publications/hiwariyah-shiriyah/download"', false)
        ->assertSee('<link rel="canonical" href="http://localhost/diwans">', false)
        ->assertDontSee('pdf-reader.php', false)
        ->assertDontSee('download.php', false)
        ->assertDontSee('index.php', false)
        ->assertDontSee('wp-block', false);

    $html = (string) $response->getContent();
    expect(substr_count($html, 'class="diwan-card"'))->toBe(5)
        ->and(substr_count($html, 'class="diwan-cover-wrap cover-landscape"'))->toBe(1)
        ->and(substr_count($html, 'class="diwan-cover-wrap"'))->toBe(4)
        ->and($html)->toMatch('/\/build\/assets\/bookshelf-[^"]+\.css/')
        ->and($html)->toMatch('/\/build\/assets\/diwans-[^"]+\.css/');

    // Ensure the single cover-landscape class belongs specifically to the fifth diwan (hiwariyah-shiriyah)
    expect($html)->toMatch('/class="diwan-cover-wrap cover-landscape"[\s\S]*?hiwariyah-shiriyah-cover\.jpg/');
});

it('excludes ?view= query parameter from canonical tags on /books and /diwans', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/books?view=desktop')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="http://localhost/books">', false);

    $this->get('/diwans?view=mobile')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="http://localhost/diwans">', false);
});

it('renders empty state gracefully on /books and /diwans before any publications are synced', function (): void {
    $this->get('/books')
        ->assertOk()
        ->assertSee('لا توجد كتب حالياً', false);

    $this->get('/diwans')
        ->assertOk()
        ->assertSee('لا توجد دواوين حالياً', false);
});

it('serves /books and /diwans from cached catalog and uses stored is_landscape_cover without inspecting disk', function (): void {
    DB::table('archive_publications')->insert([
        'slug' => 'virtual-landscape-book',
        'type' => 'book',
        'title' => 'كتاب افتراضي عريض',
        'cover_path' => '/media/publications/does-not-exist-on-disk.png',
        'cover_webp_path' => '/media/publications/does-not-exist-on-disk.webp',
        'cover_width' => 800,
        'cover_height' => 500,
        'is_landscape_cover' => true,
        'pdf_path' => '/media/publications/does-not-exist-on-disk.pdf',
        'pdf_size_bytes' => 12345,
        'legacy_pdf_path' => null,
        'sort_order' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Renders cover-landscape solely from persisted metadata even though no file exists on disk
    $this->get('/books')
        ->assertOk()
        ->assertSee('كتاب افتراضي عريض', false)
        ->assertSee('class="book-cover-wrap cover-landscape"', false);

    // Mutate DB behind cache: response still reflects cached data until invalidated
    DB::table('archive_publications')
        ->where('slug', 'virtual-landscape-book')
        ->update(['title' => 'تعديل مباشر غير مخبأ']);

    $this->get('/books')
        ->assertOk()
        ->assertSee('كتاب افتراضي عريض', false)
        ->assertDontSee('تعديل مباشر غير مخبأ', false);
});
