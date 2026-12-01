@php
    $isOrderCanceled = $order->status === \Webkul\Sales\Models\Order::STATUS_CANCELED;
@endphp

<x-shop::layouts
	:has-header="true"
	:has-feature="false"
	:has-footer="true"
>
    <!-- Page Title -->
    <x-slot:title>
		{{ $isOrderCanceled ? trans('perfume.vietqr.gateway_canceled_title') : trans('shop::app.checkout.success.thanks') }}
    </x-slot>

	<!-- Page content -->
	<div class="container mt-8 px-[60px] max-lg:px-8">
		<div class="grid place-items-center gap-y-5 max-md:gap-y-2.5">
			@if (! $isOrderCanceled)
				{{ view_render_event('bagisto.shop.checkout.success.image.before', ['order' => $order]) }}

				<img
					class="max-md:h-[100px] max-md:w-[100px]"
					src="{{ bagisto_asset('images/thank-you.png') }}"
					alt="@lang('shop::app.checkout.success.thanks')"
					title="@lang('shop::app.checkout.success.thanks')"
					loading="lazy"
					decoding="async"
				>

				{{ view_render_event('bagisto.shop.checkout.success.image.after', ['order' => $order]) }}
			@else
				<div class="flex h-20 w-20 items-center justify-center rounded-full border border-red-400/40 bg-red-500/15 text-3xl text-red-300">
					✕
				</div>
			@endif

			<p class="text-xl max-md:text-sm">
				@if (auth()->guard('customer')->user())
					@lang('shop::app.checkout.success.order-id-info', [
						'order_id' => '<a class="text-blue-700" href="'.route('shop.customers.account.orders.view', $order->id).'">'.$order->increment_id.'</a>'
					])
				@else
					@lang('shop::app.checkout.success.order-id-info', ['order_id' => $order->increment_id])
				@endif
			</p>

			@if (! $isOrderCanceled && $order->payment?->method === 'moneytransfer')
                <p role="status">{{ $order->transactions->contains(fn ($transaction) => $transaction->status === 'paid' && $transaction->payment_method === 'moneytransfer' && $transaction->invoice_id) ? trans('perfume.vietqr.paid_badge') : trans('perfume.vietqr.waiting_status') }}</p>
            @endif

            <p class="font-medium md:text-2xl">
				{{ $isOrderCanceled ? trans('perfume.vietqr.gateway_canceled_title') : trans('shop::app.checkout.success.thanks') }}
			</p>

			<p class="text-xl text-zinc-500 max-md:text-center max-md:text-xs">
				@if ($isOrderCanceled)
					{{ session('error') ?? session('warning') ?? trans('perfume.vietqr.gateway_return_cancel') }}
				@elseif (! empty($order->checkout_message))
					{!! nl2br($order->checkout_message) !!}
				@else
					@lang('shop::app.checkout.success.info')
				@endif
			</p>

			{{ view_render_event('bagisto.shop.checkout.success.continue-shopping.before', ['order' => $order]) }}

			<a href="{{ route('shop.cabinet.index') }}">
				<div class="w-max cursor-pointer rounded-2xl bg-navyBlue px-11 py-3 text-center text-base font-medium text-white max-md:rounded-lg max-md:px-6 max-md:py-1.5">
             		@lang('shop::app.checkout.cart.index.continue-shopping')
				</div>
			</a>

			{{ view_render_event('bagisto.shop.checkout.success.continue-shopping.after', ['order' => $order]) }}
		</div>
	</div>
</x-shop::layouts>
