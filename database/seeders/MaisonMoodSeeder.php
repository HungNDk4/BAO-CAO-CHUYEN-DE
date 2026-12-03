<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Webkul\Attribute\Repositories\AttributeGroupRepository;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Product\Repositories\ProductAttributeValueRepository;
use Webkul\Product\Repositories\ProductRepository;

class MaisonMoodSeeder extends Seeder
{
    /** Install editable fragrance moods and preserve merchant edits. */
    public function run(AttributeRepository $attributes, AttributeGroupRepository $groups, ProductRepository $products, ProductAttributeValueRepository $values): void
    {
        DB::transaction(function () use ($attributes, $groups, $products, $values) {
            $options = ['biển' => 'Ocean', 'hoa' => 'Floral', 'gỗ' => 'Woody', 'vani' => 'Vanilla', 'khói' => 'Smoky'];
            $attribute = $attributes->findOneByField('code', 'maison_mood') ?? $attributes->create([
                'type' => 'multiselect', 'code' => 'maison_mood', 'admin_name' => 'Cảm giác mùi hương',
                'vi' => ['name' => 'Cảm giác mùi hương'], 'en' => ['name' => 'Fragrance mood'],
                'is_user_defined' => 1, 'options' => collect($options)->map(fn ($en, $vi) => [
                    'admin_name' => $vi, 'vi' => ['label' => $vi], 'en' => ['label' => $en],
                ])->values()->all(),
            ]);
            foreach ($groups->findWhere(['code' => 'general']) as $group) {
                $group->custom_attributes()->syncWithoutDetaching([$attribute->id => ['position' => 90]]);
            }
            $ids = $attribute->options->pluck('id', 'admin_name');
            $curated = [
                'PERFUME-0104' => ['biển'],
                'PERFUME-0102' => ['gỗ'],
                'PERFUME-0153' => ['gỗ', 'khói'],
                'PERFUME-0101' => ['gỗ'],
                'PERFUME-0103' => ['khói', 'gỗ'],
                'PERFUME-0106' => ['gỗ'],
                'PERFUME-0107' => ['gỗ'],
                'PERFUME-0127' => ['hoa'],
                'PERFUME-0128' => ['hoa', 'vani'],
                'PERFUME-0129' => ['hoa', 'vani'],
                'PERFUME-0130' => ['hoa', 'vani'],
                'PERFUME-0131' => ['hoa', 'vani'],
                'PERFUME-0134' => ['hoa'],
                'PERFUME-0154' => ['gỗ'],
                'PERFUME-0155' => ['vani', 'khói'],
                'PERFUME-0156' => ['khói', 'vani', 'gỗ'],
                'PERFUME-0158' => ['hoa', 'gỗ'],
                'PERFUME-0163' => ['vani', 'hoa'],
                'PERFUME-0181' => ['khói', 'gỗ'],
                'PERFUME-0182' => ['gỗ', 'khói'],
                'PERFUME-0184' => ['hoa'],
                'PERFUME-0185' => ['hoa', 'vani'],
                'PERFUME-0199' => ['hoa'],
                'PERFUME-0200' => [],
            ];
            foreach ($curated as $sku => $tags) {
                $product = $products->findOneByField('sku', $sku);
                if ($product && ! $product->attribute_values->contains('attribute_id', $attribute->id)) {
                    $values->saveValues(['maison_mood' => $ids->only($tags)->values()->all()], $product, [$attribute]);
                }
            }
        });
    }
}
