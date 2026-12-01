@php
    $customer = auth()->guard('customer')->user();
    $loyalty = $customer ? app(\App\Services\MaisonLoyaltyService::class)->evaluateCustomer($customer, true) : null;
    $publicVouchers = $customer ? app(\App\Services\MaisonGiftService::class)->getActivePublicVouchers() : [];
@endphp

@if ($loyalty)
    <div style="margin-bottom: 24px; padding: 24px; border-radius: 14px; border: 1px solid rgba(212, 182, 124, 0.35); background: linear-gradient(135deg, rgba(13, 29, 46, 0.96), rgba(7, 17, 29, 0.98)); box-shadow: 0 18px 40px rgba(0, 0, 0, 0.35);">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 1px solid rgba(212, 182, 124, 0.2); padding-bottom: 18px;">
            <div>
                <p style="margin: 0 0 6px; font-size: 10px; letter-spacing: 0.22em; text-transform: uppercase; color: #d4b67c;">
                    MAISON P&amp;H · XẾP HẠNG THÀNH VIÊN ({{ $loyalty['windowMonths'] }} THÁNG)
                </p>
                <h3 style="margin: 0; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 30px; font-weight: 500; color: {{ $loyalty['currentTier']['accent'] }};">
                    {{ $loyalty['currentTier']['name'] }}
                    <span style="font-size: 15px; font-style: italic; color: #b9c4c9; margin-left: 8px;">{{ $loyalty['currentTier']['english'] }}</span>
                </h3>
            </div>
            <div style="text-align: right;">
                <span style="display: inline-block; padding: 6px 14px; border-radius: 999px; border: 1px solid rgba(212, 182, 124, 0.45); background: rgba(212, 182, 124, 0.14); color: #ead2a1; font-size: 12px; font-weight: 600;">
                    @if ($loyalty['currentTier']['discount'] > 0)
                        Ưu đãi tự động giảm {{ $loyalty['currentTier']['discount'] }}%
                    @else
                        Hạng tiêu chuẩn
                    @endif
                </span>
                <p style="margin: 8px 0 0; font-size: 12px; color: #b9c4c9;">
                    Chi tiêu {{ $loyalty['windowMonths'] }} tháng: <strong style="color: #f3efe6;">{{ core()->currency($loyalty['rollingSpend']) }}</strong> ({{ $loyalty['qualifyingOrderCount'] }} đơn hợp lệ)
                </p>
            </div>
        </div>

        <div style="margin-top: 18px;">
            @if ($loyalty['nextTier'])
                <div style="display: flex; justify-content: space-between; gap: 12px; font-size: 12.5px; color: #d8dee2; margin-bottom: 8px;">
                    <span>Tiến độ lên <strong>{{ $loyalty['nextTier']['name'] }}</strong> (giảm {{ $loyalty['nextTier']['discount'] }}%)</span>
                    <span>Cần thêm <strong style="color: #ead2a1;">{{ core()->currency($loyalty['amountToNext']) }}</strong></span>
                </div>
            @else
                <div style="font-size: 12.5px; color: #ead2a1; margin-bottom: 8px;">
                    ✦ Bạn đang ở hạng cao nhất <strong>Noir Privé</strong> — hưởng ưu đãi tối đa 10% mọi đơn hàng.
                </div>
            @endif
            <div style="height: 6px; border-radius: 999px; background: rgba(255, 255, 255, 0.1); overflow: hidden;">
                <div style="height: 100%; width: {{ $loyalty['progressPercent'] }}%; background: linear-gradient(90deg, #be9b60, #f1dca9); transition: width 0.4s ease;"></div>
            </div>
        </div>

        <div style="margin-top: 20px; display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
            <div style="padding: 14px 16px; border-radius: 10px; border: 1px solid rgba(212, 182, 124, 0.18); background: rgba(8, 19, 32, 0.72);">
                <p style="margin: 0 0 8px; font-size: 10px; letter-spacing: 0.16em; text-transform: uppercase; color: #d4b67c;">Quyền lợi hạng hiện tại</p>
                <ul style="margin: 0; padding-left: 16px; font-size: 12.5px; line-height: 1.65; color: #e7e5e4;">
                    @foreach ($loyalty['currentTier']['perks'] as $perk)
                        <li>{{ $perk }}</li>
                    @endforeach
                </ul>
            </div>

            <div style="padding: 14px 16px; border-radius: 10px; border: 1px solid rgba(212, 182, 124, 0.18); background: rgba(8, 19, 32, 0.72);">
                <p style="margin: 0 0 8px; font-size: 10px; letter-spacing: 0.16em; text-transform: uppercase; color: #d4b67c;">Chính sách lên &amp; hạ hạng</p>
                <p style="margin: 0; font-size: 12.5px; line-height: 1.65; color: #c7d0d6;">
                    Hạng được xét tự động theo tổng giá trị đơn hoàn tất/đang xử lý trong <strong>{{ $loyalty['windowMonths'] }} tháng gần nhất</strong>:
                    Bạc từ 3 triệu · Vàng từ 10 triệu · Bạch Kim từ 25 triệu.
                    Nếu không phát sinh đơn mới khiến tổng chi tiêu 6 tháng tụt xuống dưới ngưỡng, hạng sẽ tự động điều chỉnh xuống bậc tương ứng
                    @if ($loyalty['nextReviewDate'])
                        (mốc đơn cũ nhất hết hiệu lực ngày <strong style="color: #ead2a1;">{{ $loyalty['nextReviewDate'] }}</strong>).
                    @endif
                </p>
            </div>
        </div>

        @if (! empty($publicVouchers))
            <div style="margin-top: 16px; padding: 14px 16px; border-radius: 10px; border: 1px solid rgba(212, 182, 124, 0.22); background: rgba(8, 19, 32, 0.72);">
                <p style="margin: 0 0 10px; font-size: 10px; letter-spacing: 0.16em; text-transform: uppercase; color: #d4b67c;">Kho Voucher Ưu Đãi Đang Mở</p>
                <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                    @foreach ($publicVouchers as $voucher)
                        <div style="display: inline-flex; align-items: center; gap: 10px; padding: 8px 12px; border-radius: 8px; border: 1px dashed rgba(212, 182, 124, 0.45); background: rgba(7, 17, 29, 0.8);">
                            <span style="font-size: 12px; color: #f3efe6;"><strong style="color: #ead2a1; letter-spacing: 0.08em;">{{ $voucher['code'] }}</strong> · {{ $voucher['discount'] }}</span>
                            <button
                                type="button"
                                data-voucher-code="{{ $voucher['code'] }}"
                                data-copy-voucher
                                data-copy-success="{{ trans('landing.voucher-copied') }}"
                                data-copy-manual="{{ trans('landing.voucher-manual') }}"
                                style="border: 1px solid rgba(212, 182, 124, 0.5); background: rgba(212, 182, 124, 0.16); color: #ead2a1; padding: 3px 9px; border-radius: 6px; font-size: 11px; cursor: pointer;"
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
