<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Webkul\Attribute\Repositories\AttributeFamilyRepository;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Product\Repositories\ProductAttributeValueRepository;
use Webkul\Product\Repositories\ProductRepository;

class MaisonWrapSeeder extends Seeder
{
    /** Create hidden wrapping services whose prices can be set in the admin catalog. */
    public function run(ProductRepository $products): void
    {
        foreach (['standard' => 65000, 'luxury' => 120000] as $style => $price) {
            $sku = 'MAISON-WRAP-'.strtoupper($style);
            $existing = $products->findOneByField('sku', $sku);
            if ($existing?->name) {
                if ((float) $existing->price === 0.0) {
                    $attributes = app(AttributeRepository::class)->findWhereIn('code', ['price']);
                    app(ProductAttributeValueRepository::class)->saveValues(['price' => $price], $existing, $attributes);
                    event('catalog.product.update.after', $existing->fresh());
                }
                continue;
            }
            $family = app(AttributeFamilyRepository::class)->firstOrFail();
            $product = $existing ?? $products->create(['sku' => $sku, 'type' => 'virtual', 'attribute_family_id' => $family->id]);
            foreach (['vi', 'en'] as $locale) {
                $data = ['name' => trans('shop::atelier.'.$style, [], $locale), 'locale' => $locale, 'channel' => core()->getDefaultChannelCode(),
                    'status' => 1, 'visible_individually' => 0, 'manage_stock' => 0, 'price' => $price];
                $attrs = app(AttributeRepository::class)->findWhereIn('code', ['name', 'status', 'visible_individually', 'manage_stock', 'price']);
                app(ProductAttributeValueRepository::class)->saveValues($data, $product->fresh(), $attrs);
            }
            event('catalog.product.update.after', $product->fresh());
        }
    }
}
