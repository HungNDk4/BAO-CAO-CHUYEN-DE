<?php

use Webkul\Category\Models\Category;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Product\Models\Product;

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
