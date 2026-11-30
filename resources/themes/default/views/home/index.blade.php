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
    <title>Giờ xanh · Maison P&amp;H</title>
    <meta name="title" content="{{ $channel->home_seo['meta_title'] ?? 'Giờ xanh · Maison P&H' }}">
    <meta name="description" content="{{ $channel->home_seo['meta_description'] ?? '' }}">
    <link rel="icon" sizes="16x16" href="{{ $channel->favicon_url ?? bagisto_asset('images/favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500&family=Lora:ital,wght@0,400;0,500;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/ocean/ocean-story.css') }}?v=6">
    <script defer src="{{ asset('themes/shop/default/maison/ocean/ocean-story.js') }}?v=4"></script>
    <script defer src="{{ asset('themes/shop/default/maison/ocean/ocean-audio.js') }}"></script>
</head>
<body>
    <div class="backdrop" aria-hidden="true">
        <div class="plane">
            <video id="idle" src="{{ route('shop.maison.media', 'ocean/preview-media/maison-ocean.mp4') }}" poster="{{ asset('themes/shop/default/maison/ocean/preview-media/surface.png') }}" muted loop playsinline></video>
            <video id="reveal" src="{{ route('shop.maison.media', 'ocean/preview-media/fracture.mp4') }}" muted playsinline preload="auto"></video>
            <video id="dive" src="{{ route('shop.maison.media', 'ocean/preview-media/submerge.mp4') }}" muted playsinline preload="auto"></video>
            <video id="bottle" src="{{ route('shop.maison.media', 'ocean/preview-media/bottle-loop.mp4') }}" muted loop playsinline preload="metadata"></video>
            <video id="shallow" src="{{ route('shop.maison.media', 'ocean/preview-media/shallow-loop.mp4') }}" muted loop playsinline preload="metadata"></video>
            <video id="approachRift" src="{{ route('shop.maison.media', 'ocean/approach-rift.mp4') }}" muted playsinline preload="metadata"></video>
            <video id="approachFloor" src="{{ route('shop.maison.media', 'ocean/approach-floor.mp4') }}" muted playsinline preload="metadata"></video>
            <video id="riseFloor" src="{{ route('shop.maison.media', 'ocean/rise-from-floor.mp4') }}" muted playsinline preload="metadata"></video>
            <video id="riseRift" src="{{ route('shop.maison.media', 'ocean/rise-from-rift.mp4') }}" muted playsinline preload="metadata"></video>
            <video id="riseSurface" src="{{ route('shop.maison.media', 'ocean/preview-media/rise-to-surface.mp4') }}" muted playsinline preload="metadata"></video>
            <video id="diveBottle" src="{{ route('shop.maison.media', 'ocean/preview-media/bottle-submerge.mp4') }}" muted playsinline preload="metadata"></video>
            <video id="riseBottle" src="{{ route('shop.maison.media', 'ocean/preview-media/rise-to-bottle.mp4') }}" muted playsinline preload="metadata"></video>
            <video id="rift" src="{{ route('shop.maison.media', 'ocean/rift-anchored.mp4') }}" muted loop playsinline preload="metadata"></video>
            <video id="floor" src="{{ route('shop.maison.media', 'ocean/floor-anchored.mp4') }}" muted loop playsinline preload="metadata"></video>
        </div>
        <div class="veil"></div>
    </div>

    <audio id="surface-sound" src="{{ route('shop.maison.media', 'ocean/preview-media/surface.m4a') }}" loop preload="none"></audio>
    <audio id="water-sound" src="{{ route('shop.maison.media', 'ocean/preview-media/underwater.m4a') }}" loop preload="none"></audio>
    <button class="sound-toggle" type="button" aria-pressed="false" aria-label="Âm thanh">Bật âm thanh</button>

    <header>
        <a class="brand" href="#surface">Maison P&amp;H</a>
        <a href="{{ route('shop.cabinet.index') }}">Ghé shop khám phá ↗</a>
    </header>

    <main>
        <section id="surface" aria-labelledby="title">
            <div class="copy">
                <h1 id="title">Giờ <i>xanh.</i></h1>
                <p>Giữa lòng biển đêm,<br>một mùi hương đang ngủ.</p>
            </div>
            <div class="plane target-plane">
                <button id="gem" aria-label="Chạm vào ngọc để khám phá Acqua di Giò Profondo">
                    <span>Chạm vào ngọc</span>
                </button>
            </div>
            <p class="status" role="status"></p>
            <a href="#profondo" class="down">↓ &nbsp; Lặn xuống</a>
        </section>

        <div class="crossing" aria-hidden="true"></div>

        <section class="chapter" id="profondo">
            <div>
                <p class="place">Ngay dưới mặt nước</p>
                <h2>Acqua di Giò<br><i>Profondo</i></h2>
                <p>Nhìn lên, mặt biển như một tấm bạc đang thở. Bọt sóng vừa tan trên cổ tay, hơi muối vẫn còn ở đó.</p>
                <a class="product" href="{{ $productUrls['PERFUME-0104'] ?? route('shop.cabinet.index') }}">
                    <img src="{{ asset('themes/shop/default/maison/ocean/acqua-di-gio-profondo.png') }}" alt="">
                    Khám phá Profondo ↗
                </a>
            </div>
        </section>

        <section class="chapter" id="bleu">
            <div>
                <p class="place">Trong khe đá</p>
                <h2>Bleu de <i>Chanel</i></h2>
                <p>Vệt trăng thu lại bằng bề ngang một ngón tay. Giữa hai vách đá, tiếng sóng xa dần. Một thoáng hương gỗ đi cùng ta qua khoảng tối.</p>
                <a class="product" href="{{ $productUrls['PERFUME-0102'] ?? route('shop.cabinet.index') }}">
                    <img src="{{ asset('themes/shop/default/maison/ocean/bleu-de-chanel-parfum.png') }}" alt="">
                    Khám phá Bleu de Chanel ↗
                </a>
            </div>
        </section>

        <section class="chapter" id="santal">
            <div>
                <p class="place">Dưới đáy biển</p>
                <h2>Santal <i>33</i></h2>
                <p>Một mẩu gỗ nằm yên dưới cát. Nước đã mài nhẵn từng góc cạnh, nhưng trong vân gỗ còn chút ấm của khu rừng cũ.</p>
                <a class="product" href="{{ $productUrls['PERFUME-0153'] ?? route('shop.cabinet.index') }}">
                    <img src="{{ asset('themes/shop/default/maison/ocean/le-labo-santal-33.png') }}" alt="">
                    Khám phá Santal 33 ↗
                </a>
            </div>
        </section>
    </main>

    <footer>
        <span>Maison P&amp;H</span>
        <a href="{{ route('shop.cabinet.index') }}">Ghé shop khám phá ↗</a>
    </footer>
</body>
</html>
