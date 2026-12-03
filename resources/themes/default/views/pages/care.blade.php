@extends('shop::pages.layout')

@section('title', trans('shop::maison.pages.care.page-title'))

@section('content')
    <section class="mp-hero">
        <div class="mp-hero-inner">
            <div>
                <p class="mp-kicker">{{ trans('shop::maison.pages.care.kicker') }}</p>
                <h1>{{ trans('shop::maison.pages.care.title') }}<br><i>{{ trans('shop::maison.pages.care.title-italic') }}</i></h1>
                <p class="mp-lead">{{ trans('shop::maison.pages.care.lead') }}</p>
            </div>
            <div class="mp-seal-card">
                <span class="mp-seal-value">18–22°C</span>
                <p>{{ trans('shop::maison.pages.care.rule-1-title') }}</p>
            </div>
        </div>
    </section>

    <section class="mp-section">
        <h2 class="mp-section-title">{{ trans('shop::maison.pages.care.rules-title') }}</h2>
        <div class="mp-grid-4">
            <article class="mp-card">
                <span class="mp-card-index">{{ trans('shop::maison.pages.care.rule-1-metric') }}</span>
                <h3>{{ trans('shop::maison.pages.care.rule-1-title') }}</h3>
                <p>{{ trans('shop::maison.pages.care.rule-1-body') }}</p>
            </article>
            <article class="mp-card">
                <span class="mp-card-index">{{ trans('shop::maison.pages.care.rule-2-metric') }}</span>
                <h3>{{ trans('shop::maison.pages.care.rule-2-title') }}</h3>
                <p>{{ trans('shop::maison.pages.care.rule-2-body') }}</p>
            </article>
            <article class="mp-card">
                <span class="mp-card-index">{{ trans('shop::maison.pages.care.rule-3-metric') }}</span>
                <h3>{{ trans('shop::maison.pages.care.rule-3-title') }}</h3>
                <p>{{ trans('shop::maison.pages.care.rule-3-body') }}</p>
            </article>
            <article class="mp-card">
                <span class="mp-card-index">{{ trans('shop::maison.pages.care.rule-4-metric') }}</span>
                <h3>{{ trans('shop::maison.pages.care.rule-4-title') }}</h3>
                <p>{{ trans('shop::maison.pages.care.rule-4-body') }}</p>
            </article>
        </div>
    </section>

    <section class="mp-section">
        <h2 class="mp-section-title">{{ trans('shop::maison.pages.care.ritual-title') }}</h2>
        <div class="mp-grid-3">
            <article class="mp-card">
                <p class="mp-kicker">{{ trans('shop::maison.pages.care.ritual-1-step') }}</p>
                <h3>{{ trans('shop::maison.pages.care.ritual-1-title') }}</h3>
                <p>{{ trans('shop::maison.pages.care.ritual-1-body') }}</p>
            </article>
            <article class="mp-card">
                <p class="mp-kicker">{{ trans('shop::maison.pages.care.ritual-2-step') }}</p>
                <h3>{{ trans('shop::maison.pages.care.ritual-2-title') }}</h3>
                <p>{{ trans('shop::maison.pages.care.ritual-2-body') }}</p>
            </article>
            <article class="mp-card">
                <p class="mp-kicker">{{ trans('shop::maison.pages.care.ritual-3-step') }}</p>
                <h3>{{ trans('shop::maison.pages.care.ritual-3-title') }}</h3>
                <p>{{ trans('shop::maison.pages.care.ritual-3-body') }}</p>
            </article>
        </div>

        <div class="mp-cta-band">
            <p>{{ trans('shop::maison.about.cta-lead') }}</p>
            <a class="mp-btn-gold" href="{{ route('shop.cabinet.index') }}#collection">{{ trans('shop::maison.about.cta-btn') }} ↗</a>
        </div>
    </section>
@endsection
