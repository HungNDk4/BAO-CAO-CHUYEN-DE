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
            <a href="{{ route('shop.cabinet.index') }}#collection" class="{{ request()->routeIs('shop.cabinet.index') ? 'active' : '' }}">Tủ nước hoa</a>
            <a href="{{ route('shop.maison.about') }}" class="{{ request()->routeIs('shop.maison.about') ? 'active' : '' }}">Về Maison P&amp;H</a>
            <a href="{{ route('shop.home.index') }}">Câu chuyện biển</a>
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
