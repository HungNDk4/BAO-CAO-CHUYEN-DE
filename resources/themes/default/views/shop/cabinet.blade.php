@inject ('maisonCatalogService', 'App\Services\MaisonCatalogService')

@php
    $channel = core()->getCurrentChannel();
    $shippingInfo = $maisonCatalogService->getShippingConfig();
    $catalog = $maisonCatalogService->getCabinetCatalog();
    $bagistoProducts = $catalog['bySku'];
    $counts = $catalog['counts'];
    $baseQuery = \Illuminate\Support\Arr::except(request()->query(), ['locale']);
    $viUrl = request()->url().'?'.http_build_query(array_merge($baseQuery, ['locale' => 'vi']));
    $enUrl = request()->url().'?'.http_build_query(array_merge($baseQuery, ['locale' => 'en']));

    $localizedGiftTiers = [
        [
            'minAmount' => 1,
            'badge' => trans('shop::maison.gifts.tier-1-badge'),
            'title' => trans('shop::maison.gifts.tier-1-title'),
            'items' => [
                trans('shop::maison.gifts.tier-1-item-1'),
                trans('shop::maison.gifts.tier-1-item-2'),
                trans('shop::maison.gifts.tier-1-item-3'),
            ],
        ],
        [
            'minAmount' => 2500000,
            'badge' => trans('shop::maison.gifts.tier-2-badge'),
            'title' => trans('shop::maison.gifts.tier-2-title'),
            'items' => [
                trans('shop::maison.gifts.tier-2-item-1'),
                trans('shop::maison.gifts.tier-2-item-2'),
                trans('shop::maison.gifts.tier-2-item-3'),
            ],
        ],
        [
            'minAmount' => 5000000,
            'badge' => trans('shop::maison.gifts.tier-3-badge'),
            'title' => trans('shop::maison.gifts.tier-3-title'),
            'items' => [
                trans('shop::maison.gifts.tier-3-item-1'),
                trans('shop::maison.gifts.tier-3-item-2'),
                trans('shop::maison.gifts.tier-3-item-3'),
            ],
        ],
        [
            'minAmount' => 10000000,
            'badge' => trans('shop::maison.gifts.tier-4-badge'),
            'title' => trans('shop::maison.gifts.tier-4-title'),
            'items' => [
                trans('shop::maison.gifts.tier-4-item-1'),
                trans('shop::maison.gifts.tier-4-item-2'),
                trans('shop::maison.gifts.tier-4-item-3'),
            ],
        ],
    ];

    $maisonI18n = [
        'categories' => [
            'curated' => trans('shop::maison.categories.curated'),
        ],
        'catalog' => [
            'resultAll' => trans('shop::maison.cabinet.catalog.result-all'),
            'resultFiltered' => trans('shop::maison.cabinet.catalog.result-filtered'),
        ],
        'spotlight' => [
            'authentic' => trans('shop::maison.cabinet.spotlight.authentic'),
            'topNotes' => trans('shop::maison.cabinet.spotlight.top-notes'),
            'heartNotes' => trans('shop::maison.cabinet.spotlight.heart-notes'),
            'baseNotes' => trans('shop::maison.cabinet.spotlight.base-notes'),
            'fragranceFamily' => trans('shop::maison.cabinet.spotlight.fragrance-family'),
            'concentration' => trans('shop::maison.cabinet.spotlight.concentration'),
            'volume' => trans('shop::maison.cabinet.spotlight.volume'),
            'standard' => trans('shop::maison.cabinet.spotlight.standard'),
            'addToBag' => trans('shop::maison.cabinet.spotlight.add-to-bag'),
            'unavailable' => trans('shop::maison.cabinet.spotlight.unavailable'),
            'viewDetails' => trans('shop::maison.cabinet.spotlight.view-details'),
        ],
        'search' => [
            'empty' => trans('shop::maison.cabinet.search.empty'),
        ],
        'cart' => [
            'emptyTitle' => trans('shop::maison.cabinet.cart.empty-title'),
            'emptySubtitle' => trans('shop::maison.cabinet.cart.empty-subtitle'),
            'decreaseAria' => trans('shop::maison.cabinet.cart.decrease-aria'),
            'increaseAria' => trans('shop::maison.cabinet.cart.increase-aria'),
            'remove' => trans('shop::maison.cabinet.cart.remove'),
        ],
        'shipping' => [
            'standardTitle' => trans('shop::maison.shipping.standard-title'),
            'perUnit' => trans('shop::maison.shipping.per-unit'),
            'perOrder' => trans('shop::maison.shipping.per-order'),
            'calculatedAtCheckout' => trans('shop::maison.shipping.calculated-at-checkout'),
            'unlockedPrefix' => trans('shop::maison.shipping.unlocked-prefix'),
            'unlockedStrong' => trans('shop::maison.shipping.unlocked-strong'),
            'freeThreshold' => trans('shop::maison.shipping.free-threshold'),
            'remainPrefix' => trans('shop::maison.shipping.remain-prefix'),
            'remainSuffix' => trans('shop::maison.shipping.remain-suffix'),
        ],
        'gifts' => [
            'unlocked' => trans('shop::maison.gifts.unlocked'),
            'defaultHeading' => trans('shop::maison.gifts.default-heading'),
            'upgradeHint' => trans('shop::maison.gifts.upgrade-hint'),
        ],
        'shell' => [
            'defaultHoverNote' => trans('shop::maison.shell.default-hover-note'),
            'toastUnavailable' => trans('shop::maison.shell.toast-unavailable'),
            'toastAddedCart' => trans('shop::maison.shell.toast-added-cart'),
            'toastAddFailed' => trans('shop::maison.shell.toast-add-failed'),
            'toastCartNetworkError' => trans('shop::maison.shell.toast-cart-network-error'),
            'toastAddedBagVariant' => trans('shop::maison.shell.toast-added-bag-variant'),
            'toastRemoveFailed' => trans('shop::maison.shell.toast-remove-failed'),
            'toastQtyExceeded' => trans('shop::maison.shell.toast-qty-exceeded'),
            'toastCheckoutEmpty' => trans('shop::maison.shell.toast-checkout-empty'),
            'toastCheckoutDemo' => trans('shop::maison.shell.toast-checkout-demo'),
            'toastNewsletterSubscribed' => trans('shop::maison.shell.toast-newsletter-subscribed'),
            'toastNewsletterInvalid' => trans('shop::maison.shell.toast-newsletter-invalid'),
            'toastConnectionError' => trans('shop::maison.shell.toast-connection-error'),
            'toastNewsletterDemo' => trans('shop::maison.shell.toast-newsletter-demo'),
        ],
    ];
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ core()->getCurrentLocale()->direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ trans('shop::maison.cabinet.page-title') }}</title>
    <link rel="icon" sizes="16x16" href="{{ $channel->favicon_url ?? bagisto_asset('images/favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/shop-shell.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/shop-home-demo.css') }}?v=8">
    @if (! empty($categories))
        <script>
            localStorage.setItem('categories', JSON.stringify(@json($categories)));
        </script>
    @endif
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
            giftTiers: @json($localizedGiftTiers),
            i18n: @json($maisonI18n),
            dbItems: @json($catalog['items']),
            products: @json($bagistoProducts)
        };
    </script>
    <script defer src="{{ asset('themes/shop/default/maison/js/catalog-data.js') }}?v=4"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/cutout-map.js') }}?v=2"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/shop-shell.js') }}?v=9"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/shop-home-demo.js') }}?v=11"></script>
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
                · <a href="{{ $viUrl }}" @style(['font-weight: 700; color: #ead2a1;' => app()->getLocale() === 'vi'])>VI</a> / <a href="{{ $enUrl }}" @style(['font-weight: 700; color: #ead2a1;' => app()->getLocale() === 'en'])>EN</a>
            </span>
        </div>
        <div class="maison-nav">
            <button type="button" class="mobile-menu-btn" id="mobile-menu-btn" aria-label="{{ trans('shop::maison.cabinet.nav.open-menu-aria') }}">☰</button>
            <nav class="nav-links" id="nav-links" aria-label="{{ trans('shop::maison.cabinet.nav.main-aria') }}">
                <a href="#collection" class="active">{{ trans('shop::maison.cabinet.nav.cabinet') }}</a>
                <a href="#mood">{{ trans('shop::maison.cabinet.nav.mood') }}</a>
                <a href="{{ route('shop.maison.about') }}">{{ trans('shop::maison.cabinet.nav.about') }}</a>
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
        <section class="intro">
            <video class="hero-video" muted loop playsinline preload="metadata" poster="{{ asset('themes/shop/default/maison/media/surface.png') }}" aria-hidden="true">
                <source src="{{ route('shop.maison.media', 'media/maison-ocean.mp4') }}" type="video/mp4">
            </video>
            <div class="hero-veil" aria-hidden="true"></div>
            <div class="intro-grid">
                <div class="intro-text">
                    <p class="overline">{{ trans('shop::maison.cabinet.hero.overline') }}</p>
                    <h1>{{ trans('shop::maison.cabinet.hero.title-line-1') }}<br>{{ trans('shop::maison.cabinet.hero.title-line-2') }} <i>{{ trans('shop::maison.cabinet.hero.title-italic') }}</i></h1>
                    <p class="intro-lead">{{ trans('shop::maison.cabinet.hero.lead') }}</p>
                    <div class="intro-cta">
                        <a class="discover-btn" href="#collection">{{ trans('shop::maison.cabinet.hero.discover-cta') }} <span>↓</span></a>
                        <a class="ocean-link" href="{{ route('shop.home.index') }}">{{ trans('shop::maison.cabinet.hero.ocean-cta') }}</a>
                    </div>
                </div>
            </div>
        </section>

        <section class="signature" aria-labelledby="signature-title">
            <div class="signature-image">
                <span class="signature-coordinate">{{ trans('shop::maison.cabinet.signature.coordinate') }}</span>
                <span class="signature-ripple ripple-one"></span>
                <span class="signature-ripple ripple-two"></span>
                <img src="{{ asset('themes/shop/default/maison/media/profondo-bottle.png') }}" alt="Acqua di Giò Profondo">
                <span class="signature-reflection"></span>
            </div>
            <div class="signature-copy">
                <p class="overline">{{ trans('shop::maison.cabinet.signature.overline') }}</p>
                <h2 id="signature-title">{{ trans('shop::maison.cabinet.signature.title-line-1') }}<br>{{ trans('shop::maison.cabinet.signature.title-line-2') }} <i>Profondo.</i></h2>
                <p>{{ trans('shop::maison.cabinet.signature.body') }}</p>
                <div class="signature-note"><span>{{ trans('shop::maison.cabinet.signature.note-1') }}</span><span>·</span><span>{{ trans('shop::maison.cabinet.signature.note-2') }}</span><span>·</span><span>{{ trans('shop::maison.cabinet.signature.note-3') }}</span></div>
                <a href="{{ $bagistoProducts['PERFUME-0104']['url'] ?? route('shop.search.index', ['query' => 'Profondo']) }}" class="signature-link">{{ trans('shop::maison.cabinet.signature.cta') }} <span>↗</span></a>
            </div>
            <span class="signature-waterline" aria-hidden="true"></span>
        </section>

        <section class="duet" aria-labelledby="duet-title">
            <header class="duet-heading">
                <p class="overline">{{ trans('shop::maison.cabinet.duet.overline') }}</p>
                <h2 id="duet-title">{{ trans('shop::maison.cabinet.duet.title-prefix') }} <i>{{ trans('shop::maison.cabinet.duet.title-italic') }}</i></h2>
                <p>{{ trans('shop::maison.cabinet.duet.lead') }}</p>
            </header>
            <div class="duet-products">
                <a href="{{ $bagistoProducts['PERFUME-0102']['url'] ?? route('shop.search.index', ['query' => 'Bleu de Chanel']) }}" class="duet-product bleu">
                    <span class="duet-number">02</span>
                    <span class="duet-glow"></span>
                    <img src="{{ asset('themes/shop/default/maison/media/bleu-bottle.png') }}" alt="Bleu de Chanel Parfum">
                    <span class="duet-info"><span class="duet-brand">CHANEL · PARFUM</span><strong>Bleu de Chanel</strong><span>{{ trans('shop::maison.cabinet.duet.bleu-caption') }}</span></span>
                </a>
                <a href="{{ $bagistoProducts['PERFUME-0153']['url'] ?? route('shop.search.index', ['query' => 'Santal 33']) }}" class="duet-product santal">
                    <span class="duet-number">03</span>
                    <span class="duet-glow"></span>
                    <img src="{{ asset('themes/shop/default/maison/media/santal-bottle.png') }}" alt="Le Labo Santal 33">
                    <span class="duet-info"><span class="duet-brand">LE LABO · EAU DE PARFUM</span><strong>Santal 33</strong><span>{{ trans('shop::maison.cabinet.duet.santal-caption') }}</span></span>
                </a>
            </div>
            <span class="duet-seam" aria-hidden="true"></span>
        </section>

        <section class="catalog" id="collection">
            <div class="cabinet-bg-stage" aria-hidden="true">
                <video id="cabinet-bg-video" class="cabinet-bg-video" muted playsinline preload="metadata">
                    <source src="{{ route('shop.maison.media', 'media/cabinet-bg.mp4') }}#t=11" type="video/mp4">
                </video>
            </div>
            <div class="cabinet-bg-veil" aria-hidden="true"></div>
            <div class="catalog-head">
                <div>
                    <p class="overline">{{ trans('shop::maison.cabinet.catalog.overline') }}</p>
                    <h2>{{ trans('shop::maison.cabinet.catalog.title') }}</h2>
                </div>
                <div class="catalog-controls">
                    <label class="inline-search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="M20 20L16.2 16.2" />
                        </svg>
                        <input id="cabinet-search" type="search" placeholder="{{ trans('shop::maison.cabinet.catalog.search-placeholder') }}" aria-label="{{ trans('shop::maison.cabinet.catalog.search-aria') }}">
                    </label>
                    <span class="result" id="result-count">{{ trans('shop::maison.cabinet.catalog.result-all', ['count' => $counts['all']]) }}</span>
                </div>
            </div>

            <div class="filters">
                <div class="tabs" role="tablist" aria-label="{{ trans('shop::maison.cabinet.catalog.tabs-aria') }}">
                    <button type="button" class="active" data-filter="all">{{ trans('shop::maison.categories.all') }} <small>{{ $counts['all'] }}</small></button>
                    <button type="button" data-filter="men">{{ trans('shop::maison.categories.men') }} <small>{{ $counts['men'] }}</small></button>
                    <button type="button" data-filter="women">{{ trans('shop::maison.categories.women') }} <small>{{ $counts['women'] }}</small></button>
                    <button type="button" data-filter="niche">{{ trans('shop::maison.categories.niche') }} <small>{{ $counts['niche'] }}</small></button>
                    <button type="button" data-filter="decant">{{ trans('shop::maison.categories.decant') }} <small>{{ $counts['decant'] }}</small></button>
                </div>
                <div class="filter-right">
                    <span class="active-mood-pill" id="active-mood-pill" hidden>
                        {{ trans('shop::maison.cabinet.catalog.mood-prefix') }} <strong id="active-mood-label"></strong>
                        <button type="button" id="clear-mood" aria-label="{{ trans('shop::maison.cabinet.catalog.clear-mood-aria') }}">✕</button>
                    </span>
                    <a href="#mood">{{ trans('shop::maison.cabinet.catalog.mood-link') }} <span>↗</span></a>
                </div>
            </div>

            <div class="vitrine-wrap" id="vitrine-wrap">
                <div class="vitrine-stage" id="vitrine-stage" tabindex="0" aria-roledescription="carousel" aria-label="{{ trans('shop::maison.cabinet.catalog.vitrine-aria') }}">
                    <button type="button" class="vitrine-nav vitrine-prev" id="vitrine-prev" aria-label="{{ trans('shop::maison.cabinet.catalog.prev-aria') }}">‹</button>
                    <div class="vitrine-arc" id="vitrine-arc"></div>
                    <button type="button" class="vitrine-nav vitrine-next" id="vitrine-next" aria-label="{{ trans('shop::maison.cabinet.catalog.next-aria') }}">›</button>
                    <div class="vitrine-pedestal" aria-hidden="true"></div>
                </div>

                <div class="vitrine-spotlight" id="vitrine-spotlight" aria-live="polite"></div>

                <div class="vitrine-dial" id="vitrine-dial">
                    <span class="dial-edge" id="dial-start">01</span>
                    <div class="dial-track-wrap">
                        <input type="range" id="vitrine-slider" min="0" max="0" value="0" step="1" aria-label="{{ trans('shop::maison.cabinet.catalog.dial-aria') }}">
                        <div class="dial-ticks" id="dial-ticks" aria-hidden="true"></div>
                    </div>
                    <span class="dial-counter" id="dial-counter">01 / 01</span>
                </div>
            </div>
            <p class="empty" id="empty-state" hidden>{{ trans('shop::maison.cabinet.catalog.empty') }}</p>
        </section>

        <section class="mood" id="mood">
            <div class="mood-head">
                <p class="overline">{{ trans('shop::maison.cabinet.mood.overline') }}</p>
                <h2>{{ trans('shop::maison.cabinet.mood.title-line-1') }}<br><i>{{ trans('shop::maison.cabinet.mood.title-italic') }}</i></h2>
                <p class="mood-desc">{{ trans('shop::maison.cabinet.mood.desc') }}</p>
            </div>
            <div class="mood-list">
                <button type="button" data-mood="biển" data-label="{{ trans('shop::maison.cabinet.mood.sea-label') }}">
                    <span>{{ trans('shop::maison.cabinet.mood.sea-label') }}</span>
                    <small>{{ trans('shop::maison.cabinet.mood.sea-notes') }}</small>
                </button>
                <button type="button" data-mood="hoa" data-label="{{ trans('shop::maison.cabinet.mood.floral-label') }}">
                    <span>{{ trans('shop::maison.cabinet.mood.floral-label') }}</span>
                    <small>{{ trans('shop::maison.cabinet.mood.floral-notes') }}</small>
                </button>
                <button type="button" data-mood="gỗ" data-label="{{ trans('shop::maison.cabinet.mood.wood-label') }}">
                    <span>{{ trans('shop::maison.cabinet.mood.wood-label') }}</span>
                    <small>{{ trans('shop::maison.cabinet.mood.wood-notes') }}</small>
                </button>
                <button type="button" data-mood="vani" data-label="{{ trans('shop::maison.cabinet.mood.vanilla-label') }}">
                    <span>{{ trans('shop::maison.cabinet.mood.vanilla-label') }}</span>
                    <small>{{ trans('shop::maison.cabinet.mood.vanilla-notes') }}</small>
                </button>
                <button type="button" data-mood="khói" data-label="{{ trans('shop::maison.cabinet.mood.smoke-label') }}">
                    <span>{{ trans('shop::maison.cabinet.mood.smoke-label') }}</span>
                    <small>{{ trans('shop::maison.cabinet.mood.smoke-notes') }}</small>
                </button>
            </div>
        </section>

        <section class="story" id="story">
            <video class="story-ambient-video" muted loop playsinline preload="metadata" poster="{{ asset('themes/shop/default/maison/media/maison-rock-reference.png') }}" aria-hidden="true">
                <source src="{{ route('shop.maison.media', 'media/shallow-loop.mp4') }}" type="video/mp4">
            </video>
            <div class="reveal">
                <p class="overline">{{ trans('shop::maison.cabinet.story.overline') }}</p>
                <h2>{{ trans('shop::maison.cabinet.story.title-line-1') }}<br>{{ trans('shop::maison.cabinet.story.title-prefix') }} <i>{{ trans('shop::maison.cabinet.story.title-italic') }}</i></h2>
                <p>{{ trans('shop::maison.cabinet.story.body') }}</p>
                <a href="{{ route('shop.home.index') }}">{{ trans('shop::maison.cabinet.story.cta') }}</a>
            </div>
            <div class="story-image reveal" style="--reveal-delay:100ms">
                <img src="{{ asset('themes/shop/default/maison/media/maison-rock-reference.png') }}" alt="{{ trans('shop::maison.cabinet.story.image-alt') }}">
            </div>
        </section>
    </main>

    <footer class="maison-footer">
        <div class="footer-grid">
            <div class="footer-brand">
                <a class="brand-crest" href="#top">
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
                <p class="footer-manifesto">{{ trans('shop::maison.cabinet.footer.manifesto', ['count' => $counts['all']]) }}</p>
                <div class="footer-badges">
                    <span>{{ trans('shop::maison.cabinet.footer.badge-authentic') }}</span>
                    <span>{{ trans('shop::maison.cabinet.footer.badge-packaging') }}</span>
                    <span>@include('shop::partials.maison-shipping-label')</span>
                </div>
            </div>

            <div class="footer-col">
                <h3>{{ trans('shop::maison.cabinet.footer.collections-title') }}</h3>
                <ul class="footer-links">
                    <li><a href="#collection">{{ trans('shop::maison.cabinet.footer.cabinet-link', ['count' => $counts['all']]) }}</a></li>
                    <li><a href="#collection" onclick="document.querySelector('[data-filter=men]')?.click()">{{ trans('shop::maison.cabinet.footer.men-link') }}</a></li>
                    <li><a href="#collection" onclick="document.querySelector('[data-filter=women]')?.click()">{{ trans('shop::maison.cabinet.footer.women-link') }}</a></li>
                    <li><a href="#collection" onclick="document.querySelector('[data-filter=niche]')?.click()">{{ trans('shop::maison.cabinet.footer.niche-link') }}</a></li>
                    <li><a href="#collection" onclick="document.querySelector('[data-filter=decant]')?.click()">{{ trans('shop::maison.cabinet.footer.decant-link') }}</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>{{ trans('shop::maison.cabinet.footer.experience-title') }}</h3>
                <ul class="footer-links">
                    <li><a href="{{ route('shop.home.index') }}">{{ trans('shop::maison.cabinet.footer.ocean-link') }}</a></li>
                    <li><a href="#mood">{{ trans('shop::maison.cabinet.footer.mood-link') }}</a></li>
                    <li><a href="{{ route('shop.order_tracking.index') }}">{{ trans('shop::maison.cabinet.footer.tracking-link') }}</a></li>
                    <li><a href="{{ $bagistoProducts['PERFUME-0104']['url'] ?? route('shop.search.index', ['query' => 'Profondo']) }}">Acqua di Giò Profondo</a></li>
                    <li><a href="{{ $bagistoProducts['PERFUME-0102']['url'] ?? route('shop.search.index', ['query' => 'Bleu de Chanel']) }}">Bleu de Chanel Parfum</a></li>
                    <li><a href="{{ $bagistoProducts['PERFUME-0153']['url'] ?? route('shop.search.index', ['query' => 'Santal 33']) }}">Le Labo Santal 33</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>{{ trans('shop::maison.cabinet.footer.atelier-title') }}</h3>
                <p class="footer-atelier-meta">
                    <strong>{{ trans('shop::maison.cabinet.footer.cities') }}</strong><br>
                    {{ trans('shop::maison.cabinet.footer.hours') }}<br>
                    concierge@maisonph.vn
                </p>
                <form class="footer-newsletter" id="footer-newsletter-form">
                    <input type="email" required placeholder="{{ trans('shop::maison.cabinet.footer.newsletter-placeholder') }}" aria-label="{{ trans('shop::maison.cabinet.footer.newsletter-aria') }}">
                    <button type="submit">{{ trans('shop::maison.cabinet.footer.newsletter-submit') }}</button>
                </form>
            </div>
        </div>

        <div class="footer-bottom">
            <span>© {{ date('Y') }} Maison P&amp;H · Parfumerie de Niche &amp; Couture. {{ trans('shop::maison.cabinet.footer.copyright-tagline') }}</span>
            <div class="footer-bottom-links">
                <a href="{{ route('shop.home.index') }}">Ocean Story</a>
                <a class="footer-top-btn" href="#top">{{ trans('shop::maison.cabinet.footer.back-to-top') }}</a>
            </div>
        </div>
    </footer>

    <div class="search-overlay" id="search-overlay" role="dialog" aria-modal="true" aria-label="{{ trans('shop::maison.cabinet.search.dialog-aria') }}">
        <div class="search-overlay-head">
            <div class="search-overlay-input-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path d="M20 20L16.2 16.2" />
                </svg>
                <input id="overlay-search-input" type="search" placeholder="{{ trans('shop::maison.cabinet.search.placeholder') }}" aria-label="{{ trans('shop::maison.cabinet.search.dialog-aria') }}">
            </div>
            <button type="button" class="overlay-close" id="close-search-overlay" aria-label="{{ trans('shop::maison.cabinet.search.close-aria') }}">✕</button>
        </div>
        <div class="search-quick-tags">
            <button type="button" data-quick-query="Profondo">Profondo</button>
            <button type="button" data-quick-query="Chanel">Chanel</button>
            <button type="button" data-quick-query="Tom Ford">Tom Ford</button>
            <button type="button" data-quick-query="Le Labo">Le Labo</button>
            <button type="button" data-quick-query="Chiết">{{ trans('shop::maison.cabinet.search.tag-decant') }}</button>
            <button type="button" data-quick-query="hoa">{{ trans('shop::maison.cabinet.search.tag-floral') }}</button>
        </div>
        <div class="search-results-grid" id="overlay-search-results"></div>
    </div>

    <div class="cart-backdrop" id="cart-backdrop"></div>
    <aside class="cart-drawer" id="cart-drawer" aria-label="{{ trans('shop::maison.cabinet.cart.drawer-aria') }}">
        <div class="cart-drawer-head">
            <h2>{{ trans('shop::maison.cabinet.cart.title') }}</h2>
            <button type="button" class="overlay-close" id="close-cart" aria-label="{{ trans('shop::maison.cabinet.cart.close-aria') }}">✕</button>
        </div>
        <div class="cart-shipping-bar">
            <div id="cart-shipping-text">@include('shop::partials.maison-shipping-label')</div>
            <div class="cart-shipping-track"><div class="cart-shipping-fill" id="cart-shipping-fill"></div></div>
        </div>
        <div class="cart-items" id="cart-items"></div>
        <div class="cart-drawer-foot">
            <div class="cart-total-row">
                <span>{{ trans('shop::maison.cabinet.cart.subtotal') }}</span>
                <strong id="cart-subtotal">0 ₫</strong>
            </div>
            <button type="button" class="cart-checkout-btn" id="cart-checkout-btn">{{ trans('shop::maison.cabinet.cart.checkout') }}</button>
            <p class="cart-note">{{ trans('shop::maison.cabinet.cart.note-prefix') }} <a href="{{ route('shop.checkout.cart.index') }}" style="text-decoration:underline;color:var(--gold-bright);">{{ trans('shop::maison.cabinet.cart.view-cart') }}</a></p>
        </div>
    </aside>

    <div class="toast" id="toast" role="status"></div>
</body>
</html>
