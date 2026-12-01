@extends('shop::pages.layout')

@section('title', trans('shop::maison.pages.contact.page-title'))

@section('content')
    <section class="mp-hero">
        <div class="mp-hero-inner">
            <div>
                <p class="mp-kicker">{{ trans('shop::maison.pages.contact.kicker') }}</p>
                <h1>{{ trans('shop::maison.pages.contact.title') }}<br><i>{{ trans('shop::maison.pages.contact.title-italic') }}</i></h1>
                <p class="mp-lead">{{ trans('shop::maison.pages.contact.lead') }}</p>
            </div>
            <div class="mp-seal-card">
                <span class="mp-seal-value">45′</span>
                <p>{{ trans('shop::maison.pages.contact.hours-value') }}</p>
            </div>
        </div>
    </section>

    <section class="mp-section">
        @if (session('success'))
            <div class="mp-alert-success" role="status">{{ session('success') }}</div>
        @endif

        <div class="mp-contact-grid">
            <div style="display: grid; gap: 20px;">
                <article class="mp-card">
                    <p class="mp-kicker">{{ trans('shop::maison.pages.contact.saigon-badge') }}</p>
                    <h3>{{ trans('shop::maison.about.salon-south-title') }}</h3>
                    <p>{{ trans('shop::maison.pages.contact.saigon-address') }}</p>
                    <p style="margin-top: 12px;"><strong>{{ trans('shop::maison.pages.contact.hours-label') }}:</strong> {{ trans('shop::maison.pages.contact.hours-value') }}</p>
                </article>
                <article class="mp-card">
                    <p class="mp-kicker">{{ trans('shop::maison.pages.contact.hanoi-badge') }}</p>
                    <h3>{{ trans('shop::maison.about.salon-north-title') }}</h3>
                    <p>{{ trans('shop::maison.pages.contact.hanoi-address') }}</p>
                    <p style="margin-top: 12px;"><strong>{{ trans('shop::maison.pages.contact.hotline-label') }}:</strong> {{ trans('shop::maison.pages.contact.hotline-value') }}</p>
                </article>
            </div>

            <div class="mp-form-card">
                <h2 class="mp-section-title" style="margin-bottom: 10px;">{{ trans('shop::maison.pages.contact.form-title') }}</h2>
                <p style="margin: 0; font-size: 13.5px; color: var(--text-secondary); line-height: 1.7;">{{ trans('shop::maison.pages.contact.form-sub') }}</p>

                <form method="POST" action="{{ route('shop.maison.contact.submit') }}" class="mp-form-grid">
                    @csrf
                    <div class="mp-field">
                        <label for="mp-name">{{ trans('shop::maison.pages.contact.field-name') }}</label>
                        <input id="mp-name" name="name" type="text" required value="{{ old('name', auth('customer')->user()?->name) }}" placeholder="{{ trans('shop::maison.pages.contact.field-name-ph') }}">
                    </div>
                    <div class="mp-field">
                        <label for="mp-phone">{{ trans('shop::maison.pages.contact.field-phone') }}</label>
                        <input id="mp-phone" name="phone" type="tel" required value="{{ old('phone', auth('customer')->user()?->phone) }}" placeholder="{{ trans('shop::maison.pages.contact.field-phone-ph') }}">
                    </div>
                    <div class="mp-field">
                        <label for="mp-email">{{ trans('shop::maison.pages.contact.field-email') }}</label>
                        <input id="mp-email" name="email" type="email" value="{{ old('email', auth('customer')->user()?->email) }}" placeholder="{{ trans('shop::maison.pages.contact.field-email-ph') }}">
                    </div>
                    <div class="mp-field">
                        <label for="mp-date">{{ trans('shop::maison.pages.contact.field-date') }}</label>
                        <input id="mp-date" name="preferred_date" type="date" value="{{ old('preferred_date') }}">
                    </div>
                    <div class="mp-field mp-field--full">
                        <label for="mp-salon">{{ trans('shop::maison.pages.contact.field-salon') }}</label>
                        <select id="mp-salon" name="salon" required>
                            <option value="hcm" @selected(old('salon') === 'hcm')>{{ trans('shop::maison.pages.contact.salon-hcm') }}</option>
                            <option value="hn" @selected(old('salon') === 'hn')>{{ trans('shop::maison.pages.contact.salon-hn') }}</option>
                            <option value="online" @selected(old('salon') === 'online')>{{ trans('shop::maison.pages.contact.salon-online') }}</option>
                        </select>
                    </div>
                    <div class="mp-field mp-field--full">
                        <label for="mp-mood">{{ trans('shop::maison.pages.contact.field-mood') }}</label>
                        <textarea id="mp-mood" name="mood" rows="3" placeholder="{{ trans('shop::maison.pages.contact.field-mood-ph') }}">{{ old('mood') }}</textarea>
                    </div>
                    <div class="mp-field mp-field--full">
                        <button type="submit" class="mp-btn-gold">{{ trans('shop::maison.pages.contact.submit-btn') }} ↗</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
