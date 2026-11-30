<?php

namespace App\Services;

use Illuminate\Pagination\Paginator;
use Webkul\Attribute\Repositories\AttributeOptionRepository;
use Webkul\CartRule\Repositories\CartRuleRepository;
use Webkul\Product\Repositories\ProductRepository;

class MaisonCatalogService
{
    /**
     * Signature ocean-story SKUs displayed first in the cabinet.
     */
    protected const SIGNATURE_SKUS = [
        'PERFUME-0104',
        'PERFUME-0102',
        'PERFUME-0153',
    ];

    /**
     * Map of fullbox SKUs to their corresponding 10ml decant SKUs.
     */
    protected const DECANT_SKU_MAP = [
        'PERFUME-0101' => 'PERFUME-0179',
        'PERFUME-0102' => 'PERFUME-0180',
        'PERFUME-0103' => 'PERFUME-0181',
        'PERFUME-0104' => 'PERFUME-0194',
        'PERFUME-0127' => 'PERFUME-0198',
        'PERFUME-0128' => 'PERFUME-0188',
        'PERFUME-0129' => 'PERFUME-0185',
        'PERFUME-0131' => 'PERFUME-0189',
        'PERFUME-0153' => 'PERFUME-0182',
        'PERFUME-0154' => 'PERFUME-0183',
        'PERFUME-0155' => 'PERFUME-0186',
        'PERFUME-0156' => 'PERFUME-0191',
        'PERFUME-0163' => 'PERFUME-0197',
    ];

    /**
     * Create a new service instance.
     */
    public function __construct(
        protected ProductRepository $productRepository,
        protected CartRuleRepository $cartRuleRepository,
        protected AttributeOptionRepository $attributeOptionRepository
    ) {}

    /**
     * Build dynamic catalog payload from active visible Bagisto products.
     */
    public function getCabinetCatalog(): array
    {
        $items = [];
        $page = 1;
        $channelId = core()->getCurrentChannel()?->id;

        try {
            do {
                $currentPage = $page;
                Paginator::currentPageResolver(fn () => $currentPage);

                $paginator = $this->productRepository->getAll([
                    'status' => 1,
                    'visible_individually' => 1,
                    'channel_id' => $channelId,
                ]);

                foreach ($paginator as $product) {
                    $category = $this->resolveCategoryKey($product);
                    $baseImage = product_image()->getProductBaseImage($product);
                    $price = (float) ($product->getTypeInstance()->getMinimalPrice() ?? $product->price ?? 0);

                    $items[] = [
                        'id' => $product->id,
                        'sku' => $product->sku,
                        'fullName' => $product->name,
                        'url' => $product->url_key
                            ? route('shop.product_or_category.index', $product->url_key)
                            : route('shop.search.index', ['query' => $product->name]),
                        'price' => $price,
                        'image' => $baseImage['medium_image_url'] ?? $baseImage['small_image_url'] ?? '',
                        'largeImage' => $baseImage['large_image_url'] ?? $baseImage['medium_image_url'] ?? '',
                        'category' => $category['key'],
                        'categoryLabel' => $category['label'],
                        'shortDescription' => trim(strip_tags((string) $product->short_description)),
                        'inStock' => $product->isSaleable(),
                    ];
                }

                $lastPage = method_exists($paginator, 'lastPage') ? $paginator->lastPage() : 1;
                $page++;
            } while ($page <= $lastPage);
        } finally {
            Paginator::currentPageResolver(fn ($pageName = 'page') => request()->input($pageName, 1));
        }

        usort($items, function (array $a, array $b): int {
            $aIdx = array_search($a['sku'], self::SIGNATURE_SKUS, true);
            $bIdx = array_search($b['sku'], self::SIGNATURE_SKUS, true);

            if ($aIdx !== false && $bIdx !== false) {
                return $aIdx <=> $bIdx;
            }

            if ($aIdx !== false) {
                return -1;
            }

            if ($bIdx !== false) {
                return 1;
            }

            return strcmp($a['sku'], $b['sku']);
        });

        $counts = [
            'all' => count($items),
            'men' => count(array_filter($items, fn (array $i) => $i['category'] === 'men')),
            'women' => count(array_filter($items, fn (array $i) => $i['category'] === 'women')),
            'niche' => count(array_filter($items, fn (array $i) => $i['category'] === 'niche')),
            'decant' => count(array_filter($items, fn (array $i) => $i['category'] === 'decant')),
        ];

        $bySku = [];

        foreach ($items as $item) {
            $bySku[$item['sku']] = $item;
        }

        return [
            'items' => $items,
            'bySku' => $bySku,
            'counts' => $counts,
        ];
    }

    /**
     * Find an active saleable decant product matching the given fullbox SKU.
     */
    public function getDecantForSku(string $sku, ?array $catalogBySku = null): ?array
    {
        $decantSku = self::DECANT_SKU_MAP[$sku] ?? null;

        if (! $decantSku) {
            return null;
        }

        $catalogBySku ??= $this->getCabinetCatalog()['bySku'];
        $decant = $catalogBySku[$decantSku] ?? null;

        if (! $decant || empty($decant['inStock'])) {
            return null;
        }

        return [
            'id' => $decant['id'],
            'sku' => $decant['sku'],
            'name' => $decant['fullName'],
            'price' => $decant['price'],
        ];
    }

    /**
     * Read active shipping carrier rates and free-shipping cart rule thresholds.
     */
    public function getShippingConfig(): array
    {
        $freeCarrierActive = (bool) core()->getConfigData('sales.carriers.free.active');
        $flatRateActive = (bool) core()->getConfigData('sales.carriers.flatrate.active');
        $flatRateBase = (float) (core()->getConfigData('sales.carriers.flatrate.default_rate') ?? 0);
        $flatRate = (float) core()->convertPrice($flatRateBase);
        $flatRateType = (string) (core()->getConfigData('sales.carriers.flatrate.type') ?: 'per_order');
        $flatRateTitle = (string) (core()->getConfigData('sales.carriers.flatrate.title') ?: 'Giao hàng tiêu chuẩn');

        $freeShippingThreshold = $freeCarrierActive ? 0.0 : null;

        if ($freeShippingThreshold === null) {
            $rules = $this->cartRuleRepository->findWhere([
                'status' => 1,
                'free_shipping' => 1,
                'coupon_type' => 0,
            ]);

            $now = now();

            foreach ($rules as $rule) {
                if ($rule->starts_from && $now->lt($rule->starts_from)) {
                    continue;
                }

                if ($rule->ends_till && $now->gt($rule->ends_till)) {
                    continue;
                }

                $conditions = is_array($rule->conditions) ? $rule->conditions : [];

                if (empty($conditions)) {
                    $freeShippingThreshold = 0.0;
                    break;
                }

                foreach ($conditions as $condition) {
                    if (
                        ($condition['attribute'] ?? '') === 'cart|base_sub_total'
                        && in_array($condition['operator'] ?? '', ['>=', '>'], true)
                    ) {
                        $converted = (float) core()->convertPrice((float) ($condition['value'] ?? 0));

                        if ($freeShippingThreshold === null || $converted < $freeShippingThreshold) {
                            $freeShippingThreshold = $converted;
                        }
                    }
                }
            }
        }

        return [
            'freeShippingThreshold' => $freeShippingThreshold,
            'flatRateActive' => $flatRateActive,
            'flatRate' => $flatRate,
            'flatRateType' => $flatRateType,
            'flatRateTitle' => $flatRateTitle,
        ];
    }

    /**
     * Resolve category filter key and Vietnamese label from product categories.
     */
    protected function resolveCategoryKey(object $product): array
    {
        $categories = $product->categories ?? collect();

        foreach ($categories as $category) {
            $slug = strtolower((string) ($category->slug ?? ''));
            $id = (int) $category->id;

            if ($id === 13 || str_contains($slug, 'chiet') || str_contains($slug, 'mini')) {
                return ['key' => 'decant', 'label' => 'Chiết & Mini'];
            }

            if ($id === 10 || preg_match('/(^|-)nam(-|$)/', $slug)) {
                return ['key' => 'men', 'label' => 'Nam'];
            }

            if ($id === 11 || preg_match('/(^|-)nu(-|$)/', $slug)) {
                return ['key' => 'women', 'label' => 'Nữ'];
            }

            if ($id === 12 || str_contains($slug, 'unisex') || str_contains($slug, 'niche')) {
                return ['key' => 'niche', 'label' => 'Unisex & Niche'];
            }
        }

        return [
            'key' => 'niche',
            'label' => 'Tuyển chọn',
        ];
    }

    /**
     * Resolve EAV fragrance attributes and inferred brand for a product.
     */
    public function getProductAttributes(object $product): array
    {
        return [
            'brand' => $this->inferBrand((string) $product->name),
            'capacity' => $this->resolveOptionLabel($product->capacity ?? null),
            'concentration' => $this->resolveOptionLabel($product->concentration ?? null),
            'fragranceFamily' => $this->resolveOptionLabel($product->fragrance_family ?? null),
        ];
    }

    /**
     * Resolve an EAV attribute option label by option ID.
     */
    protected function resolveOptionLabel(mixed $optionId): string
    {
        if (! $optionId) {
            return '';
        }

        $option = $this->attributeOptionRepository->find((int) $optionId);

        if (! $option) {
            return '';
        }

        return trim((string) ($option->label ?: $option->admin_name));
    }

    /**
     * Infer perfume house brand from product title.
     */
    protected function inferBrand(string $name): string
    {
        $brands = [
            'Giorgio Armani' => 'GIORGIO ARMANI',
            'Acqua Di Gio' => 'GIORGIO ARMANI',
            'Jean Paul Gaultier' => 'JEAN PAUL GAULTIER',
            'Maison Francis Kurkdjian' => 'MAISON FRANCIS KURKDJIAN',
            'Baccarat Rouge' => 'MAISON FRANCIS KURKDJIAN',
            'Maison Margiela' => 'MAISON MARGIELA',
            'Dolce & Gabbana' => 'DOLCE & GABBANA',
            'Narciso Rodriguez' => 'NARCISO RODRIGUEZ',
            'Narciso' => 'NARCISO RODRIGUEZ',
            'Tom Ford' => 'TOM FORD',
            'Le Labo' => 'LE LABO',
            'Jo Malone' => 'JO MALONE',
            'Chanel' => 'CHANEL',
            'Dior' => 'CHRISTIAN DIOR',
            'Creed' => 'CREED',
            'Versace' => 'VERSACE',
            'YSL' => 'YVES SAINT LAURENT',
            'Bvlgari' => 'BVLGARI',
            'Montblanc' => 'MONTBLANC',
            'Prada' => 'PRADA',
            'Armaf' => 'ARMAF',
            'Byredo' => 'BYREDO',
            'Kilian' => 'KILIAN PARIS',
            'Lancome' => 'LANCÔME',
            'Lancôme' => 'LANCÔME',
            'Gucci' => 'GUCCI',
            'Hermes' => 'HERMÈS',
            'Hermès' => 'HERMÈS',
        ];

        foreach ($brands as $needle => $label) {
            if (stripos($name, $needle) !== false) {
                return $label;
            }
        }

        return 'MAISON P&H';
    }
}
