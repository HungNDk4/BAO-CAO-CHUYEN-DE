<?php
$searchTitle = $suggestion ?? $query;
$title = $searchTitle ? trans('shop::app.search.title', ['query' => $searchTitle]) : trans('shop::app.search.results');
$searchInstead = $suggestion ? $query : null;
?>

@push('meta')
<meta name="description" content="{{ $title }}" />

<meta name="keywords" content="{{ $title }}" />
@endPush

<x-shop::layouts :has-feature="false">
    <x-slot:title>
        {{ $title }}
        </x-slot>

        <div class="container px-[60px] max-lg:px-8 max-sm:px-4">
            @if (request()->has('image-search'))
                @include('shop::search.images.results')
            @endif

            <div class="mt-8 flex items-center justify-between max-md:mt-5">
                <h2 class="break-all text-2xl font-medium max-sm:text-base">
                    <span v-text="'{{ preg_replace('/[,\\"\\\']+/', '', $title) }}'"></span>
                </h2>
            </div>

            @if ($searchInstead)
                <form action="{{ route('shop.search.index', ['suggest' => false]) }}"
                    class="flex max-w-[445px] items-center" role="search">
                    <input type="text" name="query" class="hidden" value="{{ $searchInstead }}">

                    <input type="text" name="suggest" class="hidden" value="0">

                    <p class="mt-1 text-sm text-gray-600" v-pre>
                        {{ trans('shop::app.search.suggest') }}

                        <button type="submit" class="text-blue-600 hover:text-blue-800 hover:underline"
                            aria-label="{{ trans('shop::app.components.layouts.header.desktop.bottom.submit') }}">
                            {{ $searchInstead }}
                        </button>
                    </p>
                </form>
            @endif
        </div>

        <v-search>
            <x-shop::shimmer.categories.view />
        </v-search>

        @pushOnce('scripts')
            <script type="text/x-template" id="v-search-template">
                    <div class="container px-[60px] max-lg:px-8 max-sm:px-4" ref="searchTop">
                        <div class="flex items-start gap-10 max-lg:gap-5 md:mt-10">
                            @include('shop::categories.filters')

                            <div class="flex-1">
                                <div class="max-md:hidden">
                                    @include('shop::categories.toolbar')
                                </div>

                                <div
                                    class="mt-8 grid grid-cols-1 gap-6"
                                    v-if="(filters.toolbar.applied.mode ?? filters.toolbar.default.mode) === 'list'"
                                >
                                    <template v-if="isLoading">
                                        <x-shop::shimmer.products.cards.list count="12" />
                                    </template>

                                    <template v-else>
                                        <template v-if="products.length">
                                            <x-shop::products.card
                                                ::mode="'list'"
                                                v-for="product in products"
                                                ::key="product.id"
                                            />
                                        </template>

                                        <template v-else>
                                            <div class="m-auto grid w-full place-content-center items-center justify-items-center py-32 text-center">
                                                <img
                                                    class="max-sm:h-[100px] max-sm:w-[100px]"
                                                    src="{{ bagisto_asset('images/thank-you.png') }}"
                                                    alt="Empty result"
                                                    loading="lazy"
                                                    decoding="async"
                                                />

                                                <p
                                                    class="text-xl max-sm:text-sm"
                                                    role="heading"
                                                >
                                                    @lang('shop::app.categories.view.empty')
                                                </p>
                                            </div>
                                        </template>
                                    </template>
                                </div>

                                <div v-else>
                                    <template v-if="isLoading">
                                        <div class="mt-8 grid grid-cols-3 gap-8 max-1060:grid-cols-2 max-md:gap-x-4 max-sm:mt-5 max-sm:justify-items-center max-sm:gap-y-5">
                                            <x-shop::shimmer.products.cards.grid count="12" />
                                        </div>
                                    </template>

                                    <template v-else>
                                        <template v-if="products.length">
                                            <div class="mt-8 grid grid-cols-3 gap-8 max-1060:grid-cols-2 max-md:mt-5 max-md:justify-items-center max-md:gap-x-4 max-md:gap-y-5">
                                                <x-shop::products.card
                                                    ::mode="'grid'"
                                                    v-for="product in products"
                                                    ::key="product.id"
                                                    :navigation-link="route('shop.search.index')"
                                                />
                                            </div>
                                        </template>

                                        <template v-else>
                                            <div class="m-auto grid w-full place-content-center items-center justify-items-center py-32 text-center">
                                                <img
                                                    class="max-sm:h-[100px] max-sm:w-[100px]"
                                                    src="{{ bagisto_asset('images/thank-you.png') }}"
                                                    alt="Empty result"
                                                    loading="lazy"
                                                    decoding="async"
                                                />

                                                <p
                                                    class="text-xl max-sm:text-sm"
                                                    role="heading"
                                                >
                                                    @lang('shop::app.categories.view.empty')
                                                </p>
                                            </div>
                                        </template>
                                    </template>
                                </div>

                                <nav
                                    class="maison-pagination"
                                    aria-label="{{ trans('shop::maison.pagination.nav-aria') }}"
                                    v-if="! isLoading && meta.last_page > 1"
                                >
                                    <p class="maison-pagination-meta" v-if="meta.total">
                                        @{{ showingSummary }}
                                    </p>
                                    <div class="maison-pagination-pages">
                                        <button
                                            type="button"
                                            class="maison-page-btn"
                                            :disabled="currentPage <= 1"
                                            @click="goToPage(currentPage - 1)"
                                        >
                                            ‹ {{ trans('shop::maison.pagination.prev') }}
                                        </button>

                                        <template v-for="(item, idx) in pageNumbers" :key="'pg-' + idx">
                                            <span v-if="item === '...'" class="maison-page-dots" aria-hidden="true">…</span>
                                            <button
                                                v-else
                                                type="button"
                                                class="maison-page-btn"
                                                :class="{ 'is-active': item === currentPage }"
                                                :aria-current="item === currentPage ? 'page' : null"
                                                @click="goToPage(item)"
                                            >
                                                @{{ item }}
                                            </button>
                                        </template>

                                        <button
                                            type="button"
                                            class="maison-page-btn"
                                            :disabled="currentPage >= meta.last_page"
                                            @click="goToPage(currentPage + 1)"
                                        >
                                            {{ trans('shop::maison.pagination.next') }} ›
                                        </button>
                                    </div>
                                </nav>
                            </div>
                        </div>
                    </div>
                </script>

            <script type="module">
                app.component('v-search', {
                    template: '#v-search-template',

                    data() {
                        const urlParams = new URLSearchParams(window.location.search);
                        const initialPage = Math.max(1, parseInt(urlParams.get('page') || '1', 10) || 1);

                        return {
                            isMobile: window.innerWidth <= 767,

                            isLoading: true,

                            isDrawerActive: {
                                toolbar: false,

                                filter: false,
                            },

                            filters: {
                                toolbar: {
                                    default: {},

                                    applied: {},
                                },

                                filter: {},
                            },

                            currentPage: initialPage,

                            hasHydrated: false,

                            products: [],

                            links: {},

                            meta: {
                                current_page: initialPage,
                                last_page: 1,
                                from: 0,
                                to: 0,
                                total: 0,
                            },
                        }
                    },

                    computed: {
                        filterKey() {
                            const base = Object.assign({}, this.filters.filter, this.filters.toolbar.applied);

                            return this.jsonToQueryString(this.removeJsonEmptyValues(base));
                        },

                        queryParams() {
                            let queryParams = Object.assign({}, this.filters.filter, this.filters.toolbar.applied);

                            if (this.currentPage > 1) {
                                queryParams.page = this.currentPage;
                            }

                            return this.removeJsonEmptyValues(queryParams);
                        },

                        queryString() {
                            return this.jsonToQueryString(this.queryParams);
                        },

                        pageNumbers() {
                            const total = Number(this.meta.last_page || 1);
                            const current = Number(this.currentPage || 1);
                            const pages = [];

                            if (total <= 7) {
                                for (let i = 1; i <= total; i += 1) {
                                    pages.push(i);
                                }

                                return pages;
                            }

                            pages.push(1);

                            if (current > 3) {
                                pages.push('...');
                            }

                            const start = Math.max(2, current - 1);
                            const end = Math.min(total - 1, current + 1);

                            for (let i = start; i <= end; i += 1) {
                                pages.push(i);
                            }

                            if (current < total - 2) {
                                pages.push('...');
                            }

                            pages.push(total);

                            return pages;
                        },

                        showingSummary() {
                            const tpl = @json(trans('shop::maison.pagination.showing'));

                            return tpl
                                .replace(':from', String(this.meta.from || 0))
                                .replace(':to', String(this.meta.to || 0))
                                .replace(':total', String(this.meta.total || 0));
                        },
                    },

                    mounted() {
                        this.handleResize = () => {
                            this.isMobile = window.innerWidth <= 767;
                        };

                        window.addEventListener('resize', this.handleResize, { passive: true });

                        this.$nextTick(() => {
                            if (!this.hasHydrated) {
                                this.hasHydrated = true;
                                this.getProducts();
                            }
                        });
                    },

                    beforeUnmount() {
                        if (this.handleResize) {
                            window.removeEventListener('resize', this.handleResize);
                        }
                    },

                    watch: {
                        filterKey() {
                            if (this.hasHydrated) {
                                this.currentPage = 1;
                            }

                            this.hasHydrated = true;
                            this.getProducts();
                        },

                        queryString() {
                            const qs = this.queryString;
                            window.history.pushState({}, '', qs ? '?' + qs : window.location.pathname);
                        },
                    },

                    methods: {
                        setFilters(type, filters) {
                            this.filters[type] = filters;
                        },

                        clearFilters(type, filters) {
                            this.filters[type] = {};
                        },

                        goToPage(page) {
                            const target = Math.max(1, Math.min(Number(page), Number(this.meta.last_page || 1)));

                            if (target === this.currentPage) {
                                return;
                            }

                            this.currentPage = target;
                            this.getProducts();

                            this.$refs.searchTop?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        },

                        getProducts() {
                            this.isLoading = true;
                            this.isDrawerActive = {
                                toolbar: false,

                                filter: false,
                            };

                            this.$axios.get(("{{ route('shop.api.products.index', [], false) }}"), {
                                params: this.queryParams
                            })
                                .then(response => {
                                    this.isLoading = false;

                                    this.products = response.data.data || [];

                                    this.links = response.data.links || {};

                                    if (response.data.meta) {
                                        this.meta = response.data.meta;
                                        this.currentPage = Number(response.data.meta.current_page || this.currentPage);
                                    }
                                }).catch(error => {
                                    this.isLoading = false;
                                    console.log(error);
                                });
                        },

                        removeJsonEmptyValues(params) {
                            Object.keys(params).forEach(function (key) {
                                if ((!params[key] && params[key] !== undefined)) {
                                    delete params[key];
                                }

                                if (Array.isArray(params[key])) {
                                    params[key] = params[key].join(',');
                                }
                            });

                            return params;
                        },

                        jsonToQueryString(params) {
                            let parameters = new URLSearchParams();

                            for (const key in params) {
                                parameters.append(key, params[key]);
                            }

                            return parameters.toString();
                        }
                    },
                });
            </script>
        @endPushOnce
</x-shop::layouts>