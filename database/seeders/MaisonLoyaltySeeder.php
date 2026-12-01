<?php

namespace Database\Seeders;

use App\Services\MaisonLoyaltyService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Webkul\CartRule\Repositories\CartRuleRepository;
use Webkul\Core\Repositories\ChannelRepository;
use Webkul\Customer\Repositories\CustomerGroupRepository;

class MaisonLoyaltySeeder extends Seeder
{
    /**
     * Membership benefits already present in the Vietnamese store database.
     */
    private const EXISTING_RULE_NAMES = [
        'silver' => 'Ưu đãi Hạng Bạc — Giảm 3% mọi đơn hàng',
        'gold' => 'Ưu đãi Hạng Vàng — Giảm 6% + Freeship mọi đơn hàng',
        'platinum' => 'Ưu đãi Hạng Bạch Kim — Giảm 10% + Freeship mọi đơn hàng',
    ];

    /**
     * Install the customer groups and automatic cart rules for Maison membership tiers.
     */
    public function run(
        CustomerGroupRepository $groups,
        ChannelRepository $channels,
        CartRuleRepository $rules
    ): void {
        DB::transaction(function () use ($groups, $channels, $rules): void {
            $channelIds = $channels->orderBy('id')->lockForUpdate()->pluck('id')->all();

            if ($channelIds === []) {
                return;
            }

            foreach (array_slice(MaisonLoyaltyService::TIERS, 1) as $tier) {
                $group = $groups->findOneByField('code', $tier['code']) ?? $groups->create([
                    'code' => $tier['code'],
                    'name' => $tier['name'],
                    'is_user_defined' => 1,
                ]);

                $name = 'Maison P&H Membership - '.$tier['code'];
                $existing = $rules->findOneByField('name', self::EXISTING_RULE_NAMES[$tier['code']]);
                $generated = $rules->findOneByField('name', $name);

                if ($existing && $existing->customer_groups->contains('id', $group->id)) {
                    if ($generated && $generated->status) {
                        $generated->update(['status' => 0]);
                    }

                    continue;
                }

                if ($generated) {
                    continue;
                }

                $rule = $rules->updateOrCreate(['name' => $name], [
                    'starts_from' => null,
                    'ends_till' => null,
                    'status' => 1,
                    'coupon_type' => 0,
                    'action_type' => 'by_percent',
                    'discount_amount' => $tier['discount'],
                    'discount_quantity' => 0,
                    'free_shipping' => in_array($tier['code'], ['gold', 'platinum'], true),
                ]);

                $rule->cart_rule_channels()->sync($channelIds);
                $rule->cart_rule_customer_groups()->sync([$group->id]);
            }
        });
    }
}
