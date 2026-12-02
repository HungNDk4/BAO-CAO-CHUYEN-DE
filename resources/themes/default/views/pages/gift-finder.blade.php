@extends('shop::pages.layout')
@section('title', trans('shop::atelier.gift-finder'))
@section('content')
    <section class="mp-section">
        <h1 class="mp-section-title">{{ trans('shop::atelier.gift-finder') }}</h1>
        <form class="mp-form-grid" method="get">
            <div class="mp-field">
                <label for="budget">{{ trans('shop::atelier.budget') }}</label>
                <input id="budget" name="budget" type="number" min="1" max="999999999" value="{{ $input['budget'] ?? '' }}" required>
            </div>
            <div class="mp-field">
                <label for="mood">{{ trans('shop::atelier.preference') }}</label>
                <select id="mood" name="mood">
                    <option value="">{{ trans('shop::atelier.unknown') }}</option>
                    @foreach ($moods as $key => $label)
                        <option value="{{ $key }}" @selected(($input['mood'] ?? '') === $key)>{{ trans('shop::maison.cabinet.mood.'.$label.'-label') }}</option>
                    @endforeach
                </select>
            </div>
            <button class="mp-btn-gold">{{ trans('shop::atelier.search') }}</button>
        </form>
        @if (request()->has('budget'))
            <div class="mp-contact-grid">
                @forelse ($matches as $item)
                    <a class="mp-card" href="{{ $item['url'] }}">
                        <img src="{{ $item['image'] }}" alt="" width="160" height="160">
                        <h2>{{ $item['fullName'] }}</h2><p>{{ core()->currency($item['price']) }}</p>
                        <p>{{ isset($moods[$input['mood'] ?? '']) ? trans('shop::maison.cabinet.mood.'.$moods[$input['mood']].'-label') : trans('shop::maison.categories.decant') }}</p>
                    </a>
                @empty
                    <p>{{ trans('shop::atelier.no-match') }}</p>
                @endforelse
            </div>
        @endif
    </section>
@endsection
