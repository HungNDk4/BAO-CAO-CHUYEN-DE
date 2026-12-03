<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Webkul\Product\Repositories\ProductImageRepository;
use Webkul\Product\Repositories\ProductRepository;

class MaisonCatalogPhotoSeeder extends Seeder
{
    /** Replace legacy images borrowed from unrelated SKUs. */
    public function run(ProductRepository $products, ProductImageRepository $images): void
    {
        $photos = json_decode(file_get_contents(database_path('data/maison_catalog_photos.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($photos as $sku => $source) {
            $product = $products->findOneByField('sku', $sku);
            if (! $product) {
                continue;
            }
            $directory = 'product/'.$product->id.'/';
            $name = 'catalog-'.$source.'.webp';
            $path = $directory.$name;
            if (! Storage::disk('public')->put($path, file_get_contents(public_path('themes/shop/default/maison/cutouts/'.$name)))) {
                throw new \RuntimeException($path);
            }
            DB::transaction(function () use ($images, $product, $directory, $path) {
                $images->updateOrCreate(['product_id' => $product->id, 'path' => $path], ['type' => 'image', 'position' => 0]);
                $images->where('product_id', $product->id)->where('path', 'not like', $directory.'%')->delete();
            });
        }
    }
}
