<x-shop::layouts
    :has-header="true"
    :has-feature="false"
    :has-footer="true"
>
    <x-slot:title>
        {{ __('perfume.tracking.title') }} · Maison P&amp;H
    </x-slot>

    <div class="container px-[60px] py-12 max-lg:px-8 max-sm:px-4">
        <div class="mx-auto max-w-3xl rounded-2xl border border-zinc-200 bg-white p-8 shadow-sm max-sm:p-5">
            <p class="text-xs font-medium uppercase tracking-[0.2em]" style="color: #ead2a1;">
                Maison P&amp;H Concierge
            </p>
            <h1 class="mt-2 font-dmserif text-3xl text-zinc-900 max-sm:text-2xl">
                {{ __('perfume.tracking.title') }}
            </h1>
            <p class="mt-2 text-sm text-zinc-600">
                {{ __('perfume.tracking.subtitle') }}
            </p>

            @if (session('tracking_error'))
                <div class="mt-6 rounded-xl px-4 py-3 text-sm" style="border: 1px solid rgba(248, 113, 113, 0.35); background: rgba(127, 29, 29, 0.35); color: #fecaca;">
                    {{ session('tracking_error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-6 rounded-xl px-4 py-3 text-sm" style="border: 1px solid rgba(248, 113, 113, 0.35); background: rgba(127, 29, 29, 0.35); color: #fecaca;">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('shop.order_tracking.track') }}"
                class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2"
            >
                @csrf

                <div>
                    <label for="order_code" class="mb-1.5 block text-sm font-medium text-zinc-800">
                        {{ __('perfume.tracking.order_code') }}
                    </label>
                    <input
                        id="order_code"
                        name="order_code"
                        type="text"
                        required
                        value="{{ old('order_code', $prefillCode ?? '') }}"
                        placeholder="{{ __('perfume.tracking.order_code_placeholder') }}"
                        class="w-full rounded-xl border border-zinc-300 px-4 py-3 text-sm text-zinc-900 outline-none focus:border-zinc-900"
                    />
                </div>

                <div>
                    <label for="contact" class="mb-1.5 block text-sm font-medium text-zinc-800">
                        {{ __('perfume.tracking.contact') }}
                    </label>
                    <input
                        id="contact"
                        name="contact"
                        type="text"
                        required
                        value="{{ old('contact', $prefillContact ?? '') }}"
                        placeholder="{{ __('perfume.tracking.contact_placeholder') }}"
                        class="w-full rounded-xl border border-zinc-300 px-4 py-3 text-sm text-zinc-900 outline-none focus:border-zinc-900"
                    />
                </div>

                <div class="md:col-span-2">
                    <button
                        type="submit"
                        class="primary-button inline-flex items-center justify-center rounded-xl px-7 py-3 text-sm font-medium"
                    >
                        {{ __('perfume.tracking.submit') }}
                    </button>
                </div>
            </form>

            @if (! empty($orderSummary))
                <div class="mt-8 border-t border-zinc-200 pt-8">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-xl font-semibold text-zinc-900">
                            {{ __('perfume.tracking.result_title', ['id' => $orderSummary['increment_id']]) }}
                        </h2>
                        <span class="rounded-full bg-zinc-100 px-3.5 py-1 text-xs font-semibold text-zinc-800">
                            {{ $orderSummary['status_label'] }}
                        </span>
                    </div>

                    <dl class="mt-5 grid grid-cols-1 gap-4 rounded-xl bg-zinc-50 p-5 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-zinc-500">{{ __('perfume.tracking.order_date') }}</dt>
                            <dd class="mt-0.5 font-medium text-zinc-900">{{ $orderSummary['created_at'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-zinc-500">{{ __('perfume.tracking.payment_method') }}</dt>
                            <dd class="mt-0.5 font-medium text-zinc-900">{{ $orderSummary['payment_title'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-zinc-500">{{ __('perfume.tracking.total') }}</dt>
                            <dd class="mt-0.5 font-semibold text-zinc-900">{{ $orderSummary['grand_total'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-zinc-500">{{ __('perfume.tracking.phone_masked') }}</dt>
                            <dd class="mt-0.5 font-medium text-zinc-900">{{ $orderSummary['masked_phone'] }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-zinc-500">{{ __('perfume.tracking.shipment_tracking') }}</dt>
                            <dd class="mt-0.5 font-medium text-zinc-900">
                                {{ ! empty($orderSummary['tracking_numbers']) ? implode(', ', $orderSummary['tracking_numbers']) : __('perfume.tracking.no_shipment') }}
                            </dd>
                        </div>
                    </dl>

                    <h3 class="mt-6 text-sm font-semibold uppercase tracking-wider text-zinc-600">
                        {{ __('perfume.tracking.items_title') }}
                    </h3>
                    <div class="mt-3 divide-y divide-zinc-200 rounded-xl border border-zinc-200">
                        @foreach ($orderSummary['items'] as $item)
                            <div class="flex items-center justify-between gap-4 px-4 py-3 text-sm">
                                <div>
                                    <p class="font-medium text-zinc-900">{{ $item['name'] }}</p>
                                    <p class="text-xs text-zinc-500">{{ __('perfume.tracking.qty') }}: {{ $item['qty'] }}</p>
                                </div>
                                <span class="font-medium text-zinc-900">{{ $item['total'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-shop::layouts>
