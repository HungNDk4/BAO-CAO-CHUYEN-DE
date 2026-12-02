<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\Carbon;
use Webkul\CartRule\Repositories\CartRuleCouponUsageRepository;
use Webkul\CartRule\Repositories\CartRuleCustomerRepository;
use Webkul\CartRule\Repositories\CartRuleRepository;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Sales\Repositories\OrderCommentRepository;

/**
 * Resolve tiered complimentary gifts by order value and attach gift notes to placed orders.
 */
class MaisonGiftService
{
    /**
     * Tiered complimentary gift structure guaranteeing a gift at every order value above 0 VND.
     */
    public const GIFT_TIERS = [
        [
            'id' => 'tier_1',
            'minAmount' => 1,
            'badge' => 'Mốc 1 · Mọi đơn hàng',
            'title' => 'Quà Tặng Khởi Đầu Atelier',
            'items' => [
                'Thiệp viết tay Maison P&H',
                '1 Ống thử Vial 2ml chính hãng',
                'Túi Tote vải Atelier cao cấp',
            ],
        ],
        [
            'id' => 'tier_2',
            'minAmount' => 2500000,
            'badge' => 'Mốc 2 · Từ 2.500.000 ₫',
            'title' => 'Quà Tặng Tinh Tuyển',
            'items' => [
                'Thiệp viết tay Maison P&H',
                'Túi Tote vải Atelier cao cấp',
                '2 Ống thử Vial 2ml chính hãng',
                'Hộp quà Signature chống sốc 2 lớp',
            ],
        ],
        [
            'id' => 'tier_3',
            'minAmount' => 5000000,
            'badge' => 'Mốc 3 · Từ 5.000.000 ₫',
            'title' => 'Quà Tặng Điều Hương',
            'items' => [
                'Thiệp viết tay + Túi Tote vải Atelier + Hộp quà Signature',
                '1 Ống chiết 5ml vỏ nhôm du lịch (dòng Niche)',
                '2 Ống thử Vial 2ml chính hãng',
            ],
        ],
        [
            'id' => 'tier_4',
            'minAmount' => 10000000,
            'badge' => 'Mốc 4 · Từ 10.000.000 ₫',
            'title' => 'Đặc Quyền Noir Privé',
            'items' => [
                'Thiệp viết tay + Túi Tote vải Atelier + Hộp quà Signature',
                '1 Chai chiết 10ml cao cấp (Le Labo Santal 33 / Creed Aventus)',
                'Bộ sưu tập 3 Ống thử Vial 2ml chính hãng',
            ],
        ],
    ];

    /**
     * Create a new gift service instance.
     */
    public function __construct(
        protected OrderCommentRepository $orderCommentRepository,
        protected CartRuleRepository $cartRuleRepository,
        protected CartRuleCustomerRepository $ruleCustomers,
        protected CartRuleCouponUsageRepository $couponUsages
    ) {}

    /**
     * Return active public coupon vouchers configured in Admin Cart Rules.
     */
    public function getActivePublicVouchers(): array
    {
        $publicCodes = config('perfume_store.public_voucher_codes', []);

        if ($publicCodes === []) {
            return [];
        }

        $channelId = core()->getCurrentChannel()->id;
        $customer = auth()->guard('customer')->user();
        $groupId = $customer?->customer_group_id ?? core()->getGuestCustomerGroup()->id;
        $ruleUsage = $customer ? $this->ruleCustomers->findWhere(['customer_id' => $customer->id])->pluck('times_used', 'cart_rule_id') : collect();
        $couponUsage = $customer ? $this->couponUsages->findWhere(['customer_id' => $customer->id])->pluck('times_used', 'cart_rule_coupon_id') : collect();
        $now = Carbon::now();
        $rules = $this->cartRuleRepository
            ->with(['coupon_code', 'channels', 'customer_groups'])
            ->findWhere([
                'status' => 1,
                'coupon_type' => 1,
            ]);

        $vouchers = [];

        foreach ($rules as $rule) {
            if ($rule->starts_from && $now->lt(Carbon::parse($rule->starts_from))) {
                continue;
            }

            if ($rule->ends_till && $now->gt(Carbon::parse($rule->ends_till))) {
                continue;
            }

            $coupon = $rule->getRelation('coupon_code');

            if (! $coupon
                || ! in_array($coupon->code, $publicCodes, true)
                || ! $rule->channels->contains('id', $channelId)
                || ! $rule->customer_groups->contains('id', $groupId)
                || ($coupon->usage_limit && $coupon->times_used >= $coupon->usage_limit)
                || ($rule->usage_per_customer && $ruleUsage->get($rule->id, 0) >= $rule->usage_per_customer)
                || ($coupon->usage_per_customer && $couponUsage->get($coupon->id, 0) >= $coupon->usage_per_customer)
                || ($coupon->expired_at && $now->gt(Carbon::parse($coupon->expired_at)))
            ) {
                continue;
            }

            $discountValue = $rule->action_type === 'by_percent'
                ? rtrim(rtrim(number_format((float) $rule->discount_amount, 2, '.', ''), '0'), '.').'%'
                : core()->currency((float) $rule->discount_amount);

            $discountLabel = trans('shop::maison.gifts.discount-prefix', ['value' => $discountValue]);

            $vouchers[] = [
                'code' => (string) $coupon->code,
                'name' => (string) $rule->name,
                'discount' => $discountLabel,
                'endsTill' => $rule->ends_till ? Carbon::parse($rule->ends_till)->format('d/m/Y') : null,
            ];
        }

        return $vouchers;
    }

    /**
     * Return all complimentary gift tiers localized for frontend display.
     */
    public function getTiers(): array
    {
        return [
            [
                'id' => 'tier_1',
                'minAmount' => 1,
                'badge' => trans('shop::maison.gifts.tier-1-badge'),
                'title' => trans('shop::maison.gifts.tier-1-title'),
                'items' => [
                    trans('shop::maison.gifts.tier-1-item-1'),
                    trans('shop::maison.gifts.tier-1-item-2'),
                    trans('shop::maison.gifts.tier-1-item-3'),
                ],
            ],
            [
                'id' => 'tier_2',
                'minAmount' => 2500000,
                'badge' => trans('shop::maison.gifts.tier-2-badge'),
                'title' => trans('shop::maison.gifts.tier-2-title'),
                'items' => [
                    trans('shop::maison.gifts.tier-2-item-1'),
                    trans('shop::maison.gifts.tier-2-item-2'),
                    trans('shop::maison.gifts.tier-2-item-3'),
                ],
            ],
            [
                'id' => 'tier_3',
                'minAmount' => 5000000,
                'badge' => trans('shop::maison.gifts.tier-3-badge'),
                'title' => trans('shop::maison.gifts.tier-3-title'),
                'items' => [
                    trans('shop::maison.gifts.tier-3-item-1'),
                    trans('shop::maison.gifts.tier-3-item-2'),
                    trans('shop::maison.gifts.tier-3-item-3'),
                ],
            ],
            [
                'id' => 'tier_4',
                'minAmount' => 10000000,
                'badge' => trans('shop::maison.gifts.tier-4-badge'),
                'title' => trans('shop::maison.gifts.tier-4-title'),
                'items' => [
                    trans('shop::maison.gifts.tier-4-item-1'),
                    trans('shop::maison.gifts.tier-4-item-2'),
                    trans('shop::maison.gifts.tier-4-item-3'),
                ],
            ],
        ];
    }

    /**
     * Resolve the active complimentary gift tier and progress toward the next tier.
     */
    public function resolveForAmount(float $subtotal): array
    {
        $tiers = $this->getTiers();
        $activeTier = null;
        $nextTier = $tiers[0];

        if ($subtotal > 0) {
            foreach ($tiers as $idx => $tier) {
                if ($subtotal >= $tier['minAmount']) {
                    $activeTier = $tier;
                    $nextTier = $tiers[$idx + 1] ?? null;
                }
            }
        }

        $amountToNext = $nextTier ? max(0, $nextTier['minAmount'] - $subtotal) : 0;
        $maxThreshold = $tiers[count($tiers) - 1]['minAmount'];
        $progressPercent = $subtotal > 0
            ? (int) min(100, max(12, round(($subtotal / $maxThreshold) * 100)))
            : 0;

        return [
            'subtotal' => $subtotal,
            'activeTier' => $activeTier,
            'nextTier' => $nextTier,
            'amountToNext' => $amountToNext,
            'progressPercent' => $progressPercent,
            'tiers' => self::GIFT_TIERS,
        ];
    }

    /**
     * Record the unlocked complimentary gift package as an order comment for fulfillment.
     */
    public function attachGiftNoteToOrder(object $order): void
    {
        $cart = $order->cart_id ? app(CartRepository::class)->find($order->cart_id) : null;
        if ($cart?->maison_gift_wrap) {
            $this->orderCommentRepository->create([
                'order_id' => $order->id,
                'comment' => trans('shop::atelier.fulfillment', ['message' => $cart->maison_gift_message ?? '—']),
                'customer_notified' => 0,
            ]);
        }

        $subtotal = (float) ($order->sub_total ?? $order->grand_total ?? 0);
        $resolved = $this->resolveForAmount($subtotal);

        if (! $resolved['activeTier']) {
            return;
        }

        $tier = $resolved['activeTier'];
        $comment = sprintf(
            '[Quà tặng kèm Maison P&H — %s] %s',
            $tier['title'],
            implode(' + ', $tier['items'])
        );

        $this->orderCommentRepository->create([
            'order_id' => $order->id,
            'comment' => $comment,
            'customer_notified' => 0,
        ]);
    }
}
