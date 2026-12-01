<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\Carbon;
use Webkul\Customer\Repositories\CustomerGroupRepository;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * Evaluate and synchronize rolling 6-month customer loyalty tiers with automatic upgrade and downgrade.
 */
class MaisonLoyaltyService
{
    /**
     * Rolling window in months used to evaluate spending for upgrades and downgrades.
     */
    public const WINDOW_MONTHS = 6;

    /**
     * Ordered loyalty tiers from lowest to highest spend requirement.
     */
    public const TIERS = [
        [
            'code' => 'general',
            'name' => 'Thành viên',
            'english' => 'Member',
            'minSpend' => 0,
            'discount' => 0,
            'accent' => '#9bb0be',
            'perks' => [
                'Tích lũy chi tiêu tự động trong chu kỳ 6 tháng gần nhất',
                'Nhận quà tặng kèm (thiệp viết tay, ống thử 2ml, túi tote) ở mọi đơn hàng',
            ],
        ],
        [
            'code' => 'silver',
            'name' => 'Hạng Bạc',
            'english' => 'Silver Atelier',
            'minSpend' => 3000000,
            'discount' => 3,
            'accent' => '#cfd8e3',
            'perks' => [
                'Giảm tự động 3% cho toàn bộ đơn hàng khi thanh toán',
                'Ưu tiên hỗ trợ tư vấn mùi hương & đổi trả sản phẩm',
            ],
        ],
        [
            'code' => 'gold',
            'name' => 'Hạng Vàng',
            'english' => 'Gold Collector',
            'minSpend' => 10000000,
            'discount' => 6,
            'accent' => '#e8c987',
            'perks' => [
                'Giảm tự động 6% cho toàn bộ đơn hàng khi thanh toán',
                'Miễn phí vận chuyển toàn quốc cho mọi giá trị đơn hàng',
                'Ưu tiên đặt sớm các phiên bản nước hoa niche giới hạn',
            ],
        ],
        [
            'code' => 'platinum',
            'name' => 'Hạng Bạch Kim',
            'english' => 'Noir Privé',
            'minSpend' => 25000000,
            'discount' => 10,
            'accent' => '#f5e6c8',
            'perks' => [
                'Giảm tự động 10% cho toàn bộ đơn hàng khi thanh toán',
                'Miễn phí vận chuyển toàn quốc & đóng gói hộp quà cao cấp',
                'Đặc quyền tư vấn 1:1 cùng chuyên gia mùi hương Maison P&H',
            ],
        ],
    ];

    /**
     * Create a new loyalty service instance.
     */
    public function __construct(
        protected CustomerRepository $customerRepository,
        protected CustomerGroupRepository $customerGroupRepository,
        protected OrderRepository $orderRepository
    ) {}

    /**
     * Return all loyalty tiers localized for the active storefront locale.
     */
    public function getLocalizedTiers(): array
    {
        return [
            [
                'code' => 'general',
                'name' => trans('shop::maison.loyalty.tier-general-name'),
                'english' => 'Member',
                'minSpend' => 0,
                'discount' => 0,
                'accent' => '#d8eaf6',
                'perks' => [
                    trans('shop::maison.loyalty.tier-general-perk-1'),
                    trans('shop::maison.loyalty.tier-general-perk-2'),
                ],
            ],
            [
                'code' => 'silver',
                'name' => trans('shop::maison.loyalty.tier-silver-name'),
                'english' => 'Silver Atelier',
                'minSpend' => 3000000,
                'discount' => 3,
                'accent' => '#e3edf5',
                'perks' => [
                    trans('shop::maison.loyalty.tier-silver-perk-1'),
                    trans('shop::maison.loyalty.tier-silver-perk-2'),
                ],
            ],
            [
                'code' => 'gold',
                'name' => trans('shop::maison.loyalty.tier-gold-name'),
                'english' => 'Gold Collector',
                'minSpend' => 10000000,
                'discount' => 6,
                'accent' => '#f0daaa',
                'perks' => [
                    trans('shop::maison.loyalty.tier-gold-perk-1'),
                    trans('shop::maison.loyalty.tier-gold-perk-2'),
                    trans('shop::maison.loyalty.tier-gold-perk-3'),
                ],
            ],
            [
                'code' => 'platinum',
                'name' => trans('shop::maison.loyalty.tier-platinum-name'),
                'english' => 'Noir Privé',
                'minSpend' => 25000000,
                'discount' => 10,
                'accent' => '#faf0d4',
                'perks' => [
                    trans('shop::maison.loyalty.tier-platinum-perk-1'),
                    trans('shop::maison.loyalty.tier-platinum-perk-2'),
                    trans('shop::maison.loyalty.tier-platinum-perk-3'),
                ],
            ],
        ];
    }

    /**
     * Evaluate a customer's rolling 6-month spend and optionally sync their CustomerGroup tier.
     */
    public function evaluateCustomer(object $customer, bool $syncGroup = true): array
    {
        $tiers = $this->getLocalizedTiers();
        $windowStart = Carbon::now()->subMonths(self::WINDOW_MONTHS);
        $orders = $this->orderRepository->findWhere([
            'customer_id' => $customer->id,
        ]);

        $qualifyingOrders = $orders->filter(static function ($order) use ($windowStart): bool {
            if (! in_array($order->status, ['completed', 'processing'], true)) {
                return false;
            }

            return $order->created_at && Carbon::parse($order->created_at)->greaterThanOrEqualTo($windowStart);
        })->sortBy('created_at')->values();

        $rollingSpend = (float) $qualifyingOrders->sum(static fn ($order) => max(0, (float) $order->base_grand_total - (float) $order->base_grand_total_refunded));
        $points = (int) floor($rollingSpend / 10000);

        $targetTierIndex = 0;

        foreach ($tiers as $idx => $tier) {
            if ($rollingSpend >= $tier['minSpend']) {
                $targetTierIndex = $idx;
            }
        }

        $previousCode = $customer->group?->code ?? 'general';
        $transition = 'unchanged';

        if ($syncGroup && in_array($previousCode, ['general', 'silver', 'gold', 'platinum'], true)) {
            $targetGroup = $this->customerGroupRepository->findOneByField('code', $tiers[$targetTierIndex]['code']);

            if ($targetGroup && (int) $customer->customer_group_id !== (int) $targetGroup->id) {
                $this->customerRepository->update([
                    'customer_group_id' => $targetGroup->id,
                ], $customer->id);

                $customer->customer_group_id = $targetGroup->id;
                $customer->setRelation('group', $targetGroup);

                $prevIdx = $this->tierIndexByCode($previousCode);
                $transition = $targetTierIndex > $prevIdx ? 'upgraded' : 'downgraded';
            }
        }

        $currentTierIndex = $this->tierIndexByCode($customer->group?->code ?? 'general');
        $currentTier = $tiers[$currentTierIndex];
        $nextTier = $tiers[$currentTierIndex + 1] ?? null;
        $amountToNext = $nextTier ? max(0, $nextTier['minSpend'] - $rollingSpend) : 0;
        $progressPercent = 100;

        if ($nextTier) {
            $span = max(1, $nextTier['minSpend'] - $currentTier['minSpend']);
            $progressPercent = (int) min(100, max(0, round((($rollingSpend - $currentTier['minSpend']) / $span) * 100)));
        }

        $oldestOrder = $qualifyingOrders->first();
        $nextReviewDate = $oldestOrder && $oldestOrder->created_at
            ? Carbon::parse($oldestOrder->created_at)->addMonths(self::WINDOW_MONTHS)->format('d/m/Y')
            : null;

        $history = $qualifyingOrders->reverse()->values()->map(static function ($order): array {
            $counted = max(0, (float) $order->base_grand_total - (float) $order->base_grand_total_refunded);
            $createdAt = $order->created_at ? Carbon::parse($order->created_at) : null;

            return [
                'id' => (int) $order->id,
                'incrementId' => (string) $order->increment_id,
                'date' => $createdAt ? $createdAt->format('d/m/Y') : '—',
                'expiresAt' => $createdAt ? $createdAt->copy()->addMonths(self::WINDOW_MONTHS)->format('d/m/Y') : '—',
                'amount' => $counted,
                'points' => (int) floor($counted / 10000),
                'status' => (string) $order->status,
                'viewUrl' => route('shop.customers.account.orders.view', $order->id),
            ];
        })->all();

        return [
            'windowMonths' => self::WINDOW_MONTHS,
            'rollingSpend' => $rollingSpend,
            'points' => $points,
            'qualifyingOrderCount' => $qualifyingOrders->count(),
            'currentTier' => $currentTier,
            'nextTier' => $nextTier,
            'amountToNext' => $amountToNext,
            'progressPercent' => $progressPercent,
            'nextReviewDate' => $nextReviewDate,
            'transition' => $transition,
            'history' => $history,
            'allTiers' => $tiers,
        ];
    }

    /**
     * Synchronize loyalty tier for a customer by ID.
     */
    public function syncCustomerById(?int $customerId): ?array
    {
        if (! $customerId) {
            return null;
        }

        $customer = $this->customerRepository->find($customerId);

        if (! $customer) {
            return null;
        }

        return $this->evaluateCustomer($customer, true);
    }

    /**
     * Find numeric rank index for a loyalty group code.
     */
    protected function tierIndexByCode(string $code): int
    {
        foreach (self::TIERS as $idx => $tier) {
            if ($tier['code'] === $code) {
                return $idx;
            }
        }

        return 0;
    }
}
