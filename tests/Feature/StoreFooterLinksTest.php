<?php

declare(strict_types=1);

it('shares the configured social and app links with the store footer', function () {
    config([
        'store.social' => ['instagram' => 'https://www.instagram.com/contoh', 'tiktok' => 'https://www.tiktok.com/@contoh'],
        'store.apps' => ['google_play' => 'https://play.google.com/store/apps/details?id=contoh', 'app_store' => null],
    ]);

    $this->get('/login')->assertInertia(fn ($page) => $page
        ->where('store.social', [
            ['id' => 'instagram', 'url' => 'https://www.instagram.com/contoh'],
            ['id' => 'tiktok', 'url' => 'https://www.tiktok.com/@contoh'],
        ])
        ->where('store.apps', [['id' => 'google_play', 'url' => 'https://play.google.com/store/apps/details?id=contoh']]));
});

it('leaves out links that are empty or not a full https address', function (?string $url) {
    config(['store.social' => ['instagram' => $url], 'store.apps' => ['app_store' => $url]]);

    $this->get('/login')->assertInertia(fn ($page) => $page
        ->where('store.social', [])
        ->where('store.apps', []));
})->with([null, '', 'instagram.com/contoh', 'javascript:alert(1)']);
