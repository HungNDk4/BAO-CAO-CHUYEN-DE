@inject ('maisonCatalogService', 'App\Services\MaisonCatalogService')
@inject ('maisonGiftService', 'App\Services\MaisonGiftService')
@inject ('maisonLoyaltyService', 'App\Services\MaisonLoyaltyService')

@php
    $channel = core()->getCurrentChannel();
    $shippingInfo = $maisonCatalogService->getShippingConfig();
    $catalog = $maisonCatalogService->getCabinetCatalog();
    $maisonProducts = $catalog['bySku'];
    $loyaltyTiers = $maisonLoyaltyService->getLocalizedTiers();
    $giftTiers = $maisonGiftService->getTiers();
    $maisonI18n = $maisonCatalogService->getFrontendI18n();
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ core()->getCurrentLocale()->direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ trans('shop::maison.about.page-title') }}</title>
    <link rel="icon" sizes="16x16" href="{{ $channel->favicon_url ?? bagisto_asset('images/favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/shop-shell.css') }}?v=mobile3">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/maison-about.css') }}?v=2">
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
            products: @json($maisonProducts)
        };
    </script>
    <script defer src="{{ asset('themes/shop/default/maison/js/catalog-data.js') }}?v=4"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/shop-shell.js') }}?v=mobile2"></script>
</head>
<body id="top">
    <div class="grain" aria-hidden="true"></div>

    @include('shop::partials.maison-header')

    <main class="about-main">
        <section class="about-hero">
            <video class="about-hero-video" autoplay muted loop playsinline disablepictureinpicture disableremoteplayback preload="metadata" poster="{{ asset('themes/shop/default/maison/ocean/coast/surface.jpg') }}" aria-hidden="true">
                <source src="{{ asset('themes/shop/default/maison/ocean/coast/surface.mp4') }}" type="video/mp4">
            </video>
            <div class="about-hero-veil" aria-hidden="true"></div>
            <div class="about-hero-inner">
                <div>
                    <p class="about-kicker">{{ trans('shop::maison.about.hero-kicker') }}</p>
                    <h1>{{ trans('shop::maison.about.hero-title-1') }}<br>{{ trans('shop::maison.about.hero-title-prefix') }} <i>{{ trans('shop::maison.about.hero-title-italic') }}</i></h1>
                    <p class="about-hero-lead">{{ trans('shop::maison.about.hero-lead') }}</p>
                    <div class="about-hero-actions">
                        <a class="about-btn-gold" href="{{ route('shop.cabinet.index') }}#collection">{{ trans('shop::maison.about.hero-cta-cabinet') }} <span>↗</span></a>
                        <a class="about-btn-ghost" href="#privileges">{{ trans('shop::maison.about.hero-cta-privileges') }} <span>↓</span></a>
                    </div>
                </div>
                <div class="about-coords">
                    <div class="about-coord-block">
                        <span>{{ trans('shop::maison.about.coord-saigon-title') }}</span>
                        <strong>10.7769° N · 106.7009° E</strong>
                        <small>{{ trans('shop::maison.about.coord-saigon-meta') }}</small>
                    </div>
                    <div class="about-coord-block">
                        <span>{{ trans('shop::maison.about.coord-hanoi-title') }}</span>
                        <strong>21.0285° N · 105.8542° E</strong>
                        <small>{{ trans('shop::maison.about.coord-hanoi-meta') }}</small>
                    </div>
                    <div class="about-coord-block">
                        <span>{{ trans('shop::maison.about.coord-philosophy-title') }}</span>
                        <strong>{{ trans('shop::maison.about.coord-philosophy-value') }}</strong>
                        <small>{{ trans('shop::maison.about.coord-philosophy-meta') }}</small>
                    </div>
                </div>
            </div>
        </section>

        <section class="about-manifesto">
            <div class="about-manifesto-inner">
                <div>
                    <p class="about-chapter-num">{{ trans('shop::maison.about.manifesto-kicker') }}</p>
                    <h2>{{ trans('shop::maison.about.manifesto-title-1') }}<br>{{ trans('shop::maison.about.manifesto-title-prefix') }} <i>{{ trans('shop::maison.about.manifesto-title-italic') }}</i></h2>
                    <p class="about-prose">{{ trans('shop::maison.about.manifesto-p1') }}</p>
                    <p class="about-prose">{{ trans('shop::maison.about.manifesto-p2') }}</p>
                    <div class="about-metrics">
                        <div class="about-metric">
                            <strong>{{ $catalog['counts']['all'] }}+</strong>
                            <span>{{ trans('shop::maison.about.metric-1') }}</span>
                        </div>
                        <div class="about-metric">
                            <strong>100%</strong>
                            <span>{{ trans('shop::maison.about.metric-2') }}</span>
                        </div>
                        <div class="about-metric">
                            <strong>200%</strong>
                            <span>{{ trans('shop::maison.about.metric-3') }}</span>
                        </div>
                    </div>
                </div>

                <div class="about-visual-frame">
                    <img src="{{ asset('themes/shop/default/maison/media/maison-rock-reference.png') }}" alt="{{ trans('shop::maison.about.visual-alt') }}">
                    <div class="about-visual-caption">
                        <span>Blue Hour Archive</span>
                        <span>Maison P&amp;H</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="about-pillars">
            <div class="about-section-head">
                <div>
                    <p class="about-kicker">{{ trans('shop::maison.about.pillars-kicker') }}</p>
                    <h2>{{ trans('shop::maison.about.pillars-title-prefix') }} <i>{{ trans('shop::maison.about.pillars-title-italic') }}</i></h2>
                </div>
                <p class="about-head-sub">{{ trans('shop::maison.about.pillars-sub') }}</p>
            </div>
            <div class="about-pillars-grid">
                <article class="about-pillar">
                    <span class="about-pillar-index">I.</span>
                    <h3>{{ trans('shop::maison.about.pillar-1-title') }}</h3>
                    <p>{{ trans('shop::maison.about.pillar-1-body') }}</p>
                </article>
                <article class="about-pillar">
                    <span class="about-pillar-index">II.</span>
                    <h3>{{ trans('shop::maison.about.pillar-2-title') }}</h3>
                    <p>{{ trans('shop::maison.about.pillar-2-body') }}</p>
                </article>
                <article class="about-pillar">
                    <span class="about-pillar-index">III.</span>
                    <h3>{{ trans('shop::maison.about.pillar-3-title') }}</h3>
                    <p>{{ trans('shop::maison.about.pillar-3-body') }}</p>
                </article>
            </div>
        </section>

        <section class="about-privileges" id="privileges">
            <div class="about-section-head">
                <div>
                    <p class="about-kicker">{{ trans('shop::maison.about.privileges-kicker') }}</p>
                    <h2>{{ trans('shop::maison.about.privileges-title-prefix') }} <i>{{ trans('shop::maison.about.privileges-title-italic') }}</i></h2>
                </div>
                <p class="about-head-sub">{{ trans('shop::maison.about.privileges-sub') }}</p>
            </div>

            <div class="about-ledger-grid">
                <div class="about-ledger-card">
                    <p class="about-kicker">{{ trans('shop::maison.about.loyalty-kicker') }}</p>
                    <h3>{{ trans('shop::maison.about.loyalty-title') }}</h3>
                    <p class="about-ledger-intro">{{ trans('shop::maison.about.loyalty-intro') }}</p>
                    <div class="about-tier-list">
                        @foreach ($loyaltyTiers as $tier)
                            <div class="about-tier-row">
                                <div class="about-tier-top">
                                    <strong>{{ $tier['name'] }} · {{ $tier['english'] }}</strong>
                                    <span>{{ $tier['minSpend'] > 0 ? trans('shop::maison.about.tier-from', ['amount' => core()->currency($tier['minSpend'])]) : trans('shop::maison.about.tier-default') }}</span>
                                </div>
                                <p>{{ implode(' · ', $tier['perks']) }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="about-ledger-card">
                    <p class="about-kicker">{{ trans('shop::maison.about.gifts-kicker') }}</p>
                    <h3>{{ trans('shop::maison.about.gifts-title') }}</h3>
                    <p class="about-ledger-intro">{{ trans('shop::maison.about.gifts-intro') }}</p>
                    <div class="about-tier-list">
                        @foreach ($giftTiers as $gift)
                            <div class="about-tier-row">
                                <div class="about-tier-top">
                                    <strong>{{ $gift['title'] }}</strong>
                                    <span>{{ $gift['badge'] }}</span>
                                </div>
                                <p>{{ implode(' · ', $gift['items']) }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <section class="about-salons">
            <div class="about-salons-grid">
                <div class="about-salon">
                    <p class="about-kicker">{{ trans('shop::maison.about.salon-south-kicker') }}</p>
                    <h3>{{ trans('shop::maison.about.salon-south-title') }}</h3>
                    <p>{{ trans('shop::maison.about.salon-south-desc') }}</p>
                    <p><strong>{{ trans('shop::maison.about.salon-hours-label') }}</strong> {{ trans('shop::maison.cabinet.footer.hours') }}</p>
                    <p><strong>{{ trans('shop::maison.about.salon-contact-label') }}</strong> concierge@maisonph.vn</p>
                </div>
                <div class="about-salon">
                    <p class="about-kicker">{{ trans('shop::maison.about.salon-north-kicker') }}</p>
                    <h3>{{ trans('shop::maison.about.salon-north-title') }}</h3>
                    <p>{{ trans('shop::maison.about.salon-north-desc') }}</p>
                    <p><strong>{{ trans('shop::maison.about.salon-hours-label') }}</strong> {{ trans('shop::maison.cabinet.footer.hours') }}</p>
                    <p><strong>{{ trans('shop::maison.about.salon-contact-label') }}</strong> concierge@maisonph.vn</p>
                </div>
            </div>

            <div class="about-cta-band">
                <p>{{ trans('shop::maison.about.cta-lead') }}</p>
                <a class="about-btn-gold" href="{{ route('shop.cabinet.index') }}#collection">{{ trans('shop::maison.about.cta-btn') }} <span>↗</span></a>
            </div>
        </section>
    </main>

    @include('shop::partials.maison-footer')
    @include('shop::partials.maison-overlays')
</body>
</html>
