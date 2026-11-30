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
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ core()->getCurrentLocale()->direction }}">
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
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/ocean/ocean-story.css') }}?v=8">
    <script defer src="{{ asset('themes/shop/default/maison/ocean/ocean-story.js') }}?v=6"></script>
    <script defer src="{{ asset('themes/shop/default/maison/ocean/ocean-audio.js') }}?v=2"></script>
</head>
<body>
    <div class="backdrop" aria-hidden="true">
        <div class="plane">
            <video id="idle" src="{{ route('shop.maison.media', 'ocean/preview-media/maison-ocean.mp4') }}" poster="{{ asset('themes/shop/default/maison/ocean/preview-media/surface.png') }}" muted loop playsinline></video>
            <video id="reveal" src="{{ route('shop.maison.media', 'ocean/preview-media/fracture.mp4') }}" muted playsinline preload="auto"></video>
            <video id="bottle" src="{{ route('shop.maison.media', 'ocean/preview-media/bottle-loop.mp4') }}" muted loop playsinline preload="metadata"></video>
            <canvas
                id="ocean-canvas"
                data-frame-base="{{ asset('themes/shop/default/maison/ocean/frames/frame_') }}"
                data-frame-count="138"
            ></canvas>
        </div>
        <div class="veil"></div>
    </div>

    <aside class="depth-rail" id="depth-rail" aria-hidden="true">
        <div class="depth-track">
            <div class="depth-fill" id="depth-fill"></div>
            <span class="depth-needle" id="depth-needle"></span>
        </div>
        <div class="depth-stops">
            <a href="#surface" data-depth-stop="0" class="is-active">00m</a>
            <a href="#profondo" data-depth-stop="1">15m</a>
            <a href="#bleu" data-depth-stop="2">45m</a>
            <a href="#santal" data-depth-stop="3">90m</a>
        </div>
    </aside>

    <audio id="surface-sound" src="{{ route('shop.maison.media', 'ocean/preview-media/surface.m4a') }}" loop preload="none"></audio>
    <audio id="water-sound" src="{{ route('shop.maison.media', 'ocean/preview-media/underwater.m4a') }}" loop preload="none"></audio>
    <button class="sound-toggle" type="button" aria-pressed="false" data-on="{{ trans('landing.sound_on') }}" data-off="{{ trans('landing.sound_off') }}">{{ trans('landing.sound_on') }}</button>

    <header>
        <a class="brand" href="#surface">Maison P&amp;H</a>
        @php
            $landingBaseQuery = \Illuminate\Support\Arr::except(request()->query(), ['locale']);
            $landingViUrl = request()->url() . '?' . http_build_query(array_merge($landingBaseQuery, ['locale' => 'vi']));
            $landingEnUrl = request()->url() . '?' . http_build_query(array_merge($landingBaseQuery, ['locale' => 'en']));
        @endphp
        <nav>
            <a href="{{ $landingViUrl }}" lang="vi" hreflang="vi">VI</a> /
            <a href="{{ $landingEnUrl }}" lang="en" hreflang="en">EN</a>
        </nav>
        <a href="{{ route('shop.cabinet.index') }}">{{ trans('landing.explore') }} ↗</a>
    </header>

    <main>
        <section id="surface" aria-labelledby="title">
            <div class="copy">
                <h1 id="title">{{ trans('landing.hour') }} <i>{{ trans('landing.blue') }}</i></h1>
                <p>{{ trans('landing.intro') }}<br>{{ trans('landing.intro_end') }}</p>
            </div>
            <div class="plane target-plane">
                <button id="gem" aria-label="{{ trans('landing.gem_label') }}">
                    <span>{{ trans('landing.gem') }}</span>
                </button>
            </div>
            <p class="status" role="status"></p>
            <a href="#profondo" class="down">↓ &nbsp; {{ trans('landing.dive') }}</a>
        </section>

        <div class="crossing" aria-hidden="true"></div>

        <section class="chapter" id="profondo">
            <div>
                <p class="place">{{ trans('landing.surface') }}</p>
                <h2>Acqua di Giò<br><i>Profondo</i></h2>
                <p>{{ trans('landing.surface_story') }}</p>
                <a class="product" href="{{ $productUrls['PERFUME-0104'] ?? route('shop.cabinet.index') }}">
                    <img src="{{ asset('themes/shop/default/maison/ocean/acqua-di-gio-profondo.png') }}" alt="">
                    {{ trans('landing.discover') }} Profondo ↗
                </a>
            </div>
        </section>

        <section class="chapter" id="bleu">
            <div>
                <p class="place">{{ trans('landing.rift') }}</p>
                <h2>Bleu de <i>Chanel</i></h2>
                <p>{{ trans('landing.rift_story') }}</p>
                <a class="product" href="{{ $productUrls['PERFUME-0102'] ?? route('shop.cabinet.index') }}">
                    <img src="{{ asset('themes/shop/default/maison/ocean/bleu-de-chanel-parfum.png') }}" alt="">
                    {{ trans('landing.discover') }} Bleu de Chanel ↗
                </a>
            </div>
        </section>

        <section class="chapter" id="santal">
            <div>
                <p class="place">{{ trans('landing.floor') }}</p>
                <h2>Santal <i>33</i></h2>
                <p>{{ trans('landing.floor_story') }}</p>
                <a class="product" href="{{ $productUrls['PERFUME-0153'] ?? route('shop.cabinet.index') }}">
                    <img src="{{ asset('themes/shop/default/maison/ocean/le-labo-santal-33.png') }}" alt="">
                    {{ trans('landing.discover') }} Santal 33 ↗
                </a>
            </div>
        </section>
    </main>

    <footer>
        <a href="{{ route('shop.order_tracking.index') }}">{{ trans('perfume.tracking.title') }}</a>
        <span>Maison P&amp;H</span>
        <a href="{{ route('shop.cabinet.index') }}">{{ trans('landing.explore') }} ↗</a>
    </footer>
</body>
</html>
