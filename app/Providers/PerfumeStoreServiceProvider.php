<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\MaisonGiftService;
use App\Services\MaisonLoyaltyService;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Webkul\CartRule\Repositories\CartRuleCouponRepository;
use Webkul\CartRule\Repositories\CartRuleCouponUsageRepository;
use Webkul\CartRule\Repositories\CartRuleCustomerRepository;
use Webkul\CartRule\Repositories\CartRuleRepository;
use Webkul\Customer\Repositories\CustomerAddressRepository;
use Webkul\Sales\Models\Order;

/**
 * Register custom Perfume Store routes, Vietnamese font overrides, and order lifecycle hooks.
 */
class PerfumeStoreServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap custom storefront routes, head font overrides, and order hooks.
     */
    public function boot(): void
    {
        Route::middleware(['web', 'shop', PreventRequestsDuringMaintenance::class])
            ->group(base_path('routes/perfume_shop.php'));

        Event::listen('bagisto.shop.layout.head.after', static function ($viewRenderEventManager): void {
            $html = <<<'HTML'
<link rel="stylesheet" href="/fonts/perfume-fonts.css">
<style>
    * {
        font-family: inherit;
    }
    html, body, .font-poppins, .font-sans {
        font-family: 'Be Vietnam Pro', 'Segoe UI', system-ui, -apple-system, sans-serif !important;
    }
    .font-dmserif, .dmserif, .brand-wordmark, .brand-wordmark span {
        font-family: 'Cormorant Garamond', Georgia, 'Times New Roman', serif !important;
    }
</style>
HTML;
            $viewRenderEventManager->addTemplate($html);
        });

        Event::listen('sales.order.cancel.after', function (object $order): void {
            $this->restoreVoucherUsageOnCancel($order);
            app(MaisonLoyaltyService::class)->syncCustomerById($order->customer_id ? (int) $order->customer_id : null);
        });

        Event::listen('checkout.order.save.after', function (object $order): void {
            $this->rememberFirstCustomerAddress($order);
            app(MaisonGiftService::class)->attachGiftNoteToOrder($order);
            app(MaisonLoyaltyService::class)->syncCustomerById($order->customer_id ? (int) $order->customer_id : null);
        });

        Event::listen('sales.invoice.save.after', static function (object $invoice): void {
            $customerId = $invoice->order?->customer_id;
            app(MaisonLoyaltyService::class)->syncCustomerById($customerId ? (int) $customerId : null);
        });

        Event::listen('sales.refund.save.after', static function (object $refund): void {
            $customerId = $refund->order?->customer_id;
            app(MaisonLoyaltyService::class)->syncCustomerById($customerId ? (int) $customerId : null);
        });

        Event::listen('customer.after.login', static function (object $customer): void {
            app(MaisonLoyaltyService::class)->evaluateCustomer($customer, true);
        });

        Event::listen('bagisto.shop.customers.account.profile.first_name.before', static function ($viewRenderEventManager): void {
            $viewRenderEventManager->addTemplate('shop::partials.maison-loyalty-card');
        });

        Event::listen('bagisto.shop.checkout.onepage.summary.grand_total.after', static function ($viewRenderEventManager): void {
            $viewRenderEventManager->addTemplate('shop::partials.maison-checkout-gifts');
        });

        Event::listen('bagisto.shop.checkout.cart.summary.grand_total.after', static function ($viewRenderEventManager): void {
            $viewRenderEventManager->addTemplate('shop::partials.maison-checkout-gifts');
        });

        Event::listen('bagisto.shop.customers.account.orders.view.before', static function ($viewRenderEventManager): void {
            $viewRenderEventManager->addTemplate('shop::partials.maison-order-cancel-reason');
        });
    }

    /**
     * Restore CartRule and coupon usage counters when an order is canceled.
     */
    protected function restoreVoucherUsageOnCancel(object $order): void
    {
        if ($order->status !== Order::STATUS_CANCELED || ! $order->discount_amount) {
            return;
        }

        $cartRuleIds = array_unique(array_filter(explode(',', (string) ($order->applied_cart_rule_ids ?? ''))));

        if (! empty($cartRuleIds)) {
            $cartRuleRepository = app(CartRuleRepository::class);
            $cartRuleCustomerRepository = app(CartRuleCustomerRepository::class);

            foreach ($cartRuleIds as $ruleId) {
                $cartRuleRepository->whereKey((int) $ruleId)->where('times_used', '>', 0)->decrement('times_used');

                if (! empty($order->customer_id)) {
                    $cartRuleCustomerRepository->where([
                        'customer_id' => $order->customer_id,
                        'cart_rule_id' => (int) $ruleId,
                    ])->where('times_used', '>', 0)->decrement('times_used');
                }
            }
        }

        if (! empty($order->coupon_code)) {
            $couponRepository = app(CartRuleCouponRepository::class);
            $couponUsageRepository = app(CartRuleCouponUsageRepository::class);
            $coupon = $couponRepository->findOneByField('code', $order->coupon_code);

            if ($coupon) {
                $couponRepository->whereKey($coupon->id)->where('times_used', '>', 0)->decrement('times_used');
            }

            if ($coupon && ! empty($order->customer_id)) {
                $couponUsageRepository->where([
                    'customer_id' => $order->customer_id,
                    'cart_rule_coupon_id' => $coupon->id,
                ])->where('times_used', '>', 0)->decrement('times_used');
            }
        }
    }

    /**
     * Persist a customer's checkout billing address into their address book if none is saved yet.
     */
    protected function rememberFirstCustomerAddress(object $order): void
    {
        if (empty($order->customer_id)) {
            return;
        }

        $addressRepository = app(CustomerAddressRepository::class);
        $existing = $addressRepository->findWhere(['customer_id' => $order->customer_id]);

        if ($existing->isNotEmpty()) {
            return;
        }

        $billing = $order->billing_address;

        if (! $billing) {
            return;
        }

        $addressRepository->create([
            'customer_id' => $order->customer_id,
            'company_name' => $billing->company_name ?? '',
            'first_name' => $billing->first_name ?? '',
            'last_name' => $billing->last_name ?? '',
            'email' => $billing->email ?? $order->customer_email ?? '',
            'address' => is_array($billing->address) ? implode("\n", $billing->address) : (string) ($billing->address ?? ''),
            'country' => $billing->country ?? 'VN',
            'state' => $billing->state ?? '',
            'city' => $billing->city ?? '',
            'postcode' => $billing->postcode ?? '',
            'phone' => $billing->phone ?? '',
            'vat_id' => $billing->vat_id ?? '',
            'default_address' => 1,
        ]);
    }
}
