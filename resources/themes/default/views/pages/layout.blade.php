@inject ('maisonCatalogService', 'App\Services\MaisonCatalogService')
@inject ('maisonGiftService', 'App\Services\MaisonGiftService')

@php
    $channel = core()->getCurrentChannel();
    $shippingInfo = $maisonCatalogService->getShippingConfig();
    $catalog ??= $maisonCatalogService->getCabinetCatalog();
    $maisonProducts = $catalog['bySku'];
    $counts = $catalog['counts'];
    $giftTiers = $maisonGiftService->getTiers();
    $maisonI18n = $maisonCatalogService->getFrontendI18n();
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ core()->getCurrentLocale()->direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Maison P&H · Atelier de Parfums')</title>
    <link rel="icon" sizes="16x16" href="{{ $channel->favicon_url ?? bagisto_asset('images/favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/shop-shell.css') }}?v=mobile3">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/maison-pages.css') }}?v=2">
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

    <main class="mp-main">
        @yield('content')
    </main>

    @include('shop::partials.maison-footer')
    @include('shop::partials.maison-overlays')
    @stack('page-scripts')
</body>
</html>
