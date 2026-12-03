@if ($shippingInfo['freeShippingThreshold'] === null)
    {{ trans('shop::maison.at-checkout') }}
@elseif ($shippingInfo['freeShippingThreshold'] > 0)
    {{ trans('shop::maison.free-from', ['amount' => core()->formatPrice($shippingInfo['freeShippingThreshold'])]) }}
@else
    {{ trans('shop::maison.free') }}
@endif
