<?php

declare(strict_types=1);

namespace App\Services;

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
        protected OrderCommentRepository $orderCommentRepository
    ) {}

    /**
     * Return all complimentary gift tiers for frontend display.
     */
    public function getTiers(): array
    {
        return self::GIFT_TIERS;
    }

    /**
     * Resolve the active complimentary gift tier and progress toward the next tier.
     */
    public function resolveForAmount(float $subtotal): array
    {
        $activeTier = null;
        $nextTier = self::GIFT_TIERS[0];

        if ($subtotal > 0) {
            foreach (self::GIFT_TIERS as $idx => $tier) {
                if ($subtotal >= $tier['minAmount']) {
                    $activeTier = $tier;
                    $nextTier = self::GIFT_TIERS[$idx + 1] ?? null;
                }
            }
        }

        $amountToNext = $nextTier ? max(0, $nextTier['minAmount'] - $subtotal) : 0;
        $maxThreshold = self::GIFT_TIERS[count(self::GIFT_TIERS) - 1]['minAmount'];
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
