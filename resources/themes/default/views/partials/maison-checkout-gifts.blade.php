@php
    $cartInstance = \Webkul\Checkout\Facades\Cart::getCart();
    $cartSubtotal = (float) ($cartInstance?->sub_total ?? 0);
    $giftService = app(\App\Services\MaisonGiftService::class);
    $giftInfo = $giftService->resolveForAmount($cartSubtotal);
    $publicVouchers = $giftService->getActivePublicVouchers();
@endphp

@if (! empty($publicVouchers))
    <div style="margin-top: 16px; padding: 14px 16px; border-radius: 12px; border: 1px solid rgba(212, 182, 124, 0.3); background: rgba(11, 24, 39, 0.85);">
        <p style="margin: 0 0 10px; font-size: 10px; letter-spacing: 0.18em; text-transform: uppercase; color: #d4b67c; font-weight: 600;">
            ✦ MÃ VOUCHER ĐANG MỞ — BẤM ĐỂ SAO CHÉP
        </p>
        <div style="display: grid; gap: 8px;">
            @foreach ($publicVouchers as $voucher)
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 9px 12px; border-radius: 8px; border: 1px dashed rgba(212, 182, 124, 0.42); background: rgba(7, 17, 29, 0.72);">
                    <div style="min-width: 0;">
                        <strong style="display: inline-block; font-size: 12.5px; letter-spacing: 0.1em; color: #ead2a1;">{{ $voucher['code'] }}</strong>
                        <span style="display: block; font-size: 11px; color: #c7d0d6; margin-top: 2px;">{{ $voucher['name'] }} ({{ $voucher['discount'] }})</span>
                    </div>
                    <button
                        type="button"
                        data-voucher-code="{{ $voucher['code'] }}"
                        data-copy-voucher
                        data-copy-success="{{ trans('landing.voucher-copied') }}"
                        data-copy-manual="{{ trans('landing.voucher-manual') }}"
                        style="flex-shrink: 0; border: 1px solid rgba(212, 182, 124, 0.55); background: rgba(212, 182, 124, 0.14); color: #ead2a1; padding: 5px 10px; border-radius: 6px; font-size: 11px; cursor: pointer;"
                    >
                        {{ trans('landing.voucher-copy') }}
                    </button>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if ($giftInfo['activeTier'])
    <div style="margin-top: 16px; padding: 16px 18px; border-radius: 12px; border: 1px solid rgba(212, 182, 124, 0.35); background: linear-gradient(135deg, rgba(14, 30, 48, 0.92), rgba(8, 19, 32, 0.96));">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px;">
            <span style="font-size: 10px; letter-spacing: 0.18em; text-transform: uppercase; color: #d4b67c; font-weight: 600;">
                ✦ QUÀ TẶNG KÈM ĐƠN NÀY
            </span>
            <span style="font-size: 11px; color: #ead2a1; font-weight: 600;">
                {{ $giftInfo['activeTier']['badge'] }}
            </span>
        </div>
        <p style="margin: 0 0 8px; font-size: 13.5px; font-weight: 600; color: #f3efe6;">
            {{ $giftInfo['activeTier']['title'] }}
        </p>
        <ul style="margin: 0; padding-left: 16px; font-size: 12px; line-height: 1.65; color: #d5dde2;">
            @foreach ($giftInfo['activeTier']['items'] as $giftItem)
                <li>{{ $giftItem }}</li>
            @endforeach
        </ul>
        @if ($giftInfo['nextTier'])
            <div style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed rgba(212, 182, 124, 0.25); font-size: 11.5px; color: #b9c4c9;">
                Mua thêm <strong style="color: #ead2a1;">{{ core()->currency($giftInfo['amountToNext']) }}</strong> để nâng cấp lên <strong style="color: #f3efe6;">{{ $giftInfo['nextTier']['title'] }}</strong>.
            </div>
        @endif
    </div>
@endif
