<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Product\Repositories\ProductRepository;

return new class extends Migration
{
    /**
     * Remove retired wrapping services from active carts and retire the atelier schema.
     */
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            DB::transaction(function () {
                $products = app(ProductRepository::class);
                $services = $products->findWhereIn('sku', ['MAISON-WRAP-STANDARD', 'MAISON-WRAP-LUXURY']);
                $ids = $services->modelKeys();
                $carts = app(CartRepository::class)->where('is_active', 1)
                    ->whereHas('items', fn ($query) => $query->whereIn('product_id', $ids))
                    ->lockForUpdate()->get();

                foreach ($carts as $cart) {
                    Cart::setCart($cart);

                    foreach ($cart->items->whereIn('product_id', $ids) as $item) {
                        Cart::removeItem($item->id);
                    }

                    Cart::setCart($cart->refresh());
                    Cart::collectTotals();
                }

                foreach ($services as $service) {
                    $products->delete($service->id);
                }
            });
        }

        Schema::dropIfExists('maison_bookings');
        Schema::dropIfExists('maison_slots');

        foreach (['maison_gift_message', 'maison_gift_wrap'] as $column) {
            if (Schema::hasColumn('cart', $column)) {
                Schema::table('cart', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
