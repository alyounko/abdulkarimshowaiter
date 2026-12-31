<?php

declare(strict_types=1);

it('renders natural responsive viewport with no forced view class by default', function (): void {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false)
        ->assertDontSee('class="view-mobile"', false)
        ->assertDontSee('class="view-desktop"', false);
});

it('activates mobile view mode via query parameter and persists it in the session', function (): void {
    $first = $this->get('/?view=mobile');

    $first
        ->assertOk()
        ->assertSessionHas('view_mode', 'mobile')
        ->assertSee('<html lang="ar" dir="rtl" class="view-mobile">', false)
        ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false);

    $followUp = $this->get('/');

    $followUp
        ->assertOk()
        ->assertSee('<html lang="ar" dir="rtl" class="view-mobile">', false)
        ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false);
});

it('activates desktop view mode via query parameter with 1140px viewport and persists it in the session', function (): void {
    $first = $this->get('/?view=desktop');

    $first
        ->assertOk()
        ->assertSessionHas('view_mode', 'desktop')
        ->assertSee('<html lang="ar" dir="rtl" class="view-desktop">', false)
        ->assertSee('<meta name="viewport" content="width=1140">', false);

    $followUp = $this->get('/');

    $followUp
        ->assertOk()
        ->assertSee('<html lang="ar" dir="rtl" class="view-desktop">', false)
        ->assertSee('<meta name="viewport" content="width=1140">', false);
});

it('resets a stored view mode preference when natural is requested', function (): void {
    $this->get('/?view=desktop')
        ->assertOk()
        ->assertSessionHas('view_mode', 'desktop');

    $reset = $this->get('/?view=natural');

    $reset
        ->assertOk()
        ->assertSessionMissing('view_mode')
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false);

    $afterReset = $this->get('/');

    $afterReset
        ->assertOk()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false);
});

it('ignores invalid view mode values without clobbering an existing session preference', function (): void {
    $this->get('/?view=tablet')
        ->assertOk()
        ->assertSessionMissing('view_mode')
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false);

    $this->get('/?view=mobile')
        ->assertOk()
        ->assertSessionHas('view_mode', 'mobile');

    $this->get('/?view=invalid-mode')
        ->assertOk()
        ->assertSessionHas('view_mode', 'mobile')
        ->assertSee('<html lang="ar" dir="rtl" class="view-mobile">', false)
        ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false);
});

it('persists and clears view mode with HTTP 204 when synced asynchronously by the view switcher', function (): void {
    $this->withHeaders(['X-View-Mode-Sync' => '1'])
        ->get('/?view=mobile')
        ->assertNoContent()
        ->assertSessionHas('view_mode', 'mobile');

    $this->get('/')
        ->assertOk()
        ->assertSee('<html lang="ar" dir="rtl" class="view-mobile">', false);

    $this->withHeaders(['X-View-Mode-Sync' => '1'])
        ->get('/?view=natural')
        ->assertNoContent()
        ->assertSessionMissing('view_mode');

    $this->get('/')
        ->assertOk()
        ->assertSee('<html lang="ar" dir="rtl">', false);
});
