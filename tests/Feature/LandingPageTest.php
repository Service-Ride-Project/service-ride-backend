<?php

it('renders the user landing page', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('Servis kendaraan jadi semudah pesan antar.')
        ->assertSee('Unduh Aplikasi')
        ->assertSee('data-cta="download-app"', false)
        ->assertSee('data-cta="download-ios"', false)
        ->assertSee('data-cta="mitra-register"', false)
        ->assertSee('mascot-720.webp', false)
        ->assertSee('wordmark-800.webp', false);
});

it('renders the mitra landing page', function () {
    $response = $this->get('/mitra');

    $response->assertOk()
        ->assertSee('Bawa bengkel Anda ke satu aplikasi.')
        ->assertSee('Daftar Gratis')
        ->assertSee('data-cta="mitra-login"', false)
        ->assertSee('data-cta="mitra-register"', false)
        ->assertSee('Owner')
        ->assertSee('Mekanik')
        ->assertSee('Gudang')
        ->assertSee('Driver');
});

it('keeps every call to action unlinked until the destination is configured', function () {
    foreach (['/', '/mitra'] as $uri) {
        $html = $this->get($uri)->assertOk()->getContent();

        preg_match_all('/<a\b[^>]*data-cta="[^"]*"[^>]*>/', $html, $matches);

        expect($matches[0])->not->toBeEmpty();

        foreach ($matches[0] as $anchor) {
            expect($anchor)->toContain('href="#"');
        }
    }
});
