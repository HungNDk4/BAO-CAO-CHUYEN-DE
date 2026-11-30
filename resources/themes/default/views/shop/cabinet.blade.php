@inject ('maisonCatalogService', 'App\Services\MaisonCatalogService')

@php
    $channel = core()->getCurrentChannel();
    $shippingInfo = $maisonCatalogService->getShippingConfig();
    $catalog = $maisonCatalogService->getCabinetCatalog();
    $bagistoProducts = $catalog['bySku'];
    $counts = $catalog['counts'];
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ core()->getCurrentLocale()->direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tủ nước hoa · Maison P&amp;H</title>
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
            products: @json($bagistoProducts)
        };
    </script>
    <script defer src="{{ asset('themes/shop/default/maison/js/catalog-data.js') }}?v=4"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/cutout-map.js') }}?v=2"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/shop-shell.js') }}?v=8"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/shop-home-demo.js') }}?v=10"></script>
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
                · <a href="{{ route('shop.order_tracking.index') }}">{{ app()->getLocale() === 'en' ? 'Order Tracking' : 'Tra cứu đơn' }}</a>
                @php
                    $baseQuery = \Illuminate\Support\Arr::except(request()->query(), ['locale']);
                    $viUrl = request()->url() . '?' . http_build_query(array_merge($baseQuery, ['locale' => 'vi']));
                    $enUrl = request()->url() . '?' . http_build_query(array_merge($baseQuery, ['locale' => 'en']));
                @endphp
                · <a href="{{ $viUrl }}" @style(['font-weight: 700; color: #ead2a1;' => app()->getLocale() === 'vi'])>VI</a> / <a href="{{ $enUrl }}" @style(['font-weight: 700; color: #ead2a1;' => app()->getLocale() === 'en'])>EN</a>
            </span>
        </div>
        <div class="maison-nav">
            <button type="button" class="mobile-menu-btn" id="mobile-menu-btn" aria-label="Mở menu">☰</button>
            <nav class="nav-links" id="nav-links" aria-label="Điều hướng chính">
                <a href="#collection" class="active">Tủ nước hoa</a>
                <a href="#mood">Chọn theo mùi</a>
                <a href="{{ route('shop.maison.about') }}">Về Maison P&amp;H</a>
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
        <section class="intro">
            <video class="hero-video" muted loop playsinline preload="metadata" poster="{{ asset('themes/shop/default/maison/media/surface.png') }}" aria-hidden="true">
                <source src="{{ route('shop.maison.media', 'media/maison-ocean.mp4') }}" type="video/mp4">
            </video>
            <div class="hero-veil" aria-hidden="true"></div>
            <div class="intro-grid">
                <div class="intro-text">
                    <p class="overline">MAISON P&amp;H · TUYỂN CHỌN MÙI HƯƠNG</p>
                    <h1>Mỗi mùi hương<br>mở ra <i>một thế giới.</i></h1>
                    <p class="intro-lead">Bước vào thế giới mùi hương được kể bằng ánh trăng, làn nước và những lớp gỗ ấm.</p>
                    <div class="intro-cta">
                        <a class="discover-btn" href="#collection">Khám phá tủ hương <span>↓</span></a>
                        <a class="ocean-link" href="{{ route('shop.home.index') }}">Trở lại biển đêm ↗</a>
                    </div>
                </div>
            </div>
        </section>

        <section class="signature" aria-labelledby="signature-title">
            <div class="signature-image">
                <span class="signature-coordinate">01 / TẦNG MẶT NƯỚC</span>
                <span class="signature-ripple ripple-one"></span>
                <span class="signature-ripple ripple-two"></span>
                <img src="{{ asset('themes/shop/default/maison/media/profondo-bottle.png') }}" alt="Acqua di Giò Profondo">
                <span class="signature-reflection"></span>
            </div>
            <div class="signature-copy">
                <p class="overline">CHƯƠNG MỘT · GẶP BIỂN</p>
                <h2 id="signature-title">Một làn sóng<br>mang tên <i>Profondo.</i></h2>
                <p>Hơi muối còn trên da. Ánh trăng vỡ trên mặt nước. Một mùi hương xanh mát dẫn lối xuống tầng sâu yên tĩnh.</p>
                <div class="signature-note"><span>HƯƠNG BIỂN</span><span>·</span><span>CAM BERGAMOT</span><span>·</span><span>GỖ KHOÁNG</span></div>
                <a href="{{ $bagistoProducts['PERFUME-0104']['url'] ?? route('shop.search.index', ['query' => 'Profondo']) }}" class="signature-link">Khám phá Profondo <span>↗</span></a>
            </div>
            <span class="signature-waterline" aria-hidden="true"></span>
        </section>

        <section class="duet" aria-labelledby="duet-title">
            <header class="duet-heading">
                <p class="overline">CHƯƠNG HAI · SAU LÀN SÓNG</p>
                <h2 id="duet-title">Hai dư âm <i>ở lại.</i></h2>
                <p>Từ sắc xanh trầm đến vệt gỗ ấm, chọn chiều sâu hợp với mình.</p>
            </header>
            <div class="duet-products">
                <a href="{{ $bagistoProducts['PERFUME-0102']['url'] ?? route('shop.search.index', ['query' => 'Bleu de Chanel']) }}" class="duet-product bleu">
                    <span class="duet-number">02</span>
                    <span class="duet-glow"></span>
                    <img src="{{ asset('themes/shop/default/maison/media/bleu-bottle.png') }}" alt="Bleu de Chanel Parfum">
                    <span class="duet-info"><span class="duet-brand">CHANEL · PARFUM</span><strong>Bleu de Chanel</strong><span>Trầm lặng như đêm xanh ↗</span></span>
                </a>
                <a href="{{ $bagistoProducts['PERFUME-0153']['url'] ?? route('shop.search.index', ['query' => 'Santal 33']) }}" class="duet-product santal">
                    <span class="duet-number">03</span>
                    <span class="duet-glow"></span>
                    <img src="{{ asset('themes/shop/default/maison/media/santal-bottle.png') }}" alt="Le Labo Santal 33">
                    <span class="duet-info"><span class="duet-brand">LE LABO · EAU DE PARFUM</span><strong>Santal 33</strong><span>Gỗ ấm còn vương trên cát ↗</span></span>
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
                    <p class="overline">THE PERFUME CABINET</p>
                    <h2>Tủ nước hoa</h2>
                </div>
                <div class="catalog-controls">
                    <label class="inline-search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="M20 20L16.2 16.2" />
                        </svg>
                        <input id="cabinet-search" type="search" placeholder="Lọc nhanh theo tên, thương hiệu, nốt hương...">
                    </label>
                    <span class="result" id="result-count">{{ $counts['all'] }} hương thơm được tuyển chọn</span>
                </div>
            </div>

            <div class="filters">
                <div class="tabs" role="tablist" aria-label="Nhóm nước hoa">
                    <button type="button" class="active" data-filter="all">Tất cả <small>{{ $counts['all'] }}</small></button>
                    <button type="button" data-filter="men">Nam <small>{{ $counts['men'] }}</small></button>
                    <button type="button" data-filter="women">Nữ <small>{{ $counts['women'] }}</small></button>
                    <button type="button" data-filter="niche">Unisex &amp; Niche <small>{{ $counts['niche'] }}</small></button>
                    <button type="button" data-filter="decant">Chiết &amp; Mini <small>{{ $counts['decant'] }}</small></button>
                </div>
                <div class="filter-right">
                    <span class="active-mood-pill" id="active-mood-pill" hidden>
                        Cảm giác: <strong id="active-mood-label"></strong>
                        <button type="button" id="clear-mood" aria-label="Bỏ lọc cảm giác">✕</button>
                    </span>
                    <a href="#mood">Chọn theo cảm giác <span>↗</span></a>
                </div>
            </div>

            <div class="vitrine-wrap" id="vitrine-wrap">
                <div class="vitrine-stage" id="vitrine-stage" tabindex="0" aria-roledescription="carousel" aria-label="Tủ xoay 3D nước hoa">
                    <button type="button" class="vitrine-nav vitrine-prev" id="vitrine-prev" aria-label="Chai trước">‹</button>
                    <div class="vitrine-arc" id="vitrine-arc"></div>
                    <button type="button" class="vitrine-nav vitrine-next" id="vitrine-next" aria-label="Chai tiếp theo">›</button>
                    <div class="vitrine-pedestal" aria-hidden="true"></div>
                </div>

                <div class="vitrine-spotlight" id="vitrine-spotlight" aria-live="polite"></div>

                <div class="vitrine-dial" id="vitrine-dial">
                    <span class="dial-edge" id="dial-start">01</span>
                    <div class="dial-track-wrap">
                        <input type="range" id="vitrine-slider" min="0" max="0" value="0" step="1" aria-label="Thước đo đồng hồ hương">
                        <div class="dial-ticks" id="dial-ticks" aria-hidden="true"></div>
                    </div>
                    <span class="dial-counter" id="dial-counter">01 / 01</span>
                </div>
            </div>
            <p class="empty" id="empty-state" hidden>Chưa tìm thấy chai phù hợp. Thử tên, thương hiệu hoặc nốt hương khác nhé.</p>
        </section>

        <section class="mood" id="mood">
            <div class="mood-head">
                <p class="overline">TÌM THEO CẢM GIÁC</p>
                <h2>Hôm nay, bạn muốn<br><i>mang theo điều gì?</i></h2>
                <p class="mood-desc">Chọn một trạng thái mùi hương bên phải để lọc nhanh những chai phù hợp nhất trong tủ.</p>
            </div>
            <div class="mood-list">
                <button type="button" data-mood="biển" data-label="Một làn gió mát">
                    <span>Một làn gió mát</span>
                    <small>Hương biển · Cam chanh ↗</small>
                </button>
                <button type="button" data-mood="hoa" data-label="Một cánh hoa mềm">
                    <span>Một cánh hoa mềm</span>
                    <small>Hoa hồng · Hoa trắng · Xạ hương ↗</small>
                </button>
                <button type="button" data-mood="gỗ" data-label="Một dư âm gỗ ấm">
                    <span>Một dư âm gỗ ấm</span>
                    <small>Đàn hương · Tuyết tùng · Da thuộc ↗</small>
                </button>
                <button type="button" data-mood="vani" data-label="Một chút ngọt quyến rũ">
                    <span>Một chút ngọt quyến rũ</span>
                    <small>Vani · Đậu Tonka · Hổ phách ↗</small>
                </button>
                <button type="button" data-mood="khói" data-label="Một nét khói & gia vị">
                    <span>Một nét khói &amp; gia vị</span>
                    <small>Bạch dương · Thuốc lá · Lò sưởi ↗</small>
                </button>
            </div>
        </section>

        <section class="story" id="story">
            <video class="story-ambient-video" muted loop playsinline preload="metadata" poster="{{ asset('themes/shop/default/maison/media/maison-rock-reference.png') }}" aria-hidden="true">
                <source src="{{ route('shop.maison.media', 'media/shallow-loop.mp4') }}" type="video/mp4">
            </video>
            <div class="reveal">
                <p class="overline">HÀNH TRÌNH MÙI HƯƠNG</p>
                <h2>Từ làn sóng đầu<br>đến <i>dư âm cuối.</i></h2>
                <p>Một chai nước hoa là một câu chuyện mang theo bên mình. Hãy bước vào từng thế giới, bắt đầu từ nơi biển đêm gặp ánh trăng.</p>
                <a href="{{ route('shop.home.index') }}">Đi vào câu chuyện dưới biển ↗</a>
            </div>
            <div class="story-image reveal" style="--reveal-delay:100ms">
                <img src="{{ asset('themes/shop/default/maison/media/maison-rock-reference.png') }}" alt="Viên ngọc xanh nằm trong tảng đá giữa biển đêm">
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
                    <li><a href="#collection">Tủ nước hoa (24)</a></li>
                    <li><a href="#collection" onclick="document.querySelector('[data-filter=men]')?.click()">Nước hoa Nam</a></li>
                    <li><a href="#collection" onclick="document.querySelector('[data-filter=women]')?.click()">Nước hoa Nữ</a></li>
                    <li><a href="#collection" onclick="document.querySelector('[data-filter=niche]')?.click()">Unisex &amp; Niche</a></li>
                    <li><a href="#collection" onclick="document.querySelector('[data-filter=decant]')?.click()">Ống chiết &amp; Mini</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>Trải nghiệm</h3>
                <ul class="footer-links">
                    <li><a href="{{ route('shop.home.index') }}">Câu chuyện dưới biển ↗</a></li>
                    <li><a href="#mood">Chọn theo cảm giác</a></li>
                    <li><a href="{{ route('shop.order_tracking.index') }}">{{ app()->getLocale() === 'en' ? 'Order Tracking' : 'Tra cứu đơn hàng' }}</a></li>
                    <li><a href="{{ $bagistoProducts['PERFUME-0104']['url'] ?? route('shop.search.index', ['query' => 'Profondo']) }}">Acqua di Giò Profondo</a></li>
                    <li><a href="{{ $bagistoProducts['PERFUME-0102']['url'] ?? route('shop.search.index', ['query' => 'Bleu de Chanel']) }}">Bleu de Chanel Parfum</a></li>
                    <li><a href="{{ $bagistoProducts['PERFUME-0153']['url'] ?? route('shop.search.index', ['query' => 'Santal 33']) }}">Le Labo Santal 33</a></li>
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
