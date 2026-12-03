@inject ('maisonCatalogService', 'App\Services\MaisonCatalogService')

@props([
    'hasHeader'  => true,
    'hasFeature' => true,
    'hasFooter'  => true,
])

@php
    $isAppearancePreview = (bool) request()->attributes->get(\Webkul\Theme\Repositories\SectionRepository::PREVIEWING);
    $shippingInfo = $maisonCatalogService->getShippingConfig();
    $catalog = $isAppearancePreview
        ? ['items' => [], 'bySku' => []]
        : $maisonCatalogService->getCabinetCatalog();
    $maisonProducts = $catalog['bySku'];
    $maisonGiftTiers = app(\App\Services\MaisonGiftService::class)->getTiers();
    $maisonI18n = $maisonCatalogService->getFrontendI18n();
@endphp

<!DOCTYPE html>
<html
    lang="{{ app()->getLocale() }}"
    dir="{{ core()->getCurrentLocale()->direction }}"
>
    <head>
        {!! view_render_event('bagisto.shop.layout.head.before') !!}

        <title>{{ $title ?? '' }}</title>

        <meta charset="UTF-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta http-equiv="content-language" content="{{ app()->getLocale() }}">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="base-url" content="{{ url()->to('/') }}">
        <meta name="currency" content="{{ core()->getCurrentCurrency()->toJson() }}">
        <meta name="generator" content="Bagisto">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @stack('meta')

        <link
            rel="icon"
            sizes="16x16"
            href="{{ core()->getCurrentChannel()->favicon_url ?? bagisto_asset('images/favicon.ico') }}"
        />

        @bagistoVite(['src/Resources/assets/css/app.css', 'src/Resources/assets/js/app.js'])

        <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link
            rel="stylesheet"
            href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap"
        />

        <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/shop-shell.css') }}?v=mobile3">
        <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/maison-bagisto-theme.css') }}?v=7">

        @stack('styles')

        <style>
            {!! core()->getConfigData('general.content.custom_scripts.custom_css') !!}
        </style>

        @if (core()->getConfigData('general.content.speculation_rules.enabled'))
            <script type="speculationrules">
                @json(core()->getSpeculationRules(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            </script>
        @endif

        {!! view_render_event('bagisto.shop.layout.head.after') !!}
    </head>

    <body id="top" class="maison-bagisto-body">
        {!! view_render_event('bagisto.shop.layout.body.before') !!}

        <div class="grain" aria-hidden="true"></div>

        <a href="#main" class="skip-to-main-content-link">
            Skip to main content
        </a>

        @if ($hasHeader)
            @include('shop::partials.maison-header')
        @endif

        <div id="app">
            <x-shop::flash-group />
            <x-shop::modal.confirm />

            @if (
                core()->getConfigData('general.gdpr.settings.enabled')
                && core()->getConfigData('general.gdpr.cookie.enabled')
            )
                <x-shop::layouts.cookie />
            @endif

            {!! view_render_event('bagisto.shop.layout.content.before') !!}

            <main id="main" class="maison-bagisto-main">
                {{ $slot }}
            </main>

            {!! view_render_event('bagisto.shop.layout.content.after') !!}

            @if ($isAppearancePreview && $hasFeature)
                <x-shop::layouts.services />
            @endif

            @if ($isAppearancePreview && $hasFooter)
                <x-shop::layouts.footer />
            @endif
        </div>

        @if (! $isAppearancePreview && $hasFooter)
            @include('shop::partials.maison-footer')
        @endif

        @include('shop::partials.maison-overlays')

        {!! view_render_event('bagisto.shop.layout.body.after') !!}

        <x-shop::layouts.webmcp />

        @stack('scripts')

        {!! view_render_event('bagisto.shop.layout.vue-app-mount.before') !!}
        <script>
            window.MAISON_BAGISTO = window.MAISON_BAGISTO || {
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
                giftTiers: @json($maisonGiftTiers),
                i18n: @json($maisonI18n),
                dbItems: @json($catalog['items']),
                products: @json($maisonProducts)
            };

            function mountApp() {
                app.mount("#app");

                if (window.emitter && window.MaisonShell?.refreshCart) {
                    window.emitter.on('update-mini-cart', function () {
                        window.MaisonShell.refreshCart();
                    });
                }
            }

            if (document.readyState === "loading") {
                document.addEventListener("DOMContentLoaded", mountApp);
            } else {
                mountApp();
            }
        </script>
        {!! view_render_event('bagisto.shop.layout.vue-app-mount.after') !!}

        <script defer src="{{ asset('themes/shop/default/maison/js/catalog-data.js') }}?v=4"></script>
        <script defer src="{{ asset('themes/shop/default/maison/js/shop-shell.js') }}?v=mobile2"></script>

        <script type="text/javascript">
            {!! core()->getConfigData('general.content.custom_scripts.custom_javascript') !!}
        </script>
    </body>
</html>
