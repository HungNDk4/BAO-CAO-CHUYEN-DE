@inject ('maisonCatalogService', 'App\Services\MaisonCatalogService')
@inject ('maisonGiftService', 'App\Services\MaisonGiftService')

@php
    $channel = core()->getCurrentChannel();
    $shippingInfo = $maisonCatalogService->getShippingConfig();
    $catalog = $maisonCatalogService->getCabinetCatalog();
    $maisonProducts = $catalog['bySku'];
    $loyaltyTiers = \App\Services\MaisonLoyaltyService::TIERS;
    $giftTiers = $maisonGiftService->getTiers();
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ core()->getCurrentLocale()->direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Về Maison P&amp;H · Atelier de Parfums</title>
    <link rel="icon" sizes="16x16" href="{{ $channel->favicon_url ?? bagisto_asset('images/favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/shop-shell.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/css/maison-about.css') }}?v=1">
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
            giftTiers: @json($giftTiers),
            dbItems: @json($catalog['items']),
            products: @json($maisonProducts)
        };
    </script>
    <script defer src="{{ asset('themes/shop/default/maison/js/catalog-data.js') }}?v=4"></script>
    <script defer src="{{ asset('themes/shop/default/maison/js/shop-shell.js') }}?v=7"></script>
</head>
<body id="top">
    <div class="grain" aria-hidden="true"></div>

    @include('shop::partials.maison-header')

    <main class="about-main">
        <section class="about-hero">
            <video class="about-hero-video" autoplay muted loop playsinline preload="metadata" poster="{{ asset('themes/shop/default/maison/media/surface.png') }}" aria-hidden="true">
                <source src="{{ route('shop.maison.media', 'media/shallow-loop.mp4') }}" type="video/mp4">
            </video>
            <div class="about-hero-veil" aria-hidden="true"></div>
            <div class="about-hero-inner">
                <div>
                    <p class="about-kicker">MAISON P&amp;H · ATELIER DE PARFUMS · EST. SAIGON</p>
                    <h1>Nơi mùi hương<br>trở thành <i>ký ức.</i></h1>
                    <p class="about-hero-lead">
                        Lấy cảm hứng từ khoảnh khắc "Giờ Xanh" khi biển đêm gặp ánh trăng, Maison P&amp;H được sinh ra như một tủ lưu trữ mùi hương tinh tuyển — nơi mỗi chai nước hoa chính hãng được trân trọng như một tác phẩm nghệ thuật sống trên làn da.
                    </p>
                    <div class="about-hero-actions">
                        <a class="about-btn-gold" href="{{ route('shop.cabinet.index') }}#collection">Bước vào Tủ nước hoa <span>↗</span></a>
                        <a class="about-btn-ghost" href="#privileges">Đặc quyền &amp; Quà tặng <span>↓</span></a>
                    </div>
                </div>
                <div class="about-coords">
                    <div class="about-coord-block">
                        <span>Saigon Atelier</span>
                        <strong>10.7769° N · 106.7009° E</strong>
                        <small>09:00 — 21:30 · TP. Hồ Chí Minh</small>
                    </div>
                    <div class="about-coord-block">
                        <span>Hanoi Salon</span>
                        <strong>21.0285° N · 105.8542° E</strong>
                        <small>09:00 — 21:30 · Hà Nội</small>
                    </div>
                    <div class="about-coord-block">
                        <span>Triết lý tuyển chọn</span>
                        <strong>Niche &amp; Couture Nguyên Bản</strong>
                        <small>Cam kết bồi hoàn 200% nếu phát hiện hàng giả</small>
                    </div>
                </div>
            </div>
        </section>

        <section class="about-manifesto">
            <div class="about-manifesto-inner">
                <div>
                    <p class="about-chapter-num">01 / TUYÊN NGÔN NHÀ HƯƠNG</p>
                    <h2>Không chỉ là nước hoa,<br>mà là <i>nghi thức cảm xúc.</i></h2>
                    <p class="about-prose">
                        Giữa hàng nghìn mùi hương công nghiệp đại trà, Maison P&amp;H chọn đi chậm lại: kiểm định từng lô hàng theo batch code hãng, lưu trữ trong điều kiện nhiệt độ ổn định 20°C tránh ánh nắng trực tiếp và chọn lọc từ các nhà điều hương danh tiếng Paris, Milan, London đến New York.
                    </p>
                    <p class="about-prose">
                        Dù bạn bắt đầu hành trình bằng một ống chiết 10ml hay sưu tầm những tuyệt tác fullbox hiếm gặp, mỗi đơn hàng rời khỏi Atelier đều được đóng gói 2 lớp chống sốc vòi xịt cùng thiệp viết tay và quà tặng trải nghiệm đi kèm.
                    </p>
                    <div class="about-metrics">
                        <div class="about-metric">
                            <strong>{{ $catalog['counts']['all'] }}+</strong>
                            <span>Tuyệt tác hương thơm đang trưng bày</span>
                        </div>
                        <div class="about-metric">
                            <strong>100%</strong>
                            <span>Chính hãng nguyên seal &amp; chiết chai gốc</span>
                        </div>
                        <div class="about-metric">
                            <strong>200%</strong>
                            <span>Cam kết bồi hoàn nếu phát hiện hàng giả</span>
                        </div>
                    </div>
                </div>

                <div class="about-visual-frame">
                    <img src="{{ asset('themes/shop/default/maison/media/maison-rock-reference.png') }}" alt="Không gian cảm hứng Giờ Xanh của Maison P&H">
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
                    <p class="about-kicker">02 / CHUẨN MỰC ATELIER</p>
                    <h2>Ba lời hứa giữ hương <i>ở lại thật lâu.</i></h2>
                </div>
                <p class="about-head-sub">Mọi chi tiết từ kiểm định nguồn gốc, kỹ thuật chiết chân không đến trải nghiệm mở hộp đều tuân theo chuẩn mực khắt khe nhất.</p>
            </div>
            <div class="about-pillars-grid">
                <article class="about-pillar">
                    <span class="about-pillar-index">I.</span>
                    <h3>Kiểm định nguyên bản tuyệt đối</h3>
                    <p>Toàn bộ sản phẩm được đối soát mã batch, nguồn nhập khẩu chính ngạch và kiểm tra áp suất vòi xịt trước khi niêm phong. Khách hàng được đồng kiểm ngoại quan trước khi thanh toán.</p>
                </article>
                <article class="about-pillar">
                    <span class="about-pillar-index">II.</span>
                    <h3>Mọi đơn hàng đều có quà Atelier</h3>
                    <p>Từ hóa đơn đầu tiên trên 0 ₫, khách hàng luôn nhận kèm thiệp viết tay, 1 ống thử Vial 2ml chính hãng và túi Tote vải Atelier. Giá trị hóa đơn càng cao, bộ quà tặng càng nâng cấp tương xứng.</p>
                </article>
                <article class="about-pillar">
                    <span class="about-pillar-index">III.</span>
                    <h3>Hạng thành viên minh bạch 6 tháng</h3>
                    <p>Hệ thống tự động ghi nhận tổng chi tiêu trong 6 tháng gần nhất để nâng hạng Bạc, Vàng, Bạch Kim kèm mức chiết khấu 3%–10% áp dụng thẳng vào giỏ hàng, và rà soát công bằng theo chu kỳ.</p>
                </article>
            </div>
        </section>

        <section class="about-privileges" id="privileges">
            <div class="about-section-head">
                <div>
                    <p class="about-kicker">03 / ĐẶC QUYỀN &amp; QUÀ TẶNG KÈM</p>
                    <h2>Xếp hạng thành viên &amp; <i>quà tặng theo hóa đơn.</i></h2>
                </div>
                <p class="about-head-sub">Minh bạch từng mốc chi tiêu — mọi ưu đãi và quà tặng đều được tự động tính toán khi bạn đăng nhập và đặt hàng.</p>
            </div>

            <div class="about-ledger-grid">
                <div class="about-ledger-card">
                    <p class="about-kicker">LOYALTY PROGRAM · CHU KỲ 6 THÁNG</p>
                    <h3>Xếp hạng Khách hàng</h3>
                    <p class="about-ledger-intro">Chi tiêu càng nhiều trong 6 tháng gần nhất, hạng càng cao và tự động giảm giá trên mọi đơn hàng. Nếu không duy trì chi tiêu sau 6 tháng, hạng tự động điều chỉnh về bậc tương ứng.</p>
                    <div class="about-tier-list">
                        @foreach ($loyaltyTiers as $tier)
                            <div class="about-tier-row">
                                <div class="about-tier-top">
                                    <strong>{{ $tier['name'] }} · {{ $tier['english'] }}</strong>
                                    <span>{{ $tier['minSpend'] > 0 ? 'Từ ' . core()->currency($tier['minSpend']) : 'Mặc định' }}</span>
                                </div>
                                <p>{{ implode(' · ', $tier['perks']) }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="about-ledger-card">
                    <p class="about-kicker">COMPLIMENTARY GIFTS · MỌI PHÂN KHÚC</p>
                    <h3>Quà tặng kèm theo hóa đơn</h3>
                    <p class="about-ledger-intro">Không để khách hàng ra về tay không — mọi phân khúc hóa đơn đều được đóng gói sẵn quà tặng kèm và ghi nhận tự động trên phiếu đơn hàng.</p>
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
                    <p class="about-kicker">ATELIER NAM BỘ</p>
                    <h3>TP. Hồ Chí Minh</h3>
                    <p>Không gian thử hương yên tĩnh với hơn 100 tuyệt tác niche &amp; couture, tư vấn trực tiếp theo cá tính và hoàn cảnh sử dụng.</p>
                    <p><strong>Giờ mở cửa:</strong> 09:00 — 21:30 (Thứ 2 – Chủ nhật)</p>
                    <p><strong>Liên hệ:</strong> concierge@maisonph.vn</p>
                </div>
                <div class="about-salon">
                    <p class="about-kicker">SALON BẮC BỘ</p>
                    <h3>Hà Nội</h3>
                    <p>Phòng trải nghiệm tầng hương theo mùa, dịch vụ gói quà thủ công, viết thiệp tay và khắc tên cho các phiên bản quà tặng đặc biệt.</p>
                    <p><strong>Giờ mở cửa:</strong> 09:00 — 21:30 (Thứ 2 – Chủ nhật)</p>
                    <p><strong>Liên hệ:</strong> concierge@maisonph.vn</p>
                </div>
            </div>

            <div class="about-cta-band">
                <p>Sẵn sàng tìm thấy mùi hương mang tên riêng của bạn?</p>
                <a class="about-btn-gold" href="{{ route('shop.cabinet.index') }}#collection">Khám phá Tủ Xoay 3D <span>↗</span></a>
            </div>
        </section>
    </main>

    @include('shop::partials.maison-footer')
    @include('shop::partials.maison-overlays')
</body>
</html>
