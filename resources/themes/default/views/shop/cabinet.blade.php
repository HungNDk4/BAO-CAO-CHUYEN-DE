@inject ('maisonCatalogService', 'App\Services\MaisonCatalogService')
@inject ('maisonGiftService', 'App\Services\MaisonGiftService')

@php
    $channel = core()->getCurrentChannel();
    $shippingInfo = $maisonCatalogService->getShippingConfig();
    $catalog = $maisonCatalogService->getCabinetCatalog();
    $bagistoProducts = $catalog['bySku'];
    $counts = $catalog['counts'];
    $baseQuery = \Illuminate\Support\Arr::except(request()->query(), ['locale']);
    $viUrl = request()->url().'?'.http_build_query(array_merge($baseQuery, ['locale' => 'vi']));
    $enUrl = request()->url().'?'.http_build_query(array_merge($baseQuery, ['locale' => 'en']));
    $localizedGiftTiers = $maisonGiftService->getTiers();
    $maisonI18n = $maisonCatalogService->getFrontendI18n();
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
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/shop-shell.css') }}?v=mobile3">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/shop-home-demo.css') }}?v=14">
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
    <script defer src="{{ asset('themes/shop/default/maison/js/catalog-data.js') }}?v=5"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/cutout-map.js') }}?v=3"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/shop-shell.js') }}?v=mobile2"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/shop-home-demo.js') }}?v=16"></script>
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
                <a href="#collection" class="active">{{ trans('shop::maison.cabinet.nav.cabinet') }}</a>
                <a href="#mood">{{ trans('shop::maison.cabinet.nav.mood') }}</a>
                <a href="{{ route('shop.maison.about') }}">{{ trans('shop::maison.cabinet.nav.about') }}</a>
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
        <section class="intro">
            <video class="hero-video" muted loop playsinline disablepictureinpicture disableremoteplayback preload="metadata" poster="{{ asset('themes/shop/default/maison/ocean/coast/surface.jpg') }}" aria-hidden="true">
                <source src="{{ asset('themes/shop/default/maison/ocean/coast/surface.mp4') }}" type="video/mp4">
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
                <div class="duet-heading-copy">
                    <p class="overline">{{ trans('shop::maison.cabinet.duet.overline') }}</p>
                    <h2 id="duet-title">{{ trans('shop::maison.cabinet.duet.title-prefix') }} <i>{{ trans('shop::maison.cabinet.duet.title-italic') }}</i></h2>
                    <p>{{ trans('shop::maison.cabinet.duet.lead') }}</p>
                </div>
                <div class="duet-ornament" aria-hidden="true">
                    <div class="duet-ornament-waves">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <div class="duet-ornament-meta">
                        <span>{{ trans('shop::maison.cabinet.duet.ornament-kicker') }}</span>
                        <strong>{{ trans('shop::maison.cabinet.duet.ornament-label') }}</strong>
                    </div>
                </div>
            </header>
            <div class="duet-products">
                <a href="{{ $bagistoProducts['PERFUME-0102']['url'] ?? route('shop.search.index', ['query' => 'Bleu de Chanel']) }}" class="duet-product bleu">
                    <span class="duet-number">02</span>
                    <span class="duet-glow"></span>
                    <img src="{{ asset('themes/shop/default/maison/media/bleu-aligned.png') }}" alt="Bleu de Chanel Parfum">
                    <span class="duet-info"><span class="duet-brand">CHANEL · PARFUM</span><strong>Bleu de Chanel</strong><span>{{ trans('shop::maison.cabinet.duet.bleu-caption') }}</span></span>
                </a>
                <a href="{{ $bagistoProducts['PERFUME-0153']['url'] ?? route('shop.search.index', ['query' => 'Santal 33']) }}" class="duet-product santal">
                    <span class="duet-number">03</span>
                    <span class="duet-glow"></span>
                    <img src="{{ asset('themes/shop/default/maison/media/santal-aligned.png') }}" alt="Le Labo Santal 33">
                    <span class="duet-info"><span class="duet-brand">LE LABO · EAU DE PARFUM</span><strong>Santal 33</strong><span>{{ trans('shop::maison.cabinet.duet.santal-caption') }}</span></span>
                </a>
            </div>
        </section>

        <section class="catalog" id="collection">
            <div class="cabinet-bg-stage" aria-hidden="true">
                <video id="cabinet-bg-video" class="cabinet-bg-video" muted playsinline disablepictureinpicture disableremoteplayback preload="metadata">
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
                    @foreach ($catalog['tabs'] as $key => $label)
                        <button type="button" data-filter="{{ $key }}">{{ $label }} <small>{{ $counts[$key] }}</small></button>
                    @endforeach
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
                <p class="mood-desc">{{ trans('shop::atelier.scent-guide') }}</p>
            </div>
            <div class="scent-guide">
                @foreach (['season' => ['spring', 'summer', 'autumn', 'winter'], 'occasion' => ['daily', 'work', 'outing', 'dating', 'evening', 'party', 'travel', 'formal'], 'warmth' => ['gentle', 'alluring', 'bright', 'elegant', 'mysterious', 'serene', 'cool', 'balanced', 'warm'], 'note' => []] as $facet => $options)
                    <section data-scent-step="{{ $facet }}" @if (! $loop->first) hidden @endif>
                        <header class="scent-heading">
                            <h3 tabindex="-1">{{ trans('shop::atelier.'.$facet.'-filter') }}</h3>
                            <small>{{ $loop->iteration }} / {{ $loop->count }}</small>
                        </header>
                        <div class="mood-list">
                            @foreach ($options as $option)
                                <button type="button" data-choice="{{ $option }}"><span>{{ trans('shop::atelier.'.$option) }}</span></button>
                            @endforeach
                        </div>
                        <div class="scent-nav">
                            @unless ($loop->first)
                                <button type="button" data-back>← {{ trans('shop::atelier.scent-back') }}</button>
                            @endunless
                            <button type="button" data-choice="">{{ trans('shop::atelier.any') }} →</button>
                        </div>
                    </section>
                @endforeach
                <section data-scent-done hidden>
                    <h3 tabindex="-1">{{ trans('shop::atelier.scent-selection') }}</h3>
                    <p data-scent-summary></p>
                    <label><input id="remember-mood" type="checkbox"> {{ trans('shop::atelier.remember') }}</label>
                    <div class="scent-nav">
                        <button type="button" data-back>← {{ trans('shop::atelier.scent-back') }}</button>
                        <a href="#collection" id="scent-results">{{ trans('shop::atelier.results') }} →</a>
                    </div>
                </section>
            </div>
        </section>

        <section class="story" id="story">
            <video class="story-ambient-video" muted loop playsinline disablepictureinpicture disableremoteplayback preload="metadata" poster="{{ asset('themes/shop/default/maison/ocean/coast/surface.jpg') }}" aria-hidden="true">
                <source src="{{ asset('themes/shop/default/maison/ocean/coast/profondo.mp4') }}" type="video/mp4">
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

    @include('shop::partials.maison-footer')
    @include('shop::partials.maison-overlays')
</body>
</html>
