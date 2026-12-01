@php
    $cartInstance = \Webkul\Checkout\Facades\Cart::getCart();
    $cartSubtotal = (float) ($cartInstance?->sub_total ?? 0);
    $giftService = app(\App\Services\MaisonGiftService::class);
    $giftInfo = $giftService->resolveForAmount($cartSubtotal);
    $publicVouchers = $giftService->getActivePublicVouchers();
@endphp

@if (! empty($publicVouchers))
    <div style="margin-top: 16px; padding: 14px 16px; border-radius: 12px; border: 1px solid rgba(240, 218, 170, 0.34); background: rgba(46, 74, 98, 0.88);">
        <p style="margin: 0 0 10px; font-size: 10px; letter-spacing: 0.18em; text-transform: uppercase; color: #f0daaa; font-weight: 600;">
            {{ trans('shop::maison.gifts.checkout-vouchers-heading') }}
        </p>
        <div style="display: grid; gap: 8px;">
            @foreach ($publicVouchers as $voucher)
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 9px 12px; border-radius: 8px; border: 1px dashed rgba(240, 218, 170, 0.45); background: rgba(36, 60, 80, 0.78);">
                    <div style="min-width: 0;">
                        <strong style="display: inline-block; font-size: 12.5px; letter-spacing: 0.1em; color: #faf0d4;">{{ $voucher['code'] }}</strong>
                        <span style="display: block; font-size: 11px; color: #e4edf4; margin-top: 2px;">{{ $voucher['name'] }} ({{ $voucher['discount'] }})</span>
                    </div>
                    <button
                        type="button"
                        data-voucher-code="{{ $voucher['code'] }}"
                        data-copy-voucher
                        data-copy-success="{{ trans('landing.voucher-copied') }}"
                        data-copy-manual="{{ trans('landing.voucher-manual') }}"
                        style="flex-shrink: 0; border: 1px solid rgba(240, 218, 170, 0.55); background: rgba(240, 218, 170, 0.18); color: #faf0d4; padding: 5px 10px; border-radius: 6px; font-size: 11px; cursor: pointer;"
                    >
                        {{ trans('landing.voucher-copy') }}
                    </button>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if ($giftInfo['activeTier'])
    <div style="margin-top: 16px; padding: 16px 18px; border-radius: 12px; border: 1px solid rgba(240, 218, 170, 0.36); background: linear-gradient(135deg, rgba(56, 88, 114, 0.94), rgba(40, 66, 88, 0.96));">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px;">
            <span style="font-size: 10px; letter-spacing: 0.18em; text-transform: uppercase; color: #f0daaa; font-weight: 600;">
                {{ trans('shop::maison.gifts.checkout-gift-heading') }}
            </span>
            <span style="font-size: 11px; color: #faf0d4; font-weight: 600;">
                {{ $giftInfo['activeTier']['badge'] }}
            </span>
        </div>
        <p style="margin: 0 0 8px; font-size: 13.5px; font-weight: 600; color: #f8fafc;">
            {{ $giftInfo['activeTier']['title'] }}
        </p>
        <ul style="margin: 0; padding-left: 16px; font-size: 12px; line-height: 1.65; color: #e4edf4;">
            @foreach ($giftInfo['activeTier']['items'] as $giftItem)
                <li>{{ $giftItem }}</li>
            @endforeach
        </ul>
        @if ($giftInfo['nextTier'])
            <div style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed rgba(240, 218, 170, 0.28); font-size: 11.5px; color: #e4edf4;">
                {{ trans('shop::maison.gifts.checkout-upgrade-prefix') }} <strong style="color: #faf0d4;">{{ core()->currency($giftInfo['amountToNext']) }}</strong> {{ trans('shop::maison.gifts.checkout-upgrade-middle') }} <strong style="color: #f8fafc;">{{ $giftInfo['nextTier']['title'] }}</strong>.
            </div>
        @endif
    </div>
@endif
