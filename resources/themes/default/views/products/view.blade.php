@inject ('maisonCatalogService', 'App\Services\MaisonCatalogService')
@inject ('maisonGiftService', 'App\Services\MaisonGiftService')

@php
    $channel = core()->getCurrentChannel();
    $productBaseImage = product_image()->getProductBaseImage($product);
    $minimalPrice = (float) ($product->getTypeInstance()->getMinimalPrice() ?? $product->price ?? 0);

    $shippingInfo = $maisonCatalogService->getShippingConfig();
    $catalog = $maisonCatalogService->getCabinetCatalog();
    $bagistoProducts = $catalog['bySku'];
    $counts = $catalog['counts'];
    $decantProduct = $maisonCatalogService->getDecantForSku((string) $product->sku, $bagistoProducts);
    $eavAttributes = $maisonCatalogService->getProductAttributes($product);
    $productDossier = $maisonCatalogService->parseProductDossier($product, $eavAttributes);
    $giftTiers = $maisonGiftService->getTiers();
    $maisonI18n = $maisonCatalogService->getFrontendI18n();
    $baseQuery = \Illuminate\Support\Arr::except(request()->query(), ['locale']);
    $viUrl = request()->url().'?'.http_build_query(array_merge($baseQuery, ['locale' => 'vi']));
    $enUrl = request()->url().'?'.http_build_query(array_merge($baseQuery, ['locale' => 'en']));

    $currentProductData = [
        'id'               => $product->id,
        'sku'              => $product->sku,
        'name'             => $product->name,
        'price'            => $minimalPrice,
        'baseImage'        => $productBaseImage['large_image_url'] ?? $productBaseImage['medium_image_url'] ?? '',
        'shortDescription' => trim(strip_tags((string) $product->short_description)),
        'description'      => trim(strip_tags((string) $product->description)),
        'inStock'          => $bagistoProducts[$product->sku]['inStock'] ?? $product->isSaleable(),
        'decantProduct'    => $decantProduct,
        'brand'            => $eavAttributes['brand'],
        'capacity'         => $eavAttributes['capacity'],
        'concentration'    => $eavAttributes['concentration'],
        'fragranceFamily'  => $eavAttributes['fragranceFamily'],
        'dossier'          => $productDossier,
    ];
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ core()->getCurrentLocale()->direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ trim($product->meta_title) !== '' ? $product->meta_title : $product->name }} · Maison P&amp;H</title>
    <meta name="description" content="{{ trim($product->meta_description) !== '' ? $product->meta_description : \Illuminate\Support\Str::limit(strip_tags($product->description), 120, '') }}">
    <meta name="keywords" content="{{ $product->meta_keywords }}">
    <link rel="icon" sizes="16x16" href="{{ $channel->favicon_url ?? bagisto_asset('images/favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/shop-shell.css') }}?v=mobile3">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/product-detail-demo.css') }}?v=5">
    <script>
        window.MAISON_BAGISTO = {
            locale: '{{ app()->getLocale() }}',
            csrfToken: '{{ csrf_token() }}',
            searchUrl: '{{ route('shop.search.index') }}',
            cartPageUrl: '{{ route('shop.checkout.cart.index') }}',
            checkoutUrl: '{{ route('shop.checkout.onepage.index') }}',
            cartIndexUrl: '{{ route('shop.api.checkout.cart.index') }}',
            cartStoreUrl: '{{ route('shop.api.checkout.cart.store') }}',
            cartUpdateUrl: '{{ route('shop.api.checkout.cart.update') }}',
            cartDestroyUrl: '{{ route('shop.api.checkout.cart.destroy') }}',
            subscriptionUrl: '{{ route('shop.maison.subscription') }}',
            shippingInfo: @json($shippingInfo),
            giftTiers: @json($giftTiers),
            i18n: @json($maisonI18n),
            dbItems: @json($catalog['items']),
            products: @json($bagistoProducts),
            currentProduct: @json($currentProductData)
        };
    </script>
    <script defer src="{{ asset('themes/shop/default/maison/js/catalog-data.js') }}?v=4"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/cutout-map.js') }}?v=2"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/shop-shell.js') }}?v=mobile2"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/product-detail-bagisto.js') }}?v=9"></script>
</head>
<body id="top">
    <div class="grain" aria-hidden="true"></div>

    <header class="maison-header">
        <div class="maison-ribbon">
            <span>MAISON P&amp;H · <strong>PARFUMERIE DE NICHE &amp; COUTURE</strong></span>
            <span>
                <a href="{{ route('shop.search.index') }}">{{ trans('shop::maison.cabinet.ribbon.all-products') }}</a> ·
                @auth('customer')
                    <a href="{{ route('shop.customers.account.index') }}">{{ auth()->guard('customer')->user()->first_name }}</a>
                @else
                    <a href="{{ route('shop.customer.session.index') }}">{{ trans('shop::maison.cabinet.ribbon.sign-in') }}</a>
                @endauth
                · <a href="{{ route('shop.checkout.cart.index') }}">{{ trans('shop::maison.cabinet.ribbon.cart') }}</a>
                · <a href="{{ route('shop.order_tracking.index') }}">{{ trans('shop::maison.cabinet.ribbon.order-tracking') }}</a>
                · <a href="{{ $viUrl }}" @style(['font-weight: 700; color: #faf0d4;' => app()->getLocale() === 'vi'])>VI</a> / <a href="{{ $enUrl }}" @style(['font-weight: 700; color: #faf0d4;' => app()->getLocale() === 'en'])>EN</a>
            </span>
        </div>
        <div class="maison-nav">
            <button type="button" class="mobile-menu-btn" id="mobile-menu-btn" aria-controls="nav-links" aria-expanded="false" aria-label="{{ trans('shop::maison.cabinet.nav.open-menu-aria') }}">☰</button>
            <nav class="nav-links" id="nav-links" aria-label="{{ trans('shop::maison.cabinet.nav.main-aria') }}">
                <a href="{{ route('shop.cabinet.index') }}#collection">{{ trans('shop::maison.cabinet.nav.cabinet') }}</a>
                <a href="{{ route('shop.maison.about') }}">{{ trans('shop::maison.cabinet.nav.about') }}</a>
                <a href="#dossier">{{ trans('shop::maison.cabinet.nav.dossier') }}</a>
                <div class="mobile-nav-extra">
                    <a href="{{ route('shop.search.index') }}">{{ trans('shop::maison.cabinet.ribbon.all-products') }}</a>
                    <a href="{{ route('shop.order_tracking.index') }}">{{ trans('shop::maison.cabinet.ribbon.order-tracking') }}</a>
                    <div><a href="{{ $viUrl }}" lang="vi" hreflang="vi">VI</a> / <a href="{{ $enUrl }}" lang="en" hreflang="en">EN</a></div>
                </div>
            </nav>

            <a class="brand-crest" href="{{ route('shop.cabinet.index') }}">
                <div class="brand-crest-top">
                    <svg class="brand-crest-mark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                        <path d="M12 2L19 9L12 22L5 9L12 2Z" />
                        <path d="M5 9H19" />
                        <path d="M12 2V22" />
                    </svg>
                    <span class="brand-wordmark">Maison <span>P&amp;H</span></span>
                </div>
                <span class="brand-sub">Atelier de Parfums</span>
            </a>

            <div class="nav-actions">
                <button type="button" class="action-search" data-open-search aria-label="{{ trans('shop::maison.cabinet.nav.search-aria') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="M20 20L16.2 16.2" />
                    </svg>
                    <span>{{ trans('shop::maison.cabinet.nav.search-label') }}</span>
                    <kbd>⌘K</kbd>
                </button>
                @include('shop::partials.maison-account-action')
                <button type="button" class="action-bag" data-open-cart aria-label="{{ trans('shop::maison.cabinet.nav.bag-aria') }}">
                    <span>{{ trans('shop::maison.cabinet.nav.bag-label') }}</span>
                    <span class="bag-count">0</span>
                </button>
            </div>
        </div>
    </header>

    <main>
        <nav class="breadcrumb" aria-label="{{ trans('shop::maison.pdp.breadcrumb-aria') }}">
            <a href="{{ route('shop.cabinet.index') }}">{{ trans('shop::maison.cabinet.nav.cabinet') }}</a>
            <span>/</span>
            <a id="bc-category" href="{{ route('shop.cabinet.index') }}#collection">{{ trans('shop::maison.pdp.breadcrumb-collection') }}</a>
            <span>/</span>
            <strong id="bc-name">{{ $product->name }}</strong>
        </nav>

        <section class="product" id="fragrance">
            <div class="visual">
                <div class="image-frame" id="image-frame">
                    <div class="spotlight"></div>
                    <span class="zoom-badge" id="zoom-badge" hidden>{{ trans('shop::maison.pdp.zoom-badge') }}</span>
                    <div id="bottle-stage-inner" class="bottle-stage-inner">
                        <img id="hero-bottle" src="{{ $productBaseImage['large_image_url'] ?? '' }}" data-placeholder="{{ product_image()->getPlaceholderUrl('large') }}" alt="{{ $product->name }}">
                    </div>
                </div>
                <div class="shelf"><span></span></div>
                <div class="gallery" role="group" aria-label="{{ trans('shop::maison.pdp.gallery-aria') }}">
                    <button type="button" class="thumb selected" data-mode="bottle" aria-label="{{ trans('shop::maison.pdp.thumb-bottle-aria') }}">
                        <img id="thumb-bottle-img" src="{{ $productBaseImage['small_image_url'] ?? '' }}" alt="">
                    </button>
                    <button type="button" class="thumb" data-mode="box" aria-label="{{ trans('shop::maison.pdp.thumb-box-aria') }}">
                        <img id="thumb-box-img" src="{{ $productBaseImage['small_image_url'] ?? '' }}" alt="">
                    </button>
                    <button type="button" class="thumb detail-thumb" data-mode="macro" aria-label="{{ trans('shop::maison.pdp.thumb-macro-aria') }}">
                        {{ trans('shop::maison.pdp.thumb-macro-line-1') }}<br>{{ trans('shop::maison.pdp.thumb-macro-line-2') }}
                    </button>
                </div>
            </div>

            <div class="buy">
                <p class="eyebrow"><span></span> <em id="p-eyebrow">MAISON P&amp;H</em></p>
                <h1 id="p-title">{{ $product->name }}</h1>
                <p class="subtitle" id="p-subtitle"></p>
                <p class="description" id="p-description"></p>

                <div class="notes" id="p-notes"></div>

                <div class="rule"></div>

                <div class="size-label">
                    <span>{{ trans('shop::maison.pdp.size-label') }}</span>
                    <span>{{ trans('shop::maison.pdp.size-hint') }}</span>
                </div>
                <div class="sizes" id="p-sizes"></div>

                <div class="price-line">
                    <span>{{ trans('shop::maison.pdp.price-label') }}</span>
                    <strong id="p-price">{{ core()->currency($minimalPrice) }}</strong>
                </div>

                <div class="purchase">
                    <div class="quantity">
                        <button type="button" id="minus" aria-label="{{ trans('shop::maison.pdp.qty-decrease-aria') }}">−</button>
                        <span id="quantity">1</span>
                        <button type="button" id="plus" aria-label="{{ trans('shop::maison.pdp.qty-increase-aria') }}">+</button>
                    </div>
                    <button type="button" id="add" @disabled(! $currentProductData['inStock']) data-order="{{ trans('shop::app.products.view.add-to-cart') }}" data-unavailable="{{ trans('shop::maison.unavailable') }}">
                        <span data-order-label>{{ $currentProductData['inStock'] ? trans('shop::app.products.view.add-to-cart') : trans('shop::maison.unavailable') }}</span>
                        <span>↗</span>
                    </button>
                </div>

                <div class="guarantees">
                    <span>{{ trans('shop::maison.pdp.guarantee-authentic') }}</span>
                    <span>{{ trans('shop::maison.pdp.guarantee-packaging') }}</span>
                    <span>@include('shop::partials.maison-shipping-label')</span>
                </div>
            </div>
        </section>

        <section class="story" id="story">
            <div class="story-intro">
                <p class="eyebrow"><span></span> {{ trans('shop::maison.pdp.story-eyebrow') }}</p>
                <h2>{{ trans('shop::maison.pdp.story-title-line-1') }}<br>{{ trans('shop::maison.pdp.story-title-prefix') }} <i>{{ trans('shop::maison.pdp.story-title-italic') }}</i></h2>
            </div>
            <div class="chapters" id="p-chapters"></div>
        </section>

        <section class="dossier" id="dossier"></section>

        <section class="related" id="related">
            <div class="related-head">
                <div>
                    <p class="overline">{{ trans('shop::maison.pdp.related-overline') }}</p>
                    <h2>{{ trans('shop::maison.pdp.related-title') }}</h2>
                </div>
                <a href="{{ route('shop.cabinet.index') }}#collection">{{ trans('shop::maison.pdp.related-view-all', ['count' => $counts['all']]) }}</a>
            </div>
            <div class="related-shelf" id="related-shelf"></div>
        </section>
    </main>

    @include('shop::partials.maison-footer')
    @include('shop::partials.maison-overlays')
</body>
</html>
