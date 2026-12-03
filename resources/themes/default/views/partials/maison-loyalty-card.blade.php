@php
    $customer = auth()->guard('customer')->user();
    $loyalty = $customer ? app(\App\Services\MaisonLoyaltyService::class)->evaluateCustomer($customer, true) : null;
    $publicVouchers = $customer ? app(\App\Services\MaisonGiftService::class)->getActivePublicVouchers() : [];
@endphp

@if ($customer && ! $customer->is_verified)
    <div style="margin-bottom: 18px; padding: 16px 20px; border-radius: 12px; border: 1px solid rgba(240, 218, 170, 0.55); background: linear-gradient(135deg, rgba(66, 98, 124, 0.94), rgba(45, 72, 96, 0.96)); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
        <div style="min-width: 220px; flex: 1;">
            <p style="margin: 0 0 4px; font-size: 13px; font-weight: 600; color: #faf0d4;">
                {{ trans('shop::maison.account.verify-title') }}
            </p>
            <p style="margin: 0; font-size: 12.5px; color: #e4edf4; line-height: 1.5;">
                {{ trans('shop::maison.account.verify-desc') }}
            </p>
        </div>
        <a
            href="{{ route('shop.customers.resend.verification_email', $customer->email) }}"
            style="display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border-radius: 8px; background: linear-gradient(135deg, #f1ddb1, #d5b97f); color: #182b3b; font-size: 12px; font-weight: 600; text-decoration: none; white-space: nowrap;"
        >
            {{ trans('shop::maison.account.verify-resend') }} ↗
        </a>
    </div>
@endif

@if ($loyalty)
    <div style="margin-bottom: 24px; padding: 24px; border-radius: 14px; border: 1px solid rgba(240, 218, 170, 0.36); background: linear-gradient(135deg, rgba(56, 88, 114, 0.96), rgba(38, 63, 84, 0.98)); box-shadow: 0 18px 40px rgba(18, 35, 50, 0.28);">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 1px solid rgba(240, 218, 170, 0.24); padding-bottom: 18px;">
            <div>
                <p style="margin: 0 0 6px; font-size: 10px; letter-spacing: 0.22em; text-transform: uppercase; color: #f0daaa;">
                    {{ trans('shop::maison.loyalty.card-kicker', ['months' => $loyalty['windowMonths']]) }}
                </p>
                <h3 style="margin: 0; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 30px; font-weight: 500; color: {{ $loyalty['currentTier']['accent'] }};">
                    {{ $loyalty['currentTier']['name'] }}
                    <span style="font-size: 15px; font-style: italic; color: #e4edf4; margin-left: 8px;">{{ $loyalty['currentTier']['english'] }}</span>
                </h3>
            </div>
            <div class="maison-loyalty-meta" style="text-align: right;">
                <div style="display: inline-flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end;">
                    @if ($customer->is_verified)
                        <span style="display: inline-block; padding: 6px 12px; border-radius: 999px; border: 1px solid rgba(216, 234, 246, 0.4); background: rgba(216, 234, 246, 0.14); color: #dff0fa; font-size: 11.5px; font-weight: 500;">
                            {{ trans('shop::maison.account.verified-badge') }}
                        </span>
                    @endif
                    <span style="display: inline-block; padding: 6px 14px; border-radius: 999px; border: 1px solid rgba(240, 218, 170, 0.48); background: rgba(240, 218, 170, 0.16); color: #faf0d4; font-size: 12px; font-weight: 600;">
                        @if ($loyalty['currentTier']['discount'] > 0)
                            {{ trans('shop::maison.loyalty.auto-discount', ['discount' => $loyalty['currentTier']['discount']]) }}
                        @else
                            {{ trans('shop::maison.loyalty.standard-tier') }}
                        @endif
                    </span>
                </div>
                <p style="margin: 8px 0 0; font-size: 12px; color: #e4edf4;">
                    {{ trans('shop::maison.loyalty.rolling-spend', ['months' => $loyalty['windowMonths']]) }}
                    <strong style="color: #f8fafc;">{{ core()->currency($loyalty['rollingSpend']) }}</strong>
                    · <strong style="color: #faf0d4;">{{ trans('shop::maison.loyalty.points-label', ['points' => number_format($loyalty['points'])]) }}</strong>
                    ({{ trans('shop::maison.loyalty.qualifying-orders', ['count' => $loyalty['qualifyingOrderCount']]) }})
                </p>
            </div>
        </div>

        <div style="margin-top: 18px;">
            @if ($loyalty['nextTier'])
                <div style="display: flex; justify-content: space-between; gap: 12px; font-size: 12.5px; color: #e4edf4; margin-bottom: 8px;">
                    <span>{{ trans('shop::maison.loyalty.progress-to') }} <strong>{{ $loyalty['nextTier']['name'] }}</strong> ({{ trans('shop::maison.loyalty.discount-short', ['discount' => $loyalty['nextTier']['discount']]) }})</span>
                    <span><strong style="color: #faf0d4;">{{ trans('shop::maison.loyalty.need-more', ['amount' => core()->currency($loyalty['amountToNext'])]) }}</strong></span>
                </div>
            @else
                <div style="font-size: 12.5px; color: #faf0d4; margin-bottom: 8px;">
                    {{ trans('shop::maison.loyalty.top-tier-msg') }}
                </div>
            @endif
            <div style="height: 6px; border-radius: 999px; background: rgba(255, 255, 255, 0.16); overflow: hidden;">
                <div style="height: 100%; width: {{ $loyalty['progressPercent'] }}%; background: linear-gradient(90deg, #d5b97f, #faf0d4); transition: width 0.4s ease;"></div>
            </div>
        </div>

        <div style="margin-top: 20px; display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
            <div style="padding: 14px 16px; border-radius: 10px; border: 1px solid rgba(240, 218, 170, 0.22); background: rgba(34, 57, 76, 0.72);">
                <p style="margin: 0 0 8px; font-size: 10px; letter-spacing: 0.16em; text-transform: uppercase; color: #f0daaa;">{{ trans('shop::maison.loyalty.perks-title') }}</p>
                <ul style="margin: 0; padding-left: 16px; font-size: 12.5px; line-height: 1.65; color: #f8fafc;">
                    @foreach ($loyalty['currentTier']['perks'] as $perk)
                        <li>{{ $perk }}</li>
                    @endforeach
                </ul>
            </div>

            <div style="padding: 14px 16px; border-radius: 10px; border: 1px solid rgba(240, 218, 170, 0.22); background: rgba(34, 57, 76, 0.72);">
                <p style="margin: 0 0 8px; font-size: 10px; letter-spacing: 0.16em; text-transform: uppercase; color: #f0daaa;">{{ trans('shop::maison.loyalty.policy-title') }}</p>
                <p style="margin: 0; font-size: 12.5px; line-height: 1.65; color: #e4edf4;">
                    {{ trans('shop::maison.loyalty.policy-body', ['months' => $loyalty['windowMonths']]) }}
                    @if ($loyalty['nextReviewDate'])
                        <strong style="color: #faf0d4;">{{ trans('shop::maison.loyalty.policy-review-date', ['date' => $loyalty['nextReviewDate']]) }}</strong>
                    @endif
                </p>
            </div>
        </div>

        <div style="margin-top: 16px; padding: 14px 16px; border-radius: 10px; border: 1px solid rgba(240, 218, 170, 0.22); background: rgba(34, 57, 76, 0.72);">
            <p style="margin: 0 0 10px; font-size: 10px; letter-spacing: 0.16em; text-transform: uppercase; color: #f0daaa;">
                {{ trans('shop::maison.loyalty.history-title') }}
            </p>
            @if (! empty($loyalty['history']))
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 12.5px; color: #f8fafc;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(240, 218, 170, 0.24); color: #c3d5e3; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em;">
                                <th style="padding: 6px 8px 8px 0;">{{ trans('shop::maison.loyalty.history-col-order') }}</th>
                                <th style="padding: 6px 8px 8px;">{{ trans('shop::maison.loyalty.history-col-date') }}</th>
                                <th style="padding: 6px 8px 8px;">{{ trans('shop::maison.loyalty.history-col-amount') }}</th>
                                <th style="padding: 6px 8px 8px;">{{ trans('shop::maison.loyalty.history-col-points') }}</th>
                                <th style="padding: 6px 0 8px 8px;">{{ trans('shop::maison.loyalty.history-col-expires') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($loyalty['history'] as $row)
                                <tr style="border-bottom: 1px solid rgba(232, 242, 250, 0.12);">
                                    <td style="padding: 8px 8px 8px 0;">
                                        <a href="{{ $row['viewUrl'] }}" style="color: #faf0d4; text-decoration: underline; font-weight: 500;">#{{ $row['incrementId'] }}</a>
                                    </td>
                                    <td style="padding: 8px; color: #e4edf4;">{{ $row['date'] }}</td>
                                    <td style="padding: 8px; font-weight: 500;">{{ core()->currency($row['amount']) }}</td>
                                    <td style="padding: 8px; color: #faf0d4;">+{{ number_format($row['points']) }}</td>
                                    <td style="padding: 8px 0 8px 8px; color: #c3d5e3;">{{ $row['expiresAt'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p style="margin: 0; font-size: 12.5px; color: #c3d5e3;">
                    {{ trans('shop::maison.loyalty.history-empty', ['months' => $loyalty['windowMonths']]) }}
                </p>
            @endif
        </div>

        @if (! empty($publicVouchers))
            <div style="margin-top: 16px; padding: 14px 16px; border-radius: 10px; border: 1px solid rgba(240, 218, 170, 0.24); background: rgba(34, 57, 76, 0.72);">
                <p style="margin: 0 0 10px; font-size: 10px; letter-spacing: 0.16em; text-transform: uppercase; color: #f0daaa;">{{ trans('shop::maison.loyalty.vouchers-title') }}</p>
                <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                    @foreach ($publicVouchers as $voucher)
                        <div style="display: inline-flex; align-items: center; gap: 10px; padding: 8px 12px; border-radius: 8px; border: 1px dashed rgba(240, 218, 170, 0.45); background: rgba(42, 68, 90, 0.85);">
                            <span style="font-size: 12px; color: #f8fafc;"><strong style="color: #faf0d4; letter-spacing: 0.08em;">{{ $voucher['code'] }}</strong> · {{ $voucher['discount'] }}</span>
                            <button
                                type="button"
                                data-voucher-code="{{ $voucher['code'] }}"
                                data-copy-voucher
                                data-copy-success="{{ trans('landing.voucher-copied') }}"
                                data-copy-manual="{{ trans('landing.voucher-manual') }}"
                                style="border: 1px solid rgba(240, 218, 170, 0.55); background: rgba(240, 218, 170, 0.18); color: #faf0d4; padding: 3px 9px; border-radius: 6px; font-size: 11px; cursor: pointer;"
                            >
                                {{ trans('landing.voucher-copy') }}
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endif
