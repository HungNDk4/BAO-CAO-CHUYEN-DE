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
                    @foreach ($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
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
                        <label for="mp-slot">{{ trans('shop::atelier.slot') }}</label>
                        <select id="mp-slot" name="slot_id" required>
                            <option value="">{{ trans($slots->isEmpty() ? 'shop::atelier.empty' : 'shop::atelier.slot') }}</option>
                            @foreach ($slots as $slot)
                                <option value="{{ $slot->id }}" @selected((int) old('slot_id') === $slot->id)>{{ trans('shop::maison.pages.contact.salon-'.$slot->salon) }} · {{ $slot->starts_at }} · {{ trans('shop::atelier.remaining', ['n' => $slot->capacity - $slot->occupied]) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mp-field mp-field--full">
                        <label for="mp-mood">{{ trans('shop::maison.pages.contact.field-mood') }}</label>
                        <textarea id="mp-mood" name="mood" rows="3" placeholder="{{ trans('shop::maison.pages.contact.field-mood-ph') }}">{{ old('mood') }}</textarea>
                    </div>
                    <div class="mp-field mp-field--full">
                        <button @disabled($slots->isEmpty()) type="submit" class="mp-btn-gold">{{ trans('shop::maison.pages.contact.submit-btn') }} ↗</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
    <section class="mp-section">
        <div class="mp-form-card">
            <h2 class="mp-section-title" style="margin-bottom: 10px;">{{ trans('shop::atelier.manage') }}</h2>
            <form method="post" action="{{ route('shop.maison.booking.manage') }}" class="mp-form-grid">
                @csrf
                <div class="mp-field">
                    <label for="mp-lookup-ref">{{ trans('shop::atelier.reference') }}</label>
                    <input id="mp-lookup-ref" name="reference" type="text" required value="{{ $booking->reference ?? '' }}" placeholder="ATELIER-XXXX">
                </div>
                <div class="mp-field">
                    <label for="mp-lookup-phone">{{ trans('shop::maison.pages.contact.field-phone') }}</label>
                    <input id="mp-lookup-phone" name="phone" type="tel" required value="{{ $booking->phone ?? '' }}" placeholder="{{ trans('shop::maison.pages.contact.field-phone-ph') }}">
                </div>
                <div class="mp-field mp-field--full">
                    <button class="mp-btn-gold" name="action" value="view">{{ trans('shop::atelier.view') }} ↗</button>
                </div>
                @isset($booking)
                    <div class="mp-field mp-field--full mp-booking-status">
                        <p>{{ $booking->starts_at }} · {{ trans('shop::maison.pages.contact.salon-'.$booking->salon) }} · <strong>{{ trans('shop::atelier.'.$booking->status) }}</strong></p>
                    </div>
                    @if (in_array($booking->status, ['pending', 'confirmed']))
                        <div class="mp-field mp-field--full">
                            <label for="mp-move-slot">{{ trans('shop::atelier.slot') }}</label>
                            <select id="mp-move-slot" name="slot_id" aria-label="{{ trans('shop::atelier.slot') }}">
                                <option value="">{{ trans('shop::atelier.slot') }}</option>
                                @foreach ($slots as $slot)
                                    <option value="{{ $slot->id }}">{{ trans('shop::maison.pages.contact.salon-'.$slot->salon) }} · {{ $slot->starts_at }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mp-field mp-field--full mp-booking-actions">
                            <button class="mp-btn-gold" name="action" value="move">{{ trans('shop::atelier.move') }}</button>
                            <button class="mp-btn-outline" name="action" value="cancel">{{ trans('shop::atelier.cancel') }}</button>
                        </div>
                    @endif
                @endisset
            </form>
        </div>
    </section>
@endsection
