@php
    $footerCatalogCount = $counts['all'] ?? $catalog['counts']['all'] ?? count($catalog['items'] ?? []);
    if ($footerCatalogCount <= 0) {
        $footerCatalogCount = app(\App\Services\MaisonCatalogService::class)->getCabinetCatalog()['counts']['all'];
    }
    $footerShippingInfo = $shippingInfo ?? app(\App\Services\MaisonCatalogService::class)->getShippingConfig();
@endphp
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
            <p class="footer-manifesto">{{ trans('shop::maison.cabinet.footer.manifesto', ['count' => $footerCatalogCount]) }}</p>
            <div class="footer-badges">
                <span>{{ trans('shop::maison.cabinet.footer.badge-authentic') }}</span>
                <span>{{ trans('shop::maison.cabinet.footer.badge-packaging') }}</span>
                <span>@include('shop::partials.maison-shipping-label', ['shippingInfo' => $footerShippingInfo])</span>
            </div>
        </div>

        <div class="footer-col">
            <h3>{{ trans('shop::maison.cabinet.footer.collections-title') }}</h3>
            <ul class="footer-links">
                <li><a href="{{ route('shop.cabinet.index') }}#collection">{{ trans('shop::maison.cabinet.footer.cabinet-link', ['count' => $footerCatalogCount]) }}</a></li>
                <li><a href="{{ route('shop.search.index') }}">{{ trans('shop::maison.cabinet.footer.search-all-link') }}</a></li>
                <li><a href="{{ route('shop.cabinet.index') }}#mood">{{ trans('shop::maison.cabinet.footer.mood-link') }}</a></li>
                <li><a href="{{ route('shop.maison.about') }}">{{ trans('shop::maison.cabinet.footer.about-link') }}</a></li>
                <li><a href="{{ route('shop.order_tracking.index') }}">{{ trans('shop::maison.cabinet.footer.tracking-link') }}</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h3>{{ trans('shop::maison.cabinet.footer.experience-title') }}</h3>
            <ul class="footer-links">
                <li><a href="{{ route('shop.maison.authenticity') }}">{{ trans('shop::maison.cabinet.footer.authenticity-link') }}</a></li>
                <li><a href="{{ route('shop.maison.care') }}">{{ trans('shop::maison.cabinet.footer.care-link') }}</a></li>
                <li><a href="{{ route('shop.maison.faq') }}">{{ trans('shop::maison.cabinet.footer.faq-link') }}</a></li>
                <li><a href="{{ route('shop.maison.contact') }}">{{ trans('shop::maison.cabinet.footer.booking-link') }}</a></li>
                <li><a href="{{ route('shop.home.index') }}">{{ trans('shop::maison.cabinet.footer.ocean-link') }}</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h3>{{ trans('shop::maison.cabinet.footer.atelier-title') }}</h3>
            <p class="footer-atelier-meta">
                <strong>{{ trans('shop::maison.cabinet.footer.cities') }}</strong><br>
                {{ trans('shop::maison.cabinet.footer.hours') }}<br>
                concierge@maisonph.vn
            </p>
            <form class="footer-newsletter" id="footer-newsletter-form">
                <input type="email" required placeholder="{{ trans('shop::maison.cabinet.footer.newsletter-placeholder') }}" aria-label="{{ trans('shop::maison.cabinet.footer.newsletter-aria') }}">
                <button type="submit">{{ trans('shop::maison.cabinet.footer.newsletter-submit') }}</button>
            </form>
        </div>
    </div>

    <div class="footer-bottom">
        <span>© {{ date('Y') }} Maison P&amp;H · Parfumerie de Niche &amp; Couture. {{ trans('shop::maison.cabinet.footer.copyright-tagline') }}</span>
        <div class="footer-bottom-links">
            <a href="{{ route('shop.home.index') }}">Ocean Story</a>
            <a class="footer-top-btn" href="#top">{{ trans('shop::maison.cabinet.footer.back-to-top') }}</a>
        </div>
    </div>
</footer>
