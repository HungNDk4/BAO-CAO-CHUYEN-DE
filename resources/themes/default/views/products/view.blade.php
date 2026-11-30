@inject ('maisonCatalogService', 'App\Services\MaisonCatalogService')

@php
    $channel = core()->getCurrentChannel();
    $productBaseImage = product_image()->getProductBaseImage($product);
    $minimalPrice = (float) ($product->getTypeInstance()->getMinimalPrice() ?? $product->price ?? 0);

    $shippingInfo = $maisonCatalogService->getShippingConfig();
    $catalog = $maisonCatalogService->getCabinetCatalog();
    $bagistoProducts = $catalog['bySku'];
    $decantProduct = $maisonCatalogService->getDecantForSku((string) $product->sku, $bagistoProducts);
    $eavAttributes = $maisonCatalogService->getProductAttributes($product);
    $productDossier = $maisonCatalogService->parseProductDossier($product, $eavAttributes);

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
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/shop-shell.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/product-detail-demo.css') }}?v=3">
    <script>
        window.MAISON_BAGISTO = {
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
            dbItems: @json($catalog['items']),
            products: @json($bagistoProducts),
            currentProduct: @json($currentProductData)
        };
    </script>
    <script defer src="{{ asset('themes/shop/default/maison/js/catalog-data.js') }}?v=4"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/cutout-map.js') }}?v=2"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/shop-shell.js') }}?v=7"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/product-detail-bagisto.js') }}?v=7"></script>
</head>
<body id="top">
    <div class="grain" aria-hidden="true"></div>

    <header class="maison-header">
        <div class="maison-ribbon">
            <span>MAISON P&amp;H · <strong>PARFUMERIE DE NICHE &amp; COUTURE</strong></span>
            <span>
                <a href="{{ route('shop.search.index') }}">Tất cả sản phẩm</a> ·
                @auth('customer')
                    <a href="{{ route('shop.customers.account.index') }}">{{ auth()->guard('customer')->user()->first_name }}</a>
                @else
                    <a href="{{ route('shop.customer.session.index') }}">Đăng nhập</a>
                @endauth
                · <a href="{{ route('shop.checkout.cart.index') }}">Giỏ hàng</a>
            </span>
        </div>
        <div class="maison-nav">
            <button type="button" class="mobile-menu-btn" id="mobile-menu-btn" aria-label="Mở menu">☰</button>
            <nav class="nav-links" id="nav-links" aria-label="Điều hướng chính">
                <a href="{{ route('shop.cabinet.index') }}#collection">Tủ nước hoa</a>
                <a href="{{ route('shop.maison.about') }}">Về Maison P&amp;H</a>
                <a href="#dossier">Hồ sơ mùi hương</a>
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
                <button type="button" class="action-search" data-open-search aria-label="Tìm kiếm nước hoa">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="M20 20L16.2 16.2" />
                    </svg>
                    <span>Tìm hương...</span>
                    <kbd>⌘K</kbd>
                </button>
                @include('shop::partials.maison-account-action')
                <button type="button" class="action-bag" data-open-cart aria-label="Mở túi hương">
                    <span>Túi</span>
                    <span class="bag-count">0</span>
                </button>
            </div>
        </div>
    </header>

    <main>
        <nav class="breadcrumb" aria-label="Đường dẫn">
            <a href="{{ route('shop.cabinet.index') }}">Tủ nước hoa</a>
            <span>/</span>
            <a id="bc-category" href="{{ route('shop.cabinet.index') }}#collection">Bộ sưu tập</a>
            <span>/</span>
            <strong id="bc-name">{{ $product->name }}</strong>
        </nav>

        <section class="product" id="fragrance">
            <div class="visual">
                <div class="image-frame" id="image-frame">
                    <div class="spotlight"></div>
                    <span class="zoom-badge" id="zoom-badge" hidden>Cận cảnh nhãn chai · 1.65×</span>
                    <div id="bottle-stage-inner" class="bottle-stage-inner">
                        <img id="hero-bottle" src="{{ $productBaseImage['large_image_url'] ?? '' }}" alt="{{ $product->name }}">
                    </div>
                </div>
                <div class="shelf"><span></span></div>
                <div class="gallery" role="group" aria-label="Ảnh sản phẩm">
                    <button type="button" class="thumb selected" data-mode="bottle" aria-label="Xem chai đứng riêng">
                        <img id="thumb-bottle-img" src="{{ $productBaseImage['small_image_url'] ?? '' }}" alt="">
                    </button>
                    <button type="button" class="thumb" data-mode="box" aria-label="Xem chai cùng hộp">
                        <img id="thumb-box-img" src="{{ $productBaseImage['small_image_url'] ?? '' }}" alt="">
                    </button>
                    <button type="button" class="thumb detail-thumb" data-mode="macro" aria-label="Xem cận cảnh nhãn">
                        CẬN<br>NHÃN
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
                    <span>DUNG TÍCH</span>
                    <span>Chọn phiên bản phù hợp</span>
                </div>
                <div class="sizes" id="p-sizes"></div>

                <div class="price-line">
                    <span>Giá bán</span>
                    <strong id="p-price">{{ core()->currency($minimalPrice) }}</strong>
                </div>

                <div class="purchase">
                    <div class="quantity">
                        <button type="button" id="minus" aria-label="Giảm số lượng">−</button>
                        <span id="quantity">1</span>
                        <button type="button" id="plus" aria-label="Tăng số lượng">+</button>
                    </div>
                    <button type="button" id="add" @disabled(! $currentProductData['inStock']) data-order="{{ trans('shop::app.products.view.add-to-cart') }}" data-unavailable="{{ trans('shop::maison.unavailable') }}">
                        <span data-order-label>{{ $currentProductData['inStock'] ? trans('shop::app.products.view.add-to-cart') : trans('shop::maison.unavailable') }}</span>
                        <span>↗</span>
                    </button>
                </div>

                <div class="guarantees">
                    <span>✓ Chính hãng 100%</span>
                    <span>✓ Đóng gói hộp quà &amp; chống sốc</span>
                    <span>@include('shop::partials.maison-shipping-label')</span>
                </div>
            </div>
        </section>

        <section class="story" id="story">
            <div class="story-intro">
                <p class="eyebrow"><span></span> CHUYỂN ĐỘNG TRÊN LÀN DA</p>
                <h2>Mùi hương<br>đổi thay theo <i>thời gian.</i></h2>
            </div>
            <div class="chapters" id="p-chapters"></div>
        </section>

        <section class="dossier" id="dossier"></section>

        <section class="related" id="related">
            <div class="related-head">
                <div>
                    <p class="overline">GỢI Ý CÙNG TÔNG HƯƠNG</p>
                    <h2>Có thể bạn cũng hợp</h2>
                </div>
                <a href="{{ route('shop.cabinet.index') }}#collection">Xem toàn bộ 24 chai ↗</a>
            </div>
            <div class="related-shelf" id="related-shelf"></div>
        </section>
    </main>

    <footer class="maison-footer">
        <div class="footer-grid">
            <div class="footer-brand">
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
                <p class="footer-manifesto">Tuyển chọn 24 tuyệt tác hương thơm từ những nhà điều hương danh tiếng. Mỗi chai nước hoa là một câu chuyện mang theo bên mình.</p>
                <div class="footer-badges">
                    <span>Chính hãng 100%</span>
                    <span>Đóng gói 2 lớp</span>
                    <span>@include('shop::partials.maison-shipping-label')</span>
                </div>
            </div>

            <div class="footer-col">
                <h3>Bộ sưu tập</h3>
                <ul class="footer-links">
                    <li><a href="{{ route('shop.cabinet.index') }}#collection">Tủ nước hoa (24)</a></li>
                    <li><a href="{{ route('shop.cabinet.index') }}#mood">Chọn theo cảm giác</a></li>
                    <li><a href="{{ $bagistoProducts['PERFUME-0104']['url'] ?? route('shop.cabinet.index') }}">Acqua di Giò Profondo</a></li>
                    <li><a href="{{ $bagistoProducts['PERFUME-0102']['url'] ?? route('shop.cabinet.index') }}">Bleu de Chanel Parfum</a></li>
                    <li><a href="{{ $bagistoProducts['PERFUME-0153']['url'] ?? route('shop.cabinet.index') }}">Le Labo Santal 33</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>Trải nghiệm</h3>
                <ul class="footer-links">
                    <li><a href="{{ route('shop.home.index') }}">Câu chuyện dưới biển ↗</a></li>
                    <li><a href="#story">Diễn biến 3 tầng hương</a></li>
                    <li><a href="#related">Gợi ý cùng tông hương</a></li>
                    <li><a href="{{ route('shop.order_tracking.index') }}">{{ app()->getLocale() === 'en' ? 'Order Tracking' : 'Tra cứu đơn hàng' }}</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>Atelier &amp; Thư mời</h3>
                <p class="footer-atelier-meta">
                    <strong>TP. Hồ Chí Minh · Hà Nội</strong><br>
                    09:00 — 21:30 · Thứ 2 – Chủ nhật<br>
                    concierge@maisonph.vn
                </p>
                <form class="footer-newsletter" id="footer-newsletter-form">
                    <input type="email" required placeholder="Email nhận thư mời bộ sưu tập..." aria-label="Email nhận thư mời">
                    <button type="submit">Đăng ký</button>
                </form>
            </div>
        </div>

        <div class="footer-bottom">
            <span>© {{ date('Y') }} Maison P&amp;H · Parfumerie de Niche &amp; Couture. Hương thơm ở lại thật lâu.</span>
            <div class="footer-bottom-links">
                <a href="{{ route('shop.home.index') }}">Ocean Story</a>
                <a class="footer-top-btn" href="#top">Lên đầu trang ↑</a>
            </div>
        </div>
    </footer>

    <div class="search-overlay" id="search-overlay" role="dialog" aria-modal="true" aria-label="Tìm kiếm nước hoa">
        <div class="search-overlay-head">
            <div class="search-overlay-input-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path d="M20 20L16.2 16.2" />
                </svg>
                <input id="overlay-search-input" type="search" placeholder="Nhập tên chai, thương hiệu, hoặc nốt hương...">
            </div>
            <button type="button" class="overlay-close" id="close-search-overlay" aria-label="Đóng tìm kiếm">✕</button>
        </div>
        <div class="search-quick-tags">
            <button type="button" data-quick-query="Profondo">Profondo</button>
            <button type="button" data-quick-query="Chanel">Chanel</button>
            <button type="button" data-quick-query="Tom Ford">Tom Ford</button>
            <button type="button" data-quick-query="Le Labo">Le Labo</button>
            <button type="button" data-quick-query="Chiết">Ống chiết 10ml</button>
            <button type="button" data-quick-query="hoa">Hương hoa</button>
        </div>
        <div class="search-results-grid" id="overlay-search-results"></div>
    </div>

    <div class="cart-backdrop" id="cart-backdrop"></div>
    <aside class="cart-drawer" id="cart-drawer" aria-label="Túi hương">
        <div class="cart-drawer-head">
            <h2>Túi hương của bạn</h2>
            <button type="button" class="overlay-close" id="close-cart" aria-label="Đóng túi">✕</button>
        </div>
        <div class="cart-shipping-bar">
            <div id="cart-shipping-text">@include('shop::partials.maison-shipping-label')</div>
            <div class="cart-shipping-track"><div class="cart-shipping-fill" id="cart-shipping-fill"></div></div>
        </div>
        <div class="cart-items" id="cart-items"></div>
        <div class="cart-drawer-foot">
            <div class="cart-total-row">
                <span>Tạm tính</span>
                <strong id="cart-subtotal">0 ₫</strong>
            </div>
            <button type="button" class="cart-checkout-btn" id="cart-checkout-btn">Tiến hành đặt hàng</button>
            <p class="cart-note">Giao hàng tiêu chuẩn toàn quốc · <a href="{{ route('shop.checkout.cart.index') }}" style="text-decoration:underline;color:var(--gold-bright);">Xem trang giỏ hàng</a></p>
        </div>
    </aside>

    <div class="toast" id="toast" role="status"></div>
</body>
</html>
