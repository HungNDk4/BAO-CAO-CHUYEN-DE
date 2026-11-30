@php
    $cartInstance = \Webkul\Checkout\Facades\Cart::getCart();
    $cartSubtotal = (float) ($cartInstance?->sub_total ?? 0);
    $giftInfo = app(\App\Services\MaisonGiftService::class)->resolveForAmount($cartSubtotal);
@endphp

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
