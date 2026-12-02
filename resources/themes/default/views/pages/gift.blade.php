@extends('shop::pages.layout')
@section('title', trans('shop::atelier.wrap'))
@section('content')
    <section class="mp-section">
        <h1>{{ trans('shop::atelier.wrap') }}</h1>
        <form class="mp-form-grid" method="post" action="{{ route('shop.maison.gift.save') }}">
            @csrf
            <label><input type="checkbox" name="wrap" value="1" @checked(old('_token') ? old('wrap') : $cart->maison_gift_wrap)> {{ trans('shop::atelier.wrap-order') }}</label>
            <div class="mp-field mp-field--full">
                <label for="gift-occasion">{{ trans('shop::atelier.occasion') }}</label>
                <select id="gift-occasion" onchange="if (this.value) { const card = this.form.elements.message; card.value = (card.value.trim() + ' ' + this.value).trim().slice(0, 240); card.focus(); this.selectedIndex = 0; }">
                    <option value="">{{ trans('shop::atelier.choose-card') }}</option>
                    @foreach (['birthday','thanks','anniversary'] as $occasion)
                        <option value="{{ trans('shop::atelier.card-'.$occasion) }}">{{ trans('shop::atelier.'.$occasion) }}</option>
                    @endforeach
                </select>
                <label for="gift-message">{{ trans('shop::atelier.card') }}</label>
                <textarea id="gift-message" name="message" maxlength="240">{{ old('message', $cart->maison_gift_message) }}</textarea>
                @error('message')<span>{{ $message }}</span>@enderror
            </div>
            <button class="mp-btn-gold">{{ trans('shop::atelier.save') }}</button>
        </form>
    </section>
@endsection
