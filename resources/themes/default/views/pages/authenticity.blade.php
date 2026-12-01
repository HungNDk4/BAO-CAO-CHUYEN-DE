@extends('shop::pages.layout')

@section('title', trans('shop::maison.pages.authenticity.page-title'))

@section('content')
    <section class="mp-hero">
        <div class="mp-hero-inner">
            <div>
                <p class="mp-kicker">{{ trans('shop::maison.pages.authenticity.kicker') }}</p>
                <h1>{{ trans('shop::maison.pages.authenticity.title') }}<br><i>{{ trans('shop::maison.pages.authenticity.title-italic') }}</i></h1>
                <p class="mp-lead">{{ trans('shop::maison.pages.authenticity.lead') }}</p>
            </div>
            <div class="mp-seal-card">
                <span class="mp-seal-value">{{ trans('shop::maison.pages.authenticity.seal-value') }}</span>
                <p>{{ trans('shop::maison.pages.authenticity.seal-label') }}</p>
            </div>
        </div>
    </section>

    <section class="mp-section">
        <h2 class="mp-section-title">{{ trans('shop::maison.pages.authenticity.steps-title') }}</h2>
        <div class="mp-grid-4">
            <article class="mp-card">
                <span class="mp-card-index">01</span>
                <h3>{{ trans('shop::maison.pages.authenticity.step-1-title') }}</h3>
                <p>{{ trans('shop::maison.pages.authenticity.step-1-body') }}</p>
            </article>
            <article class="mp-card">
                <span class="mp-card-index">02</span>
                <h3>{{ trans('shop::maison.pages.authenticity.step-2-title') }}</h3>
                <p>{{ trans('shop::maison.pages.authenticity.step-2-body') }}</p>
            </article>
            <article class="mp-card">
                <span class="mp-card-index">03</span>
                <h3>{{ trans('shop::maison.pages.authenticity.step-3-title') }}</h3>
                <p>{{ trans('shop::maison.pages.authenticity.step-3-body') }}</p>
            </article>
            <article class="mp-card">
                <span class="mp-card-index">04</span>
                <h3>{{ trans('shop::maison.pages.authenticity.step-4-title') }}</h3>
                <p>{{ trans('shop::maison.pages.authenticity.step-4-body') }}</p>
            </article>
        </div>
    </section>

    <section class="mp-section">
        <h2 class="mp-section-title">{{ trans('shop::maison.pages.authenticity.returns-title') }}</h2>
        <div class="mp-table-wrap">
            <table class="mp-table">
                <thead>
                    <tr>
                        <th>{{ trans('shop::maison.pages.authenticity.col-case') }}</th>
                        <th>{{ trans('shop::maison.pages.authenticity.col-window') }}</th>
                        <th>{{ trans('shop::maison.pages.authenticity.col-resolution') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ trans('shop::maison.pages.authenticity.row-1-case') }}</td>
                        <td>{{ trans('shop::maison.pages.authenticity.row-1-window') }}</td>
                        <td>{{ trans('shop::maison.pages.authenticity.row-1-res') }}</td>
                    </tr>
                    <tr>
                        <td>{{ trans('shop::maison.pages.authenticity.row-2-case') }}</td>
                        <td>{{ trans('shop::maison.pages.authenticity.row-2-window') }}</td>
                        <td>{{ trans('shop::maison.pages.authenticity.row-2-res') }}</td>
                    </tr>
                    <tr>
                        <td>{{ trans('shop::maison.pages.authenticity.row-3-case') }}</td>
                        <td>{{ trans('shop::maison.pages.authenticity.row-3-window') }}</td>
                        <td>{{ trans('shop::maison.pages.authenticity.row-3-res') }}</td>
                    </tr>
                    <tr>
                        <td>{{ trans('shop::maison.pages.authenticity.row-4-case') }}</td>
                        <td>{{ trans('shop::maison.pages.authenticity.row-4-window') }}</td>
                        <td>{{ trans('shop::maison.pages.authenticity.row-4-res') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="mp-cta-band">
            <p>{{ trans('shop::maison.pages.authenticity.cta-title') }}</p>
            <a class="mp-btn-gold" href="{{ route('shop.maison.contact') }}">{{ trans('shop::maison.pages.authenticity.cta-btn') }} ↗</a>
        </div>
    </section>
@endsection
