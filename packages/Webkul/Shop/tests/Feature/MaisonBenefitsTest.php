<?php

use App\Services\MaisonGiftService;
use Database\Seeders\MaisonLoyaltySeeder;
use Illuminate\Support\Facades\Mail;
use Webkul\CartRule\Models\CartRule;
use Webkul\CartRule\Models\CartRuleCoupon;
use Webkul\CartRule\Repositories\CartRuleCouponUsageRepository;
use Webkul\CartRule\Repositories\CartRuleCustomerRepository;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Repositories\CustomerGroupRepository;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Repositories\OrderRepository;

it('renders a guest cart with public vouchers enabled', function () {
    config(['perfume_store.public_voucher_codes' => ['QA-PUBLIC']]);

    $this->get(route('shop.checkout.cart.index'))->assertOk();
});

it('checks both usage limits for the signed-in customer', function (bool $exhaustRule) {
    $customer = Customer::factory()->create();
    $rule = CartRule::factory()->create(['usage_per_customer' => 1, 'action_type' => 'by_percent', 'discount_amount' => 10]);
    $rule->channels()->attach(core()->getCurrentChannel()->id);
    $rule->customer_groups()->attach($customer->customer_group_id);
    $coupon = CartRuleCoupon::factory()->create(['code' => 'QA-MEMBER', 'cart_rule_id' => $rule->id, 'usage_per_customer' => 1]);
    config(['perfume_store.public_voucher_codes' => [$coupon->code]]);
    $this->actingAs($customer, 'customer');
    $service = app(MaisonGiftService::class);

    expect(array_column($service->getActivePublicVouchers(), 'code'))->toContain($coupon->code);

    if ($exhaustRule) {
        app(CartRuleCustomerRepository::class)->create(['customer_id' => $customer->id, 'cart_rule_id' => $rule->id, 'times_used' => 1]);
    } else {
        app(CartRuleCouponUsageRepository::class)->create(['customer_id' => $customer->id, 'cart_rule_coupon_id' => $coupon->id, 'times_used' => 1]);
    }

    expect($service->getActivePublicVouchers())->toBeEmpty();
})->with([true, false]);

it('preserves the imported membership offer and retires its generated duplicate across repeated seeds', function () {
    $this->seed(MaisonLoyaltySeeder::class);
    $group = app(CustomerGroupRepository::class)->findOneByField('code', 'gold');
    $originalName = 'Ưu đãi Hạng Vàng — Giảm 6% + Freeship mọi đơn hàng';
    $original = CartRule::query()->firstWhere('name', $originalName)
        ?? CartRule::factory()->create(['name' => $originalName, 'coupon_type' => 0, 'action_type' => 'by_percent', 'discount_amount' => 6]);
    $original->customer_groups()->syncWithoutDetaching([$group->id]);
    $duplicate = CartRule::query()->firstWhere('name', 'Maison P&H Membership - gold')
        ?? CartRule::factory()->create(['name' => 'Maison P&H Membership - gold', 'action_type' => 'by_percent', 'discount_amount' => 6]);
    $duplicate->update(['status' => 1, 'times_used' => 4]);
    $this->seed(MaisonLoyaltySeeder::class);
    $this->seed(MaisonLoyaltySeeder::class);

    expect((int) $original->fresh()->status)->toBe(1)
        ->and((int) $duplicate->fresh()->status)->toBe(0)
        ->and((int) $duplicate->fresh()->times_used)->toBe(4);
});

it('restores voucher usage exactly once only for a fully canceled order', function (int $invoiced, int $expectedUses) {
    Mail::fake();
    $customer = Customer::factory()->create();
    $rule = CartRule::factory()->create(['times_used' => 2, 'action_type' => 'by_percent', 'discount_amount' => 10]);
    $coupon = CartRuleCoupon::factory()->create(['cart_rule_id' => $rule->id, 'times_used' => 2]);
    $ruleUsage = app(CartRuleCustomerRepository::class)->create(['customer_id' => $customer->id, 'cart_rule_id' => $rule->id, 'times_used' => 2]);
    $couponUsage = app(CartRuleCouponUsageRepository::class)->create(['customer_id' => $customer->id, 'cart_rule_coupon_id' => $coupon->id, 'times_used' => 2]);
    $order = Order::factory()->pending()->create(['customer_id' => $customer->id, 'customer_email' => $customer->email, 'discount_amount' => 100, 'applied_cart_rule_ids' => $rule->id, 'coupon_code' => (string) $coupon->code]);
    OrderItem::factory()->create(['order_id' => $order->id, 'type' => 'simple', 'qty_ordered' => 2, 'qty_invoiced' => $invoiced]);
    $stale = $order->fresh(['items']);
    $orders = app(OrderRepository::class);

    expect($orders->cancel($order))->toBeTrue()
        ->and($orders->cancel($stale))->toBeFalse();

    foreach ([$rule, $coupon, $ruleUsage, $couponUsage] as $counter) {
        expect((int) $counter->fresh()->times_used)->toBe($expectedUses);
    }
})->with([[0, 1], [1, 2]]);
