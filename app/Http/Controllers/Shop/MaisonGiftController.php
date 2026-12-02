<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Services\MaisonCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Product\Repositories\ProductRepository;

class MaisonGiftController extends Controller
{
    /** Suggest available gifts within the recipient's preferences and budget. */
    public function finder(Request $request, MaisonCatalogService $catalogService): View
    {
        $moods = ['biển' => 'sea', 'hoa' => 'floral', 'gỗ' => 'wood', 'vani' => 'vanilla', 'khói' => 'smoke'];
        $input = $request->validate([
            'budget' => 'nullable|integer|min:1|max:999999999',
            'mood' => ['nullable', Rule::in(array_keys($moods))],
        ]);
        $catalog = $catalogService->getCabinetCatalog();
        $matches = collect();
        if ($request->has('budget')) {
            $matches = collect($catalog['items'])->filter(fn ($item) => $item['inStock'] && $item['price'] > 0
                && $item['price'] <= ($input['budget'] ?? PHP_INT_MAX)
                && (empty($input['mood']) ? in_array('decant', $item['categoryKeys'], true) : in_array($input['mood'], $item['moods'], true))
            )->sortByDesc('price')->take(3);
        }

        return view('shop::pages.gift-finder', compact('moods', 'matches', 'input', 'catalog'));
    }

    /** Display gift preferences for the active cart only. */
    public function edit(): View
    {
        $cart = Cart::getCart();
        abort_unless($cart, 404);

        return view('shop::pages.gift', compact('cart'));
    }

    /** Save gift instructions on the cart owned by this session. */
    public function save(Request $request, CartRepository $carts, ProductRepository $products): RedirectResponse
    {
        $cart = Cart::getCart();
        abort_unless($cart, 404);
        $data = $request->validate(['style' => 'nullable|in:standard,luxury', 'checkout' => 'sometimes|boolean', 'wrap' => 'sometimes|boolean', 'message' => 'nullable|string|max:240']);
        $wrap = $request->boolean('wrap');
        $style = $wrap ? ($data['style'] ?? null) : null;
        $selected = $style ? $products->findOneByField('sku', 'MAISON-WRAP-'.strtoupper($style)) : null;
        if ($style && (! $selected || ! $selected->status || (float) $selected->price <= 0)) {
            throw ValidationException::withMessages(['style' => trans('shop::atelier.price-pending')]);
        }

        DB::transaction(function () use ($cart, $selected, $carts, $data, $wrap) {
            $carts->whereKey($cart->id)->lockForUpdate()->firstOrFail();
            Cart::setCart($cart->fresh());
            foreach (Cart::getCart()->items as $item) {
                if (in_array($item->product?->sku, ['MAISON-WRAP-STANDARD', 'MAISON-WRAP-LUXURY'], true)) {
                    Cart::removeItem($item->id);
                }
            }
            if ($selected) {
                Cart::addProduct($selected, ['quantity' => 1, 'product_id' => $selected->id]);
            }
            $carts->whereKey($cart->id)->where('is_active', 1)->update([
                'maison_gift_wrap' => $wrap,
                'maison_gift_message' => $wrap ? ($data['message'] ?? null) : null,
            ]);

        });

        return redirect()->route($request->boolean('checkout') ? 'shop.checkout.onepage.index' : 'shop.checkout.cart.index')->with('success', trans('shop::atelier.saved'));
    }
}
