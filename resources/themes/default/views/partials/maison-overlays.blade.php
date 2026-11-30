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
