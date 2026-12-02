@php
    $baseQuery = \Illuminate\Support\Arr::except(request()->query(), ['locale']);
    $viUrl = request()->url().'?'.http_build_query(array_merge($baseQuery, ['locale' => 'vi']));
    $enUrl = request()->url().'?'.http_build_query(array_merge($baseQuery, ['locale' => 'en']));
@endphp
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
            <a href="{{ route('shop.cabinet.index') }}#collection" class="{{ request()->routeIs('shop.cabinet.index') ? 'active' : '' }}">{{ trans('shop::maison.cabinet.nav.cabinet') }}</a>
            <a href="{{ route('shop.maison.about') }}" class="{{ request()->routeIs('shop.maison.about') ? 'active' : '' }}">{{ trans('shop::maison.cabinet.nav.about') }}</a>
            <a href="{{ route('shop.home.index') }}">{{ trans('shop::maison.cabinet.nav.ocean-story') }}</a>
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
