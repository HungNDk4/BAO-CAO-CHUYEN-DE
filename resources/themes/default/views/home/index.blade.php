@if (! empty($preview))
    @php
        $channel = core()->getCurrentChannel();
    @endphp

    @push ('meta')
        <meta name="title" content="{{ $channel->home_seo['meta_title'] ?? '' }}" />
        <meta name="description" content="{{ $channel->home_seo['meta_description'] ?? '' }}" />
        <meta name="keywords" content="{{ $channel->home_seo['meta_keywords'] ?? '' }}" />
    @endPush

    @push('scripts')
        @if (! empty($categories))
            <script>
                localStorage.setItem('categories', JSON.stringify(@json($categories)));
            </script>
        @endif
    @endpush

    <x-shop::layouts>
        <x-slot:title>
            {{ $channel->home_seo['meta_title'] ?? '' }}
        </x-slot>

        @foreach ($sections as $section)
            @php
                $data = $section->options;
                $marks = ! $section->getTypeInstance()?->rendersInLayout();
            @endphp

            @if ($marks)
                <div
                    data-section-id="{{ $section->id }}"
                    data-section-name="{{ $section->name }}"
                >
            @endif

            @switch ($section->type)
                @case (\Webkul\Theme\Enums\SectionTypeEnum::IMAGE_CAROUSEL->value)
                    <x-shop::carousel
                        :options="$section->getTypeInstance()?->sanitize((array) $data) ?? $data"
                        aria-label="{{ trans('shop::app.home.index.image-carousel') }}"
                    />
                    @break
                @case (\Webkul\Theme\Enums\SectionTypeEnum::STATIC_CONTENT->value)
                    @if (! empty($data['css']))
                        @push ('styles')
                            <style>{!! $data['css'] !!}</style>
                        @endpush
                    @endif
                    @if (! empty($data['html']))
                        {!! $data['html'] !!}
                    @endif
                    @break
                @case (\Webkul\Theme\Enums\SectionTypeEnum::CATEGORY_CAROUSEL->value)
                    <x-shop::categories.carousel
                        :title="$data['title'] ?? ''"
                        :src="route('shop.api.categories.index', $data['filters'] ?? [])"
                        :navigation-link="route('shop.home.index')"
                        aria-label="{{ trans('shop::app.home.index.categories-carousel') }}"
                    />
                    @break
                @case (\Webkul\Theme\Enums\SectionTypeEnum::PRODUCT_CAROUSEL->value)
                    <x-shop::products.carousel
                        :title="$data['title'] ?? ''"
                        :src="route('shop.api.products.index', $data['filters'] ?? [])"
                        :navigation-link="route('shop.search.index', $data['filters'] ?? [])"
                        aria-label="{{ trans('shop::app.home.index.product-carousel') }}"
                    />
                    @break
            @endswitch

            @if ($marks)
                </div>
            @endif
        @endforeach

        @include('shop::home.preview-bridge')
    </x-shop::layouts>
@else
@inject ('productRepository', 'Webkul\Product\Repositories\ProductRepository')

@php
    $channel = core()->getCurrentChannel();

    $signatureSkus = [
        'PERFUME-0104',
        'PERFUME-0102',
        'PERFUME-0153',
    ];

    $productUrls = [];

    try {
        $dbProducts = $productRepository->findWhereIn('sku', $signatureSkus);

        foreach ($dbProducts as $dbProduct) {
            $productUrls[$dbProduct->sku] = $dbProduct->url_key
                ? route('shop.product_or_category.index', $dbProduct->url_key)
                : route('shop.search.index', ['query' => $dbProduct->name]);
        }
    } catch (\Throwable $e) {
        $productUrls = [];
    }

    $profondoUrl = $productUrls['PERFUME-0104'] ?? route('shop.search.index', ['query' => 'Profondo']);
    $bleuUrl = $productUrls['PERFUME-0102'] ?? route('shop.search.index', ['query' => 'Bleu de Chanel']);
    $santalUrl = $productUrls['PERFUME-0153'] ?? route('shop.search.index', ['query' => 'Santal 33']);

    $landingBaseQuery = \Illuminate\Support\Arr::except(request()->query(), ['locale']);
    $landingViUrl = request()->url().'?'.http_build_query(array_merge($landingBaseQuery, ['locale' => 'vi']));
    $landingEnUrl = request()->url().'?'.http_build_query(array_merge($landingBaseQuery, ['locale' => 'en']));
    $currentLocale = app()->getLocale();
@endphp
<!doctype html>
<html lang="{{ $currentLocale }}" dir="{{ core()->getCurrentLocale()->direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ trans('landing.title') }} · Maison P&amp;H</title>
    <meta name="title" content="{{ $channel->home_seo['meta_title'] ?? trans('landing.title').' · Maison P&H' }}">
    <meta name="description" content="{{ $channel->home_seo['meta_description'] ?? '' }}">
    <link rel="icon" sizes="16x16" href="{{ $channel->favicon_url ?? bagisto_asset('images/favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('themes/shop/default/maison/ocean/ocean-story.css') }}?v=mobile4">
    <script defer src="{{ asset('themes/shop/default/maison/ocean/ocean-story.js') }}?v=mobile3"></script>
    <script defer src="{{ asset('themes/shop/default/maison/ocean/ocean-audio.js') }}?v=3"></script>
</head>
<body class="guided-ocean" data-ocean-depth="0">
    <div class="backdrop" aria-hidden="true">
        <div class="plane">
            <video id="idle" src="{{ asset('themes/shop/default/maison/ocean/coast/surface.mp4') }}" poster="{{ asset('themes/shop/default/maison/ocean/coast/surface.jpg') }}" muted playsinline disablepictureinpicture disableremoteplayback preload="auto"></video>
            <video id="shallow" src="{{ asset('themes/shop/default/maison/ocean/coast/profondo.mp4') }}" muted playsinline disablepictureinpicture disableremoteplayback preload="auto"></video>
            <video id="rift" src="{{ asset('themes/shop/default/maison/ocean/coast/bleu.mp4') }}" muted playsinline disablepictureinpicture disableremoteplayback preload="auto"></video>
            <video id="floor" src="{{ asset('themes/shop/default/maison/ocean/coast/santal.mp4') }}" muted playsinline disablepictureinpicture disableremoteplayback preload="metadata"></video>
            <video id="tx-submerge" class="tx-video" src="{{ asset('themes/shop/default/maison/ocean/coast/down-1.mp4') }}" muted playsinline disablepictureinpicture disableremoteplayback preload="auto"></video>
            <video id="tx-approach-rift" class="tx-video" src="{{ asset('themes/shop/default/maison/ocean/coast/down-2.mp4') }}" muted playsinline disablepictureinpicture disableremoteplayback preload="auto"></video>
            <video id="tx-approach-floor" class="tx-video" src="{{ asset('themes/shop/default/maison/ocean/coast/down-3.mp4') }}?v=2" muted playsinline disablepictureinpicture disableremoteplayback preload="metadata"></video>
            <video id="tx-rise-surface" class="tx-video" src="{{ asset('themes/shop/default/maison/ocean/coast/up-1.mp4') }}" muted playsinline disablepictureinpicture disableremoteplayback preload="metadata"></video>
            <video id="tx-rise-rift" class="tx-video" src="{{ asset('themes/shop/default/maison/ocean/coast/up-2.mp4') }}" muted playsinline disablepictureinpicture disableremoteplayback preload="metadata"></video>
            <video id="tx-rise-floor" class="tx-video" src="{{ asset('themes/shop/default/maison/ocean/coast/up-3.mp4') }}?v=2" muted playsinline disablepictureinpicture disableremoteplayback preload="metadata"></video>
            <canvas
                id="ocean-canvas"
                data-frame-count="138"
                data-retry-gem="{{ trans('landing.retry_gem') }}"
            ></canvas>
        </div>
        <div class="veil"></div>
    </div>

    <audio id="surface-sound" src="{{ route('shop.maison.media', 'ocean/preview-media/surface.m4a') }}" loop preload="none"></audio>
    <audio id="water-sound" src="{{ route('shop.maison.media', 'ocean/preview-media/underwater.m4a') }}" loop preload="none"></audio>
    <button class="sound-toggle" type="button" aria-pressed="false" data-on="{{ trans('landing.sound_on') }}" data-off="{{ trans('landing.sound_off') }}">{{ trans('landing.sound_on') }}</button>

    <header class="ocean-header">
        <a class="brand" href="#surface" data-chapter-jump="0">Maison P&amp;H</a>
        <nav class="locale-nav" aria-label="Language">
            <a href="{{ $landingViUrl }}" lang="vi" hreflang="vi" class="{{ $currentLocale === 'vi' ? 'is-current' : '' }}">VI</a>
            <span aria-hidden="true">/</span>
            <a href="{{ $landingEnUrl }}" lang="en" hreflang="en" class="{{ $currentLocale === 'en' ? 'is-current' : '' }}">EN</a>
        </nav>
        <a class="header-cta" href="{{ route('shop.cabinet.index') }}">{{ trans('landing.explore') }} ↗</a>
    </header>

    <main class="guided-stage" id="guided-stage">
        <section class="chapter-slide is-active" id="surface" data-chapter="0" aria-labelledby="title">
            <div class="chapter-inner">
                <h1 id="title">{{ trans('landing.hour') }} <i>{{ trans('landing.blue') }}</i></h1>
                <p class="chapter-lead">{{ trans('landing.intro') }}<br>{{ trans('landing.intro_end') }}</p>
            </div>
            <div class="plane target-plane">
                <a class="coast-bottle coast-bottle-0" href="{{ $profondoUrl }}"><span>Acqua di Giò Profondo ↗</span></a>
                <a class="coast-bottle coast-bottle-1" href="{{ $bleuUrl }}"><span>Bleu de Chanel ↗</span></a>
                <a class="coast-bottle coast-bottle-2" href="{{ $santalUrl }}"><span>Santal 33 ↗</span></a>
            </div>
            <p class="status" role="status"></p>
            <a href="#profondo" class="down" data-chapter-jump="1">↓ &nbsp; {{ trans('landing.dive') }}</a>
        </section>

        <section class="chapter-slide chapter-showcase" id="profondo" data-chapter="1" aria-hidden="true">
            <div class="chapter-inner">
                <p class="place">{{ trans('landing.surface') }}</p>
                <h2>Acqua di Giò<br><i>Profondo</i></h2>
                <p class="chapter-lead">{{ trans('landing.surface_story') }}</p>
                <a class="product" href="{{ $profondoUrl }}">
                    <img src="{{ asset('themes/shop/default/maison/ocean/acqua-di-gio-profondo.png') }}" alt="Acqua di Giò Profondo">
                    <span>{{ trans('landing.discover') }} Profondo ↗</span>
                </a>
            </div>
            <article class="story-panel" aria-label="Acqua di Giò Profondo">
                <p class="story-panel-kicker">{{ trans('landing.profondo_kicker') }}</p>
                <h3 class="story-panel-title">{{ trans('landing.profondo_story_title') }}</h3>
                <p class="story-panel-body">{{ trans('landing.profondo_story_p1') }}</p>
                <p class="story-panel-body">{{ trans('landing.profondo_story_p2') }}</p>
                <dl class="story-panel-notes">
                    <div>
                        <dt>{{ trans('landing.note_top') }}</dt>
                        <dd>{{ trans('landing.profondo_note_top') }}</dd>
                    </div>
                    <div>
                        <dt>{{ trans('landing.note_heart') }}</dt>
                        <dd>{{ trans('landing.profondo_note_heart') }}</dd>
                    </div>
                    <div>
                        <dt>{{ trans('landing.note_base') }}</dt>
                        <dd>{{ trans('landing.profondo_note_base') }}</dd>
                    </div>
                </dl>
                <p class="story-panel-mood">{{ trans('landing.profondo_mood') }}</p>
            </article>
            <a class="chapter-advance" href="#bleu" data-chapter-jump="2">
                Bleu de Chanel <span aria-hidden="true">↓</span>
            </a>
        </section>

        <section class="chapter-slide chapter-showcase" id="bleu" data-chapter="2" aria-hidden="true">
            <div class="chapter-inner">
                <p class="place">{{ trans('landing.rift') }}</p>
                <h2>Bleu de <i>Chanel</i></h2>
                <p class="chapter-lead">{{ trans('landing.rift_story') }}</p>
                <a class="product" href="{{ $bleuUrl }}">
                    <img src="{{ asset('themes/shop/default/maison/ocean/bleu-de-chanel-parfum.png') }}" alt="Bleu de Chanel">
                    <span>{{ trans('landing.discover') }} Bleu de Chanel ↗</span>
                </a>
            </div>
            <article class="story-panel" aria-label="Bleu de Chanel">
                <p class="story-panel-kicker">{{ trans('landing.bleu_kicker') }}</p>
                <h3 class="story-panel-title">{{ trans('landing.bleu_story_title') }}</h3>
                <p class="story-panel-body">{{ trans('landing.bleu_story_p1') }}</p>
                <p class="story-panel-body">{{ trans('landing.bleu_story_p2') }}</p>
                <dl class="story-panel-notes">
                    <div>
                        <dt>{{ trans('landing.note_top') }}</dt>
                        <dd>{{ trans('landing.bleu_note_top') }}</dd>
                    </div>
                    <div>
                        <dt>{{ trans('landing.note_heart') }}</dt>
                        <dd>{{ trans('landing.bleu_note_heart') }}</dd>
                    </div>
                    <div>
                        <dt>{{ trans('landing.note_base') }}</dt>
                        <dd>{{ trans('landing.bleu_note_base') }}</dd>
                    </div>
                </dl>
                <p class="story-panel-mood">{{ trans('landing.bleu_mood') }}</p>
            </article>
            <a class="chapter-advance" href="#santal" data-chapter-jump="3">
                Santal 33 <span aria-hidden="true">↓</span>
            </a>
        </section>

        <section class="chapter-slide chapter-showcase" id="santal" data-chapter="3" aria-hidden="true">
            <div class="chapter-inner">
                <p class="place">{{ trans('landing.floor') }}</p>
                <h2>Santal <i>33</i></h2>
                <p class="chapter-lead">{{ trans('landing.floor_story') }}</p>
                <a class="product" href="{{ $santalUrl }}">
                    <img src="{{ asset('themes/shop/default/maison/ocean/le-labo-santal-33.png') }}" alt="Santal 33">
                    <span>{{ trans('landing.discover') }} Santal 33 ↗</span>
                </a>
            </div>
            <article class="story-panel" aria-label="Santal 33">
                <p class="story-panel-kicker">{{ trans('landing.santal_kicker') }}</p>
                <h3 class="story-panel-title">{{ trans('landing.santal_story_title') }}</h3>
                <p class="story-panel-body">{{ trans('landing.santal_story_p1') }}</p>
                <p class="story-panel-body">{{ trans('landing.santal_story_p2') }}</p>
                <dl class="story-panel-notes">
                    <div>
                        <dt>{{ trans('landing.note_top') }}</dt>
                        <dd>{{ trans('landing.santal_note_top') }}</dd>
                    </div>
                    <div>
                        <dt>{{ trans('landing.note_heart') }}</dt>
                        <dd>{{ trans('landing.santal_note_heart') }}</dd>
                    </div>
                    <div>
                        <dt>{{ trans('landing.note_base') }}</dt>
                        <dd>{{ trans('landing.santal_note_base') }}</dd>
                    </div>
                </dl>
                <p class="story-panel-mood">{{ trans('landing.santal_mood') }}</p>
            </article>
            <div class="seabed-links">
                <a href="{{ route('shop.order_tracking.index') }}">{{ trans('perfume.tracking.title') }}</a>
                <span aria-hidden="true">·</span>
                <a href="{{ route('shop.maison.about') }}">{{ trans('landing.about') }}</a>
                <span aria-hidden="true">·</span>
                <a href="#surface" data-chapter-jump="0">↑ {{ trans('landing.back_surface') }}</a>
            </div>
        </section>
    </main>
</body>
</html>
@endif
