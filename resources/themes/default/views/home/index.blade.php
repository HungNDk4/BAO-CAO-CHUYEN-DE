@inject ('productRepository', 'Webkul\Product\Repositories\ProductRepository')

@php
    $channel = core()->getCurrentChannel();

    $signatureSkus = [
        'PERFUME-0104',
        'PERFUME-0102',
        'PERFUME-0153',
    ];

    $productUrls = [];

    try {
        $dbProducts = $productRepository->findWhereIn('sku', $signatureSkus);

        foreach ($dbProducts as $dbProduct) {
            $productUrls[$dbProduct->sku] = $dbProduct->url_key
                ? route('shop.product_or_category.index', $dbProduct->url_key)
                : route('shop.search.index', ['query' => $dbProduct->name]);
        }
    } catch (\Throwable $e) {
        $productUrls = [];
    }

    $landingBaseQuery = \Illuminate\Support\Arr::except(request()->query(), ['locale']);
    $landingViUrl = request()->url().'?'.http_build_query(array_merge($landingBaseQuery, ['locale' => 'vi']));
    $landingEnUrl = request()->url().'?'.http_build_query(array_merge($landingBaseQuery, ['locale' => 'en']));
    $currentLocale = app()->getLocale();
@endphp
<!doctype html>
<html lang="{{ $currentLocale }}" dir="{{ core()->getCurrentLocale()->direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ trans('landing.title') }} · Maison P&amp;H</title>
    <meta name="title" content="{{ $channel->home_seo['meta_title'] ?? trans('landing.title').' · Maison P&H' }}">
    <meta name="description" content="{{ $channel->home_seo['meta_description'] ?? '' }}">
    <link rel="icon" sizes="16x16" href="{{ $channel->favicon_url ?? bagisto_asset('images/favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/ocean/ocean-story.css') }}?v=9">
    <script defer src="{{ asset('themes/shop/default/maison/ocean/ocean-story.js') }}?v=7"></script>
    <script defer src="{{ asset('themes/shop/default/maison/ocean/ocean-audio.js') }}?v=3"></script>
</head>
<body class="guided-ocean" data-ocean-depth="0">
    <div class="backdrop" aria-hidden="true">
        <div class="plane">
            <video id="idle" src="{{ route('shop.maison.media', 'ocean/preview-media/maison-ocean.mp4') }}" poster="{{ asset('themes/shop/default/maison/ocean/preview-media/surface.png') }}" muted loop playsinline preload="auto"></video>
            <video id="reveal" src="{{ route('shop.maison.media', 'ocean/preview-media/fracture.mp4') }}" muted playsinline preload="auto"></video>
            <video id="bottle" src="{{ route('shop.maison.media', 'ocean/preview-media/bottle-loop.mp4') }}" muted loop playsinline preload="metadata"></video>
            <video id="shallow" src="{{ route('shop.maison.media', 'ocean/preview-media/shallow-loop.mp4') }}" muted loop playsinline preload="metadata"></video>
            <video id="rift" src="{{ route('shop.maison.media', 'ocean/rift-anchored.mp4') }}" muted loop playsinline preload="metadata"></video>
            <video id="floor" src="{{ route('shop.maison.media', 'ocean/floor-anchored.mp4') }}" muted loop playsinline preload="metadata"></video>
            <canvas
                id="ocean-canvas"
                data-frame-base="{{ asset('themes/shop/default/maison/ocean/frames/frame_') }}"
                data-frame-count="138"
                data-retry-gem="{{ trans('landing.retry_gem') }}"
            ></canvas>
        </div>
        <div class="veil"></div>
    </div>

    <audio id="surface-sound" src="{{ route('shop.maison.media', 'ocean/preview-media/surface.m4a') }}" loop preload="none"></audio>
    <audio id="water-sound" src="{{ route('shop.maison.media', 'ocean/preview-media/underwater.m4a') }}" loop preload="none"></audio>

    <header class="ocean-header">
        <a class="brand" href="#surface" data-chapter-jump="0">Maison P&amp;H</a>
        <nav class="locale-nav" aria-label="Language">
            <a href="{{ $landingViUrl }}" lang="vi" hreflang="vi" class="{{ $currentLocale === 'vi' ? 'is-current' : '' }}">VI</a>
            <span aria-hidden="true">/</span>
            <a href="{{ $landingEnUrl }}" lang="en" hreflang="en" class="{{ $currentLocale === 'en' ? 'is-current' : '' }}">EN</a>
        </nav>
        <a class="header-cta" href="{{ route('shop.cabinet.index') }}">{{ trans('landing.explore') }} ↗</a>
    </header>

    <nav class="chapter-rail" id="chapter-rail" aria-label="Ocean depth chapters">
        <div class="chapter-rail-track" aria-hidden="true">
            <div class="chapter-rail-fill" id="depth-fill"></div>
            <span class="chapter-rail-needle" id="depth-needle"></span>
        </div>
        <div class="chapter-rail-stops">
            <button type="button" class="chapter-stop is-active" data-chapter-jump="0" aria-current="step">
                <span class="stop-code">01 · 00m</span>
                <span class="stop-name">{{ trans('landing.chapter_surface') }}</span>
            </button>
            <button type="button" class="chapter-stop" data-chapter-jump="1">
                <span class="stop-code">02 · 15m</span>
                <span class="stop-name">Profondo</span>
            </button>
            <button type="button" class="chapter-stop" data-chapter-jump="2">
                <span class="stop-code">03 · 45m</span>
                <span class="stop-name">Bleu de Chanel</span>
            </button>
            <button type="button" class="chapter-stop" data-chapter-jump="3">
                <span class="stop-code">04 · 90m</span>
                <span class="stop-name">Santal 33</span>
            </button>
        </div>
    </nav>

    <main class="guided-stage" id="guided-stage">
        <section class="chapter-slide is-active" id="surface" data-chapter="0" aria-labelledby="title">
            <div class="chapter-inner surface-inner">
                <p class="chapter-kicker">01 / 04 · 00m · {{ trans('landing.chapter_surface') }}</p>
                <h1 id="title">{{ trans('landing.hour') }} <i>{{ trans('landing.blue') }}</i></h1>
                <p class="chapter-lead">{{ trans('landing.intro') }}<br>{{ trans('landing.intro_end') }}</p>
            </div>
            <div class="plane target-plane">
                <button id="gem" type="button" aria-label="{{ trans('landing.gem_label') }}">
                    <span>{{ trans('landing.gem') }}</span>
                </button>
            </div>
            <p class="status" role="status"></p>
        </section>

        <section class="chapter-slide" id="profondo" data-chapter="1" aria-hidden="true">
            <div class="chapter-inner">
                <p class="place">02 / 04 · 15m · {{ trans('landing.surface') }}</p>
                <h2>Acqua di Giò<br><i>Profondo</i></h2>
                <p class="chapter-lead">{{ trans('landing.surface_story') }}</p>
                <a class="product" href="{{ $productUrls['PERFUME-0104'] ?? route('shop.cabinet.index') }}">
                    <img src="{{ asset('themes/shop/default/maison/ocean/acqua-di-gio-profondo.png') }}" alt="Acqua di Giò Profondo">
                    <span>{{ trans('landing.discover') }} Profondo ↗</span>
                </a>
            </div>
        </section>

        <section class="chapter-slide" id="bleu" data-chapter="2" aria-hidden="true">
            <div class="chapter-inner">
                <p class="place">03 / 04 · 45m · {{ trans('landing.rift') }}</p>
                <h2>Bleu de <i>Chanel</i></h2>
                <p class="chapter-lead">{{ trans('landing.rift_story') }}</p>
                <a class="product" href="{{ $productUrls['PERFUME-0102'] ?? route('shop.cabinet.index') }}">
                    <img src="{{ asset('themes/shop/default/maison/ocean/bleu-de-chanel-parfum.png') }}" alt="Bleu de Chanel">
                    <span>{{ trans('landing.discover') }} Bleu de Chanel ↗</span>
                </a>
            </div>
        </section>

        <section class="chapter-slide" id="santal" data-chapter="3" aria-hidden="true">
            <div class="chapter-inner">
                <p class="place">04 / 04 · 90m · {{ trans('landing.floor') }}</p>
                <h2>Santal <i>33</i></h2>
                <p class="chapter-lead">{{ trans('landing.floor_story') }}</p>
                <a class="product" href="{{ $productUrls['PERFUME-0153'] ?? route('shop.cabinet.index') }}">
                    <img src="{{ asset('themes/shop/default/maison/ocean/le-labo-santal-33.png') }}" alt="Santal 33">
                    <span>{{ trans('landing.discover') }} Santal 33 ↗</span>
                </a>
            </div>
        </section>
    </main>

    <div class="guided-dock" role="region" aria-label="Chapter navigation">
        <div class="dive-controls">
            <button
                type="button"
                class="dive-btn dive-btn--ghost"
                id="btn-rise"
                disabled
                aria-label="{{ trans('landing.rise') }}"
            >
                <span aria-hidden="true">↑</span>
                <span>{{ trans('landing.rise') }}</span>
            </button>

            <span class="dive-readout" id="dive-readout" aria-live="polite">01 / 04 · 00m</span>

            <button
                type="button"
                class="dive-btn dive-btn--primary"
                id="btn-dive"
                data-label-dive="{{ trans('landing.dive') }}"
                data-label-surface="{{ trans('landing.back_surface') }}"
            >
                <span class="dive-btn-arrow" aria-hidden="true">↓</span>
                <span class="dive-btn-text">{{ trans('landing.dive') }}</span>
            </button>
        </div>

        <div class="dock-links">
            <a href="{{ route('shop.order_tracking.index') }}">{{ trans('perfume.tracking.title') }}</a>
            <span aria-hidden="true">·</span>
            <a href="{{ route('shop.maison.about') }}">{{ trans('landing.about') }}</a>
            <span aria-hidden="true">·</span>
            <a href="{{ route('shop.cabinet.index') }}">{{ trans('landing.explore') }} ↗</a>
        </div>

        <button class="sound-toggle" type="button" aria-pressed="false" data-on="{{ trans('landing.sound_on') }}" data-off="{{ trans('landing.sound_off') }}">{{ trans('landing.sound_on') }}</button>
    </div>
</body>
</html>
