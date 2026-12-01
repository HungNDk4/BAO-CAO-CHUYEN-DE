@extends('shop::pages.layout')

@section('title', trans('shop::maison.pages.faq.page-title'))

@section('content')
    <section class="mp-hero">
        <div class="mp-hero-inner">
            <div>
                <p class="mp-kicker">{{ trans('shop::maison.pages.faq.kicker') }}</p>
                <h1>{{ trans('shop::maison.pages.faq.title') }}<br><i>{{ trans('shop::maison.pages.faq.title-italic') }}</i></h1>
                <p class="mp-lead">{{ trans('shop::maison.pages.faq.lead') }}</p>
            </div>
            <div class="mp-seal-card">
                <span class="mp-seal-value">08</span>
                <p>{{ trans('shop::maison.pages.authenticity.cta-title') }}</p>
            </div>
        </div>
    </section>

    <section class="mp-section">
        <div class="mp-faq-filters" role="tablist">
            <button type="button" class="mp-faq-filter is-active" data-faq-filter="all">{{ trans('shop::maison.pages.faq.cat-all') }}</button>
            <button type="button" class="mp-faq-filter" data-faq-filter="auth">{{ trans('shop::maison.pages.faq.cat-auth') }}</button>
            <button type="button" class="mp-faq-filter" data-faq-filter="shipping">{{ trans('shop::maison.pages.faq.cat-shipping') }}</button>
            <button type="button" class="mp-faq-filter" data-faq-filter="loyalty">{{ trans('shop::maison.pages.faq.cat-loyalty') }}</button>
        </div>

        <div class="mp-faq-list" id="mp-faq-list">
            <details class="mp-faq-item" data-faq-cat="auth" open>
                <summary>{{ trans('shop::maison.pages.faq.q1') }}</summary>
                <div class="mp-faq-answer">{{ trans('shop::maison.pages.faq.a1') }}</div>
            </details>
            <details class="mp-faq-item" data-faq-cat="auth">
                <summary>{{ trans('shop::maison.pages.faq.q2') }}</summary>
                <div class="mp-faq-answer">{{ trans('shop::maison.pages.faq.a2') }}</div>
            </details>
            <details class="mp-faq-item" data-faq-cat="shipping">
                <summary>{{ trans('shop::maison.pages.faq.q3') }}</summary>
                <div class="mp-faq-answer">{{ trans('shop::maison.pages.faq.a3') }}</div>
            </details>
            <details class="mp-faq-item" data-faq-cat="shipping">
                <summary>{{ trans('shop::maison.pages.faq.q4') }}</summary>
                <div class="mp-faq-answer">{{ trans('shop::maison.pages.faq.a4') }}</div>
            </details>
            <details class="mp-faq-item" data-faq-cat="shipping">
                <summary>{{ trans('shop::maison.pages.faq.q5') }}</summary>
                <div class="mp-faq-answer">{{ trans('shop::maison.pages.faq.a5') }}</div>
            </details>
            <details class="mp-faq-item" data-faq-cat="loyalty">
                <summary>{{ trans('shop::maison.pages.faq.q6') }}</summary>
                <div class="mp-faq-answer">{{ trans('shop::maison.pages.faq.a6') }}</div>
            </details>
            <details class="mp-faq-item" data-faq-cat="loyalty">
                <summary>{{ trans('shop::maison.pages.faq.q7') }}</summary>
                <div class="mp-faq-answer">{{ trans('shop::maison.pages.faq.a7') }}</div>
            </details>
            <details class="mp-faq-item" data-faq-cat="auth">
                <summary>{{ trans('shop::maison.pages.faq.q8') }}</summary>
                <div class="mp-faq-answer">{{ trans('shop::maison.pages.faq.a8') }}</div>
            </details>
        </div>

        <div class="mp-cta-band">
            <p>{{ trans('shop::maison.pages.authenticity.cta-title') }}</p>
            <a class="mp-btn-gold" href="{{ route('shop.maison.contact') }}">{{ trans('shop::maison.pages.authenticity.cta-btn') }} ↗</a>
        </div>
    </section>
@endsection

@push('page-scripts')
    <script>
        (function () {
            const buttons = document.querySelectorAll('[data-faq-filter]');
            const items = document.querySelectorAll('[data-faq-cat]');
            buttons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    buttons.forEach((b) => b.classList.remove('is-active'));
                    btn.classList.add('is-active');
                    const cat = btn.dataset.faqFilter;
                    items.forEach((el) => {
                        el.hidden = cat !== 'all' && el.dataset.faqCat !== cat;
                    });
                });
            });
        })();
    </script>
@endpush
