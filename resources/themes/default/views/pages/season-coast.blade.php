@inject('catalogService', 'App\Services\MaisonCatalogService')
@php
    $products = $catalogService->getCabinetCatalog()['bySku'];
    $seasons = ['winter' => [102, 117, 178], 'spring' => [132, 135, 140], 'summer' => [104, 116, 165], 'autumn' => [153, 115, 166]];
    $media = asset('themes/shop/default/maison');
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ trans('shop::atelier.coast-coast') }} · Maison P&amp;H</title>
    <link rel="stylesheet" href="{{ $media }}/css/season-coast.css?v=2">
    <script defer src="{{ $media }}/js/cutout-map.js"></script>
    <script defer src="{{ $media }}/js/season-coast.js?v=2"></script>
</head>
<body>
    <header><a class="wordmark" href="{{ route('shop.home.index') }}">Maison P&amp;H</a><nav><a href="?locale=vi" lang="vi">VI</a> / <a href="?locale=en" lang="en">EN</a><a class="shop" href="{{ route('shop.cabinet.index') }}">{{ trans('shop::atelier.coast-store') }} ↗</a></nav></header>
    <main>
        <section class="hero" aria-label="{{ trans('shop::atelier.coast-coast') }}">
            <div class="camera" aria-hidden="true"><div class="film">
                @foreach ($seasons as $season => $ids)
                    <div class="face" @if (!$loop->first) hidden @endif>
                        @if ($loop->first)
                            <video muted playsinline loop preload="metadata" poster="{{ $media }}/ocean/coast/surface.jpg" src="{{ $media }}/ocean/coast/surface.mp4"></video>
                        @else
                            <video muted playsinline loop preload="metadata" poster="{{ $media }}/media/coast-{{ $season }}.webp" src="{{ $media }}/media/coast-{{ $season }}.mp4"></video>
                        @endif
                    </div>
                @endforeach
            </div></div>
            <div class="hero-copy" aria-live="polite">
                <p>{{ trans('shop::atelier.coast-coast') }}</p>
                @foreach ($seasons as $season => $ids)
                    <h1 data-season-heading @if (!$loop->first) hidden @endif>{{ trans('shop::atelier.'.$season) }}<span>.</span></h1>
                @endforeach
            </div>
            <div class="controls">
                <button data-step="-1" aria-label="{{ trans('shop::atelier.coast-previous') }}">←</button>
                <span id="position">01 / 04</span>
                <button data-step="1" aria-label="{{ trans('shop::atelier.coast-next') }}">→</button>
            </div>
        </section>
        @foreach ($seasons as $season => $ids)
            <section class="collection" data-season="{{ $season }}" @if (!$loop->first) hidden @endif>
                <div class="story"><div><small>{{ trans('shop::atelier.coast-collection') }} · {{ trans('shop::atelier.'.$season) }}</small><h2>{{ trans('shop::atelier.coast-'.$season.'-title') }}</h2></div><p>{{ trans('shop::atelier.coast-'.$season.'-story') }}</p></div>
                <div class="products">
                    @foreach ($ids as $id)
                        @php($product = $products[sprintf('PERFUME-%04d', $id)] ?? null)
                        @if ($product)
                            <a href="{{ $product['url'] }}"><div class="shelf"><img loading="lazy" data-sku="{{ $product['sku'] }}" src="{{ $product['image'] }}" alt=""></div><small>{{ $product['brand'] }}</small><h3>{{ $product['fullName'] }}</h3><span>{{ core()->currency($product['price']) }} ↗</span></a>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach
    </main>
</body>
</html>
