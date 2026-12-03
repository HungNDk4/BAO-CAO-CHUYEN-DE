<?php

use App\Repositories\MaisonBookingRepository;
use App\Services\MaisonGiftService;
use Illuminate\Validation\ValidationException;
use Webkul\Category\Models\Category;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Checkout\Models\Cart;
use Webkul\Product\Models\Product;
use Webkul\Sales\Models\Order;
use Webkul\User\Models\Admin;

it('prevents duplicate reservations, enforces capacity, and releases cancelled seats', function () {
    $repo = app(MaisonBookingRepository::class);
    $start = now('Asia/Ho_Chi_Minh')->addYears(3)->startOfDay()->addHours(11)->toDateTimeString();
    $repo->open(['salon' => 'hn', 'starts_at' => $start, 'capacity' => 1]);
    $slot = $repo->available()->firstWhere('starts_at', $start);
    $first = ['slot_id' => $slot->id, 'phone' => '0900000001', 'name' => 'Maison test'];
    $second = array_replace($first, ['phone' => '0900000002']);
    $ref = $repo->book($first);
    expect($ref)->toBeString()->and($repo->book($first))->toBeNull();
    expect(fn () => $repo->book($second))->toThrow(ValidationException::class);
    expect($repo->available()->contains('id', $slot->id))->toBeFalse();
    $repo->change($ref, $first['phone'], null);
    expect($repo->book($second))->toBeString();
});

it('protects the atelier agenda and gift preferences from unauthenticated access to other sessions', function () {
    $this->get(route('admin.maison.agenda'))->assertRedirect(route('admin.session.create'));
    $this->get(route('shop.maison.gift.edit'))->assertNotFound();
});

it('copies only the ordering cart gift instructions to the internal order history', function () {
    $cart = Cart::factory()->create(['maison_gift_wrap' => true, 'maison_gift_message' => 'Chúc mừng sinh nhật An!']);
    $order = Order::factory()->pending()->create(['cart_id' => $cart->id]);
    app(MaisonGiftService::class)->attachGiftNoteToOrder($order);
    $comment = $order->comments()->where('comment', 'like', '%Chúc mừng sinh nhật An!%')->firstOrFail();

    expect((int) $comment->customer_notified)->toBe(0);
});

it('moves reservations without losing the original seat when the new session is full', function () {
    $repo = app(MaisonBookingRepository::class);
    $start = now('Asia/Ho_Chi_Minh')->addYears(2)->startOfDay()->addHours(9);
    foreach ([0, 1] as $offset) {
        $repo->open(['salon' => 'hn', 'starts_at' => $start->copy()->addHours($offset)->toDateTimeString(), 'capacity' => 1]);
    }
    $first = $repo->available()->firstWhere('starts_at', $start->toDateTimeString());
    $second = $repo->available()->firstWhere('starts_at', $start->addHour()->toDateTimeString());
    $ref = $repo->book(['slot_id' => $first->id, 'phone' => '0900000011', 'name' => 'QA']);
    $other = $repo->book(['slot_id' => $second->id, 'phone' => '0900000012', 'name' => 'QA']);
    expect(fn () => $repo->change($ref, '0900000011', $second->id))->toThrow(ValidationException::class);
    expect($repo->lookup($ref, '0900000011')->slot_id)->toEqual($first->id);
    $repo->change($other, '0900000012', null);
    $repo->change($ref, '0900000011', $second->id);
    expect($repo->lookup($ref, '0900000011')->slot_id)->toEqual($second->id);
});

it('retains products in their replacement category after their last original category is deleted', function () {
    $repo = app(CategoryRepository::class);
    $root = core()->getCurrentChannel()->root_category;
    $a = Category::factory()->create(['parent_id' => $root->id, 'status' => 1]);
    $b = Category::factory()->create(['parent_id' => $root->id, 'status' => 1]);
    $product = Product::factory()->create();
    $a->products()->syncWithoutDetaching([$product->id]);

    expect($repo->exclusivelyAssigned([$a->id])->all())->toContain($product->id);
    $repo->assignReplacement($a->id, $b->id);
    expect($repo->exclusivelyAssigned([$a->id]))->toBeEmpty();
    $repo->delete($a->id);
    expect($b->products()->whereKey($product->id)->exists())->toBeTrue();
    $product->delete();
    expect($repo->find($b->id))->not->toBeNull();
});

it('lets the concierge open and manage sessions through the admin routes', function () {
    $admin = Admin::factory()->create();
    $this->actingAs($admin, 'admin');
    $day = now('Asia/Ho_Chi_Minh')->addYears(2)->toDateString();
    $this->post(route('admin.maison.open'), ['day' => $day, 'hour' => 15, 'capacity' => 2, 'salon' => 'online'])
        ->assertRedirect(route('admin.maison.agenda', ['day' => $day]));
    $this->get(route('admin.maison.agenda', ['day' => $day]))->assertOk()->assertSee($day.' 15:00:00');
});

it('saves a wrapping request from the current cart and clears its message when disabled', function () {
    $cart = Cart::factory()->create();
    Webkul\Checkout\Facades\Cart::setCart($cart);
    $this->get(route('shop.maison.gift.edit'))->assertOk();
    $this->post(route('shop.maison.gift.save'), ['wrap' => 1, 'message' => 'For An'])
        ->assertRedirect(route('shop.checkout.cart.index'));
    expect($cart->fresh()->maison_gift_message)->toBe('For An');
    $this->post(route('shop.maison.gift.save'), ['message' => 'old text'])->assertRedirect();
    expect($cart->fresh()->maison_gift_message)->toBeNull();
});
