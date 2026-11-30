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
                <li><a href="{{ route('shop.search.index') }}">Tìm kiếm toàn cửa hàng</a></li>
                <li><a href="{{ route('shop.compare.index') }}">So sánh mùi hương</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h3>Trải nghiệm &amp; Tài khoản</h3>
            <ul class="footer-links">
                <li><a href="{{ route('shop.home.index') }}">Câu chuyện dưới biển ↗</a></li>
                <li><a href="{{ route('shop.maison.about') }}">Về Maison P&amp;H</a></li>
                <li><a href="{{ route('shop.checkout.cart.index') }}">Giỏ hàng của bạn</a></li>
                <li><a href="{{ route('shop.checkout.onepage.index') }}">Thanh toán đơn hàng</a></li>
                <li><a href="{{ route('shop.order_tracking.index') }}">{{ app()->getLocale() === 'en' ? 'Order Tracking' : 'Tra cứu đơn hàng' }}</a></li>
                @auth('customer')
                    <li><a href="{{ route('shop.customers.account.index') }}">Tài khoản khách hàng</a></li>
                @else
                    <li><a href="{{ route('shop.customer.session.index') }}">Đăng nhập / Đăng ký</a></li>
                @endauth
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
