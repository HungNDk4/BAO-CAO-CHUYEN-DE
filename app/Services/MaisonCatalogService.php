<?php

namespace App\Services;

use Illuminate\Pagination\Paginator;
use Webkul\Attribute\Repositories\AttributeOptionRepository;
use Webkul\CartRule\Repositories\CartRuleRepository;
use Webkul\Customer\Repositories\CustomerRepository;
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
        protected AttributeOptionRepository $attributeOptionRepository,
        protected CustomerRepository $customerRepository
    ) {}

    /**
     * Build dynamic catalog payload from active visible Bagisto products.
     */
    public function getCabinetCatalog(): array
    {
        $items = [];
        $moodKeys = $this->attributeOptionRepository->all()->pluck('admin_name', 'id');
        $page = 1;
        $channelId = core()->getCurrentChannel()?->id;
        $optionLabels = $this->loadOptionLabelMap();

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
                    $placements = $this->categoryPlacements($product);
                    $category = reset($placements);
                    $moods = $moodKeys->only(explode(',', (string) $product->maison_mood))->values()->all();
                    if (! $moods) {
                        $moods = match ($moodKeys->get((int) $product->fragrance_family)) {
                            'woody' => ['gỗ'], 'floral' => ['hoa'], default => [],
                        };
                    }
                    $baseImage = product_image()->getProductBaseImage($product);
                    $price = (float) ($product->getTypeInstance()->getMinimalPrice() ?? $product->price ?? 0);
                    $capacity = $optionLabels[(int) ($product->capacity ?? 0)] ?? '';
                    $concentration = $optionLabels[(int) ($product->concentration ?? 0)] ?? '';
                    $fragranceFamily = $optionLabels[(int) ($product->fragrance_family ?? 0)] ?? '';
                    $notes = $this->resolveProductNotes(
                        (string) $product->name,
                        (string) ($product->description ?? ''),
                        $fragranceFamily
                    );

                    $items[] = [
                        'id' => $product->id,
                        'sku' => $product->sku,
                        'fullName' => $product->name,
                        'brand' => $this->inferBrand((string) $product->name),
                        'volume' => $capacity,
                        'concentration' => $concentration,
                        'fragranceFamily' => $fragranceFamily,
                        'moods' => $moods,
                        'categoryKeys' => array_keys($placements),
                        'placements' => $placements,
                        'notes' => $notes,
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

        $counts = ['all' => count($items)];
        $tabs = [];
        $bySku = [];
        foreach ($items as $item) {
            foreach ($item['placements'] as $key => $placement) {
                $tabs[$key] = $placement['label'];
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
            $bySku[$item['sku']] = $item;
        }

        return [
            'items' => $items,
            'bySku' => $bySku,
            'counts' => $counts,
            'tabs' => $tabs,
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
        $flatRateTitle = (string) (core()->getConfigData('sales.carriers.flatrate.title') ?: trans('shop::maison.shipping.standard-title'));

        $freeShippingThreshold = $freeCarrierActive ? 0.0 : null;

        if ($freeShippingThreshold === null) {
            $channelId = core()->getCurrentChannel()->id;
            $groupId = $this->customerRepository->getCurrentGroup()->id;
            $rules = $this->cartRuleRepository->with(['channels', 'customer_groups'])->findWhere([
                'status' => 1,
                'free_shipping' => 1,
                'coupon_type' => 0,
            ]);

            $now = now();

            foreach ($rules as $rule) {
                if (! $rule->channels->contains('id', $channelId) || ! $rule->customer_groups->contains('id', $groupId)) {
                    continue;
                }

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
     * Resolve category filter key and localized label from product categories.
     */
    protected function categoryPlacements(object $product): array
    {
        $placements = [];
        $root = core()->getCurrentChannel()?->root_category;
        foreach ($product->categories->sortBy('id') as $category) {
            if (! $category->status || ($root && ! $category->isDescendantOf($root))) {
                continue;
            }
            $key = match ((int) $category->id) {
                10 => 'men', 11 => 'women', 12 => 'niche', 13 => 'decant',
                default => 'category-'.$category->id,
            };
            $placements[$key] = ['key' => $key, 'label' => $category->name];
        }

        return $placements ?: ['curated' => ['key' => 'curated', 'label' => trans('shop::maison.categories.curated')]];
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
     * Parse structured story, fragrance notes, technical specs, usage, and guarantee from HTML description.
     */
    public function parseProductDossier(object $product, array $attributes): array
    {
        $rawHtml = (string) ($product->description ?? '');
        $story = '';
        $notes = ['top' => '', 'heart' => '', 'base' => ''];
        $specs = [];
        $usage = '';
        $guarantee = '';

        if (preg_match('/<div[^>]*story-section[^>]*>.*?<p[^>]*>(.*?)<\/p>/is', $rawHtml, $m)) {
            $story = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        if (preg_match('/<div[^>]*notes-section[^>]*>(.*?)<\/div>/is', $rawHtml, $m)) {
            if (preg_match_all('/<li[^>]*>(.*?)<\/li>/is', $m[1], $items)) {
                foreach ($items[1] as $li) {
                    $line = trim(html_entity_decode(strip_tags($li), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if (preg_match('/Hương đầu[^:]*:\s*(.+)$/iu', $line, $nm)) {
                        $notes['top'] = trim($nm[1]);
                    } elseif (preg_match('/Hương giữa[^:]*:\s*(.+)$/iu', $line, $nm)) {
                        $notes['heart'] = trim($nm[1]);
                    } elseif (preg_match('/Hương cuối[^:]*:\s*(.+)$/iu', $line, $nm)) {
                        $notes['base'] = trim($nm[1]);
                    }
                }
            }
        }

        if (preg_match_all('/<div>\s*<strong>([^<]+)<\/strong>\s*([^<]+)<\/div>/iu', $rawHtml, $specMatches, PREG_SET_ORDER)) {
            foreach ($specMatches as $sm) {
                $label = rtrim(trim(html_entity_decode($sm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')), ':');
                $value = trim(html_entity_decode($sm[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($label !== '' && $value !== '') {
                    $specs[] = ['label' => $label, 'value' => $value];
                }
            }
        }

        if (preg_match('/<div[^>]*guarantee-section[^>]*>(.*?)<\/div>\s*<\/div>/is', $rawHtml, $m)) {
            if (preg_match('/<p[^>]*>(.*?)<\/p>/is', $m[1], $pm)) {
                $usage = trim(html_entity_decode(strip_tags($pm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
            if (preg_match('/<div[^>]*bg-green[^>]*>(.*?)<\/div>/is', $m[1], $gm)) {
                $guarantee = trim(html_entity_decode(strip_tags($gm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
        }

        if ($story === '') {
            $plain = trim(html_entity_decode(strip_tags($rawHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $story = $plain !== '' ? $plain : trim(html_entity_decode(strip_tags((string) $product->short_description), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        if (empty($specs)) {
            if (! empty($attributes['brand'])) {
                $specs[] = ['label' => trans('shop::maison.pdp.spec-brand'), 'value' => $attributes['brand']];
            }
            if (! empty($attributes['concentration'])) {
                $specs[] = ['label' => trans('shop::maison.pdp.spec-concentration'), 'value' => $attributes['concentration']];
            }
            if (! empty($attributes['capacity'])) {
                $specs[] = ['label' => trans('shop::maison.pdp.spec-volume'), 'value' => $attributes['capacity']];
            }
            if (! empty($attributes['fragranceFamily'])) {
                $specs[] = ['label' => trans('shop::maison.pdp.spec-family'), 'value' => $attributes['fragranceFamily']];
            }
        }

        if ($usage === '') {
            $usage = trans('shop::maison.pdp.default-usage');
        }

        if ($guarantee === '') {
            $guarantee = trans('shop::maison.pdp.default-guarantee');
        }

        $notes = $this->resolveProductNotes(
            (string) $product->name,
            $rawHtml,
            (string) ($attributes['fragranceFamily'] ?? '')
        );

        return [
            'story' => $story,
            'notes' => $notes,
            'specs' => $specs,
            'usage' => $usage,
            'guarantee' => $guarantee,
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
     * Preload all EAV attribute option labels indexed by option ID to avoid N+1 queries.
     */
    protected function loadOptionLabelMap(): array
    {
        $map = [];

        foreach ($this->attributeOptionRepository->all() as $option) {
            $map[(int) $option->id] = trim((string) ($option->label ?: $option->admin_name));
        }

        return $map;
    }

    /**
     * Extract 3-tier fragrance notes from structured product HTML descriptions.
     */
    protected function extractNotesFromHtml(string $rawHtml): array
    {
        $notes = ['top' => '', 'heart' => '', 'base' => ''];

        if (preg_match('/<div[^>]*notes-section[^>]*>(.*?)<\/div>/is', $rawHtml, $m)) {
            if (preg_match_all('/<li[^>]*>(.*?)<\/li>/is', $m[1], $items)) {
                foreach ($items[1] as $li) {
                    $line = trim(html_entity_decode(strip_tags($li), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                    if (preg_match('/Hương đầu[^:]*:\s*(.+)$/iu', $line, $nm)) {
                        $notes['top'] = trim($nm[1]);
                    } elseif (preg_match('/Hương giữa[^:]*:\s*(.+)$/iu', $line, $nm)) {
                        $notes['heart'] = trim($nm[1]);
                    } elseif (preg_match('/Hương cuối[^:]*:\s*(.+)$/iu', $line, $nm)) {
                        $notes['base'] = trim($nm[1]);
                    }
                }
            }
        }

        return $notes;
    }

    /**
     * Resolve localized 3-tier fragrance notes from HTML or curated olfactory profiles.
     */
    protected function resolveProductNotes(string $name, string $rawHtml, string $fragranceFamily): array
    {
        $locale = app()->getLocale() === 'vi' ? 'vi' : 'en';
        $htmlNotes = $this->extractNotesFromHtml($rawHtml);
        $hasHtmlNotes = $htmlNotes['top'] !== '' || $htmlNotes['heart'] !== '' || $htmlNotes['base'] !== '';

        if ($locale === 'vi' && $hasHtmlNotes) {
            return $htmlNotes;
        }

        $lowerName = mb_strtolower($name, 'UTF-8');

        foreach ($this->fragranceNoteProfiles() as $needle => $profile) {
            if (str_contains($lowerName, $needle)) {
                return $profile[$locale];
            }
        }

        if ($hasHtmlNotes) {
            return $htmlNotes;
        }

        $familyLower = mb_strtolower($fragranceFamily, 'UTF-8');

        if (str_contains($familyLower, 'cam chanh') || str_contains($familyLower, 'citrus') || str_contains($familyLower, 'tươi mát')) {
            return $locale === 'vi'
                ? [
                    'top' => 'Cam Bergamot · Chanh vàng · Bưởi tươi',
                    'heart' => 'Hoa cam Neroli · Hương biển · Thảo mộc',
                    'base' => 'Gỗ tuyết tùng · Cỏ hương bài · Xạ hương trắng',
                ]
                : [
                    'top' => 'Bergamot · Lemon · Fresh Grapefruit',
                    'heart' => 'Neroli · Marine Accord · Aromatic Herbs',
                    'base' => 'Cedarwood · Vetiver · White Musk',
                ];
        }

        if (str_contains($familyLower, 'hoa') || str_contains($familyLower, 'trái cây') || str_contains($familyLower, 'floral')) {
            return $locale === 'vi'
                ? [
                    'top' => 'Lê chín · Cam Bergamot · Lý chua đen',
                    'heart' => 'Hoa hồng · Hoa nhài Sambac · Hoa mẫu đơn',
                    'base' => 'Xạ hương trắng · Gỗ đàn hương · Vani dịu',
                ]
                : [
                    'top' => 'Ripe Pear · Bergamot · Blackcurrant',
                    'heart' => 'Rose · Sambac Jasmine · Peony',
                    'base' => 'White Musk · Sandalwood · Soft Vanilla',
                ];
        }

        if (str_contains($familyLower, 'gỗ') || str_contains($familyLower, 'tiêu') || str_contains($familyLower, 'wood')) {
            return $locale === 'vi'
                ? [
                    'top' => 'Tiêu đen · Cam Bergamot · Bạch đậu khấu',
                    'heart' => 'Gỗ tuyết tùng · Hoa diên vĩ · Hương trầm',
                    'base' => 'Gỗ đàn hương · Cỏ hương bài · Hổ phách khô',
                ]
                : [
                    'top' => 'Black Pepper · Bergamot · Cardamom',
                    'heart' => 'Cedarwood · Iris · Incense',
                    'base' => 'Sandalwood · Vetiver · Dry Amber',
                ];
        }

        return $locale === 'vi'
            ? [
                'top' => 'Cam Bergamot · Nghệ tây · Tiêu hồng',
                'heart' => 'Hổ phách · Hoa hồng · Quế ấm',
                'base' => 'Vani Madagascar · Đậu Tonka · Gỗ đàn hương',
            ]
            : [
                'top' => 'Bergamot · Saffron · Pink Pepper',
                'heart' => 'Amber · Rose · Warm Cinnamon',
                'base' => 'Madagascar Vanilla · Tonka Bean · Sandalwood',
            ];
    }

    /**
     * Return curated bilingual 3-tier fragrance note profiles keyed by lowercase perfume name token.
     */
    protected function fragranceNoteProfiles(): array
    {
        return [
            'profondo' => [
                'vi' => ['top' => 'Hương biển · Quýt xanh · Cam Bergamot', 'heart' => 'Hương thảo · Hoa oải hương · Cây bách', 'base' => 'Hổ phách khoáng · Hoắc hương · Xạ hương'],
                'en' => ['top' => 'Marine Notes · Green Mandarin · Bergamot', 'heart' => 'Rosemary · Lavender · Cypress', 'base' => 'Mineral Amber · Patchouli · Musk'],
            ],
            'bleu de chanel' => [
                'vi' => ['top' => 'Vỏ chanh vàng · Cam Bergamot · Lá bạc hà', 'heart' => 'Hoa oải hương · Hoa phong lữ · Dứa xanh', 'base' => 'Gỗ đàn hương New Caledonia · Tuyết tùng · Đậu Tonka'],
                'en' => ['top' => 'Lemon Zest · Bergamot · Mint', 'heart' => 'Lavender · Geranium · Green Pineapple', 'base' => 'New Caledonian Sandalwood · Cedar · Tonka Bean'],
            ],
            'santal 33' => [
                'vi' => ['top' => 'Bạch đậu khấu · Hoa diên vĩ · Lá violet', 'heart' => 'Gỗ đàn hương Úc · Giấy cói · Gỗ tuyết tùng', 'base' => 'Da thuộc · Hổ phách · Xạ hương'],
                'en' => ['top' => 'Cardamom · Iris · Violet', 'heart' => 'Australian Sandalwood · Papyrus · Cedarwood', 'base' => 'Leather · Amber · Musk'],
            ],
            'aventus' => [
                'vi' => ['top' => 'Dứa chín · Cam Bergamot · Lý chua đen · Táo', 'heart' => 'Gỗ bạch dương · Hoắc hương · Hoa nhài Maroc', 'base' => 'Xạ hương · Rêu sồi · Long diên hương · Vani'],
                'en' => ['top' => 'Pineapple · Bergamot · Blackcurrant · Apple', 'heart' => 'Birch · Patchouli · Moroccan Jasmine', 'base' => 'Musk · Oakmoss · Ambergris · Vanilla'],
            ],
            'ombre leather' => [
                'vi' => ['top' => 'Bạch đậu khấu', 'heart' => 'Da thuộc đen · Hoa nhài Sambac', 'base' => 'Hổ phách · Rêu sồi · Hoắc hương'],
                'en' => ['top' => 'Cardamom', 'heart' => 'Black Leather · Jasmine Sambac', 'base' => 'Amber · Moss · Patchouli'],
            ],
            'ysl y' => [
                'vi' => ['top' => 'Táo xanh · Gừng · Cam Bergamot', 'heart' => 'Xô thơm · Quả bách xù · Hoa phong lữ', 'base' => 'Gỗ hổ phách · Đậu Tonka · Tuyết tùng · Cỏ hương bài'],
                'en' => ['top' => 'Green Apple · Ginger · Bergamot', 'heart' => 'Sage · Juniper Berries · Geranium', 'base' => 'Amberwood · Tonka Bean · Cedar · Vetiver'],
            ],
            'coco mademoiselle' => [
                'vi' => ['top' => 'Cam Sicily · Cam Bergamot · Bưởi hồng', 'heart' => 'Hoa hồng Thổ Nhĩ Kỳ · Hoa nhài · Quả vải', 'base' => 'Hoắc hương Indonesia · Vani · Xạ hương trắng · Cỏ hương bài'],
                'en' => ['top' => 'Sicilian Orange · Bergamot · Grapefruit', 'heart' => 'Turkish Rose · Jasmine · Lychee', 'base' => 'Indonesian Patchouli · Vanilla · White Musk · Vetiver'],
            ],
            'miss dior' => [
                'vi' => ['top' => 'Hoa diên vĩ · Hoa mẫu đơn · Hoa linh lan', 'heart' => 'Hoa hồng Centifolia · Quả mơ · Quả đào', 'base' => 'Vani · Xạ hương · Đậu Tonka · Gỗ đàn hương'],
                'en' => ['top' => 'Iris · Peony · Lily-of-the-Valley', 'heart' => 'Centifolia Rose · Apricot · Peach', 'base' => 'Vanilla · Musk · Tonka Bean · Sandalwood'],
            ],
            'libre' => [
                'vi' => ['top' => 'Hoa oải hương Pháp · Quýt hồng · Lý chua đen', 'heart' => 'Hoa cam Maroc · Hoa nhài Sambac', 'base' => 'Vani Madagascar · Gỗ tuyết tùng · Long diên hương · Xạ hương'],
                'en' => ['top' => 'French Lavender · Mandarin · Blackcurrant', 'heart' => 'Moroccan Orange Blossom · Jasmine Sambac', 'base' => 'Madagascar Vanilla · Cedar · Ambergris · Musk'],
            ],
            'la vie est belle' => [
                'vi' => ['top' => 'Lý chua đen · Quả lê', 'heart' => 'Hoa diên vĩ · Hoa nhài · Hoa cam', 'base' => 'Kẹo nhân hạt Praline · Vani · Hoắc hương · Đậu Tonka'],
                'en' => ['top' => 'Blackcurrant · Pear', 'heart' => 'Iris · Jasmine · Orange Blossom', 'base' => 'Praline · Vanilla · Patchouli · Tonka Bean'],
            ],
            'musc noir rose' => [
                'vi' => ['top' => 'Quả mận · Tiêu hồng · Cam Bergamot', 'heart' => 'Xạ hương · Hoa hồng · Hoa huệ trắng', 'base' => 'Vani ngọt ấm · Da lộn · Hoắc hương'],
                'en' => ['top' => 'Plum · Pink Pepper · Bergamot', 'heart' => 'Musk · Rose · Tuberose', 'base' => 'Warm Vanilla · Suede · Patchouli'],
            ],
            'good girl gone bad' => [
                'vi' => ['top' => 'Hoa mộc tê · Hoa nhài · Hoa hồng tháng Năm', 'heart' => 'Hoa huệ Ấn Độ · Hoa thủy tiên', 'base' => 'Hổ phách · Gỗ tuyết tùng'],
                'en' => ['top' => 'Osmanthus · Jasmine · May Rose', 'heart' => 'Indian Tuberose · Narcissus', 'base' => 'Amber · Cedarwood'],
            ],
            'another 13' => [
                'vi' => ['top' => 'Quả lê · Táo xanh · Hương cam chanh', 'heart' => 'Hạt vông vang · Amyl Salicylate · Rêu · Hoa nhài', 'base' => 'Iso E Super · Ambroxan · Xạ hương trắng'],
                'en' => ['top' => 'Pear · Green Apple · Citrus', 'heart' => 'Ambrette · Amyl Salicylate · Moss · Jasmine', 'base' => 'Iso E Super · Ambroxan · White Musk'],
            ],
            'tobacco vanille' => [
                'vi' => ['top' => 'Lá thuốc lá · Gia vị cay ấm', 'heart' => 'Vani · Cacao · Đậu Tonka · Hoa thuốc lá', 'base' => 'Trái cây khô · Hương gỗ ấm'],
                'en' => ['top' => 'Tobacco Leaf · Spicy Notes', 'heart' => 'Vanilla · Cacao · Tonka Bean · Tobacco Blossom', 'base' => 'Dried Fruits · Woody Notes'],
            ],
            'by the fireplace' => [
                'vi' => ['top' => 'Đinh hương · Tiêu hồng · Hoa cam', 'heart' => 'Hạt dẻ nướng · Gỗ Guaiac · Cây bách xù', 'base' => 'Vani · Nhựa thơm Peru · Gỗ Cashmeran'],
                'en' => ['top' => 'Cloves · Pink Pepper · Orange Blossom', 'heart' => 'Roasted Chestnut · Guaiac Wood · Juniper', 'base' => 'Vanilla · Peru Balsam · Cashmeran'],
            ],
            'mojave ghost' => [
                'vi' => ['top' => 'Hồng xiêm · Hạt vông vang', 'heart' => 'Hoa mộc lan · Hoa violet · Gỗ đàn hương', 'base' => 'Long diên hương · Gỗ tuyết tùng · Xạ hương'],
                'en' => ['top' => 'Sapodilla · Ambrette', 'heart' => 'Magnolia · Violet · Sandalwood', 'base' => 'Ambergris · Cedarwood · Musk'],
            ],
            'lost cherry' => [
                'vi' => ['top' => 'Anh đào đen · Hạnh nhân đắng · Rượu mùi Cherry', 'heart' => 'Anh đào chua · Mận · Hoa hồng Thổ Nhĩ Kỳ · Hoa nhài', 'base' => 'Đậu Tonka · Vani · Nhựa Peru · Quế · Gỗ đàn hương'],
                'en' => ['top' => 'Black Cherry · Bitter Almond · Cherry Liqueur', 'heart' => 'Sour Cherry · Plum · Turkish Rose · Jasmine', 'base' => 'Tonka Bean · Vanilla · Peru Balsam · Cinnamon · Sandalwood'],
            ],
            'sauvage' => [
                'vi' => ['top' => 'Cam Bergamot Calabria · Tiêu Tứ Xuyên', 'heart' => 'Hoa oải hương · Hoa hồi · Nhục đậu khấu', 'base' => 'Ambroxan · Vani Papua · Gỗ tuyết tùng'],
                'en' => ['top' => 'Calabrian Bergamot · Sichuan Pepper', 'heart' => 'Lavender · Star Anise · Nutmeg', 'base' => 'Ambroxan · Papua Vanilla · Cedarwood'],
            ],
            'eros flame' => [
                'vi' => ['top' => 'Quýt Ý · Tiêu đen Madagascar · Hương thảo · Chanh vàng', 'heart' => 'Hoa phong lữ · Hoa hồng · Gỗ tiêu', 'base' => 'Vani · Đậu Tonka · Gỗ đàn hương · Tuyết tùng Texas · Hoắc hương'],
                'en' => ['top' => 'Italian Mandarin · Black Pepper · Rosemary · Lemon', 'heart' => 'Geranium · Rose · Pepperwood', 'base' => 'Vanilla · Tonka Bean · Sandalwood · Texas Cedar · Patchouli'],
            ],
            'le male le parfum' => [
                'vi' => ['top' => 'Bạch đậu khấu', 'heart' => 'Hoa oải hương · Hoa diên vĩ', 'base' => 'Vani phương Đông · Hương gỗ ấm · Hổ phách'],
                'en' => ['top' => 'Cardamom', 'heart' => 'Lavender · Iris', 'base' => 'Oriental Vanilla · Warm Woods · Amber'],
            ],
            'club de nuit' => [
                'vi' => ['top' => 'Chanh vàng · Dứa · Cam Bergamot · Lý chua đen · Táo', 'heart' => 'Gỗ bạch dương · Hoa nhài · Hoa hồng', 'base' => 'Xạ hương · Long diên hương · Hoắc hương · Vani'],
                'en' => ['top' => 'Lemon · Pineapple · Bergamot · Blackcurrant · Apple', 'heart' => 'Birch · Jasmine · Rose', 'base' => 'Musk · Ambergris · Patchouli · Vanilla'],
            ],
            'man in black' => [
                'vi' => ['top' => 'Rượu Rum · Gia vị cay ấm · Lá thuốc lá', 'heart' => 'Da thuộc · Hoa diên vĩ · Hoa huệ trắng', 'base' => 'Đậu Tonka · Gỗ Guaiac · Nhựa Benzoin'],
                'en' => ['top' => 'Spiced Rum · Warm Spices · Tobacco', 'heart' => 'Leather · Iris · Tuberose', 'base' => 'Tonka Bean · Guaiac Wood · Benzoin'],
            ],
            'explorer' => [
                'vi' => ['top' => 'Cam Bergamot · Tiêu hồng · Xô thơm', 'heart' => 'Cỏ hương bài Haiti · Da thuộc', 'base' => 'Ambroxan · Gỗ Akigala · Lá hoắc hương · Quả cacao'],
                'en' => ['top' => 'Bergamot · Pink Pepper · Clary Sage', 'heart' => 'Haitian Vetiver · Leather', 'base' => 'Ambroxan · Akigalawood · Patchouli · Cacao Pod'],
            ],
            'the one' => [
                'vi' => ['top' => 'Bưởi · Rau mùi · Húng quế', 'heart' => 'Gừng · Bạch đậu khấu · Hoa cam', 'base' => 'Hổ phách · Lá thuốc lá · Gỗ tuyết tùng'],
                'en' => ['top' => 'Grapefruit · Coriander · Basil', 'heart' => 'Ginger · Cardamom · Orange Blossom', 'base' => 'Amber · Tobacco · Cedarwood'],
            ],
            'jazz club' => [
                'vi' => ['top' => 'Tiêu hồng · Tinh dầu hoa cam Neroli · Chanh vàng', 'heart' => 'Rượu Rum · Dầu cỏ hương bài Java · Xô thơm', 'base' => 'Lá thuốc lá · Vani · Nhựa Bồ đề'],
                'en' => ['top' => 'Pink Pepper · Neroli · Lemon', 'heart' => 'Rum · Java Vetiver Oil · Clary Sage', 'base' => 'Tobacco Leaf · Vanilla Bean · Styrax'],
            ],
            "prada l'homme" => [
                'vi' => ['top' => 'Hoa cam Neroli · Tiêu đen · Bạch đậu khấu · Hạt cà rốt', 'heart' => 'Hoa diên vĩ · Hoa violet · Hoa phong lữ · Trà Mate', 'base' => 'Hổ phách · Gỗ tuyết tùng · Gỗ đàn hương · Hoắc hương'],
                'en' => ['top' => 'Neroli · Black Pepper · Cardamom · Carrot Seeds', 'heart' => 'Iris · Violet · Geranium · Mate', 'base' => 'Amber · Cedar · Sandalwood · Patchouli'],
            ],
            "terre d'hermes" => [
                'vi' => ['top' => 'Cam vàng · Bưởi tươi', 'heart' => 'Đá lửa · Tiêu đen', 'base' => 'Hương gỗ ấm · Rêu sồi · Nhựa Benzoin'],
                'en' => ['top' => 'Orange · Grapefruit', 'heart' => 'Flint · Black Pepper', 'base' => 'Woody Notes · Oakmoss · Benzoin'],
            ],
            'allure homme sport' => [
                'vi' => ['top' => 'Quýt hồng · Bạc hà · Cây bách · Xô thơm', 'heart' => 'Tiêu đen Madagascar', 'base' => 'Đậu Tonka · Xạ hương · Gỗ đàn hương · Gỗ tuyết tùng'],
                'en' => ['top' => 'Mandarin · Mint · Cypress · Sage', 'heart' => 'Madagascar Black Pepper', 'base' => 'Tonka Bean · Musk · Sandalwood · Cedar'],
            ],
            "angels' share" => [
                'vi' => ['top' => 'Rượu Cognac', 'heart' => 'Quế · Đậu Tonka · Gỗ sồi', 'base' => 'Kẹo Praline · Vani · Gỗ đàn hương'],
                'en' => ['top' => 'Cognac', 'heart' => 'Cinnamon · Tonka Bean · Oak', 'base' => 'Praline · Vanilla · Sandalwood'],
            ],
            'layton' => [
                'vi' => ['top' => 'Táo xanh · Hoa oải hương · Cam Bergamot · Quýt hồng', 'heart' => 'Hoa phong lữ · Hoa violet · Hoa nhài', 'base' => 'Vani · Bạch đậu khấu · Gỗ đàn hương · Tiêu · Hoắc hương'],
                'en' => ['top' => 'Apple · Lavender · Bergamot · Mandarin', 'heart' => 'Geranium · Violet · Jasmine', 'base' => 'Vanilla · Cardamom · Sandalwood · Pepper · Patchouli'],
            ],
            'elysium' => [
                'vi' => ['top' => 'Bưởi · Chanh vàng · Cam Bergamot · Chanh xanh · Cỏ xạ hương', 'heart' => 'Cỏ hương bài · Quả bách xù · Lý chua đen · Táo · Tiêu hồng', 'base' => 'Long diên hương · Da thuộc · Vani · Nhựa Benzoin · Labdanum'],
                'en' => ['top' => 'Grapefruit · Lemon · Bergamot · Lime · Thyme', 'heart' => 'Vetiver · Juniper Berries · Blackcurrant · Apple · Pink Pepper', 'base' => 'Ambergris · Leather · Vanilla · Benzoin · Labdanum'],
            ],
            'bleu noir' => [
                'vi' => ['top' => 'Bạch đậu khấu · Nhục đậu khấu', 'heart' => 'Xạ hương đặc trưng', 'base' => 'Gỗ mun đen · Gỗ tuyết tùng · Cỏ hương bài · Hổ phách'],
                'en' => ['top' => 'Cardamom · Nutmeg', 'heart' => 'Signature Musk', 'base' => 'Ebony Wood · Blue Cedar · Vetiver · Amber'],
            ],
            '1 million' => [
                'vi' => ['top' => 'Hoa huệ mặn · Dầu Monoi · Muối biển', 'heart' => 'Nhựa Labdanum · Hổ phách mặt trời', 'base' => 'Da thuộc · Gỗ Cashmeran · Gỗ thông'],
                'en' => ['top' => 'Salted Tuberose · Monoi Oil · Sea Salt', 'heart' => 'Labdanum · Solar Amber', 'base' => 'Leather · Cashmeran · Pine'],
            ],
            'gentleman reserve' => [
                'vi' => ['top' => 'Cam Bergamot Ý', 'heart' => 'Hoa diên vĩ · Hạt dẻ nướng', 'base' => 'Rượu Whiskey · Hương gỗ ấm · Hổ phách'],
                'en' => ['top' => 'Italian Bergamot', 'heart' => 'Iris · Chestnut', 'base' => 'Whiskey · Woody Notes · Amber'],
            ],
            'cedrat boise' => [
                'vi' => ['top' => 'Chanh Sicily · Lý chua đen · Cam Bergamot · Gia vị cay', 'heart' => 'Hương trái cây · Lá hoắc hương · Hoa nhài nước', 'base' => 'Gỗ tuyết tùng · Da thuộc · Gỗ đàn hương · Vani · Rêu sồi'],
                'en' => ['top' => 'Sicilian Lemon · Blackcurrant · Bergamot · Spices', 'heart' => 'Fruity Notes · Patchouli Leaf · Water Jasmine', 'base' => 'Cedar · Leather · Sandalwood · Vanilla · Oakmoss'],
            ],
            'hacivat' => [
                'vi' => ['top' => 'Dứa chín · Bưởi · Cam Bergamot', 'heart' => 'Gỗ tuyết tùng · Hoắc hương · Hoa nhài', 'base' => 'Rêu sồi · Hương gỗ khô'],
                'en' => ['top' => 'Pineapple · Grapefruit · Bergamot', 'heart' => 'Cedarwood · Patchouli · Jasmine', 'base' => 'Oakmoss · Dry Woody Notes'],
            ],
            'naxos' => [
                'vi' => ['top' => 'Hoa oải hương · Cam Bergamot · Chanh vàng', 'heart' => 'Mật ong · Quế · Gỗ Cashmeran · Hoa nhài Sambac', 'base' => 'Lá thuốc lá · Vani · Đậu Tonka'],
                'en' => ['top' => 'Lavender · Bergamot · Lemon', 'heart' => 'Honey · Cinnamon · Cashmeran · Jasmine Sambac', 'base' => 'Tobacco Leaf · Vanilla · Tonka Bean'],
            ],
            'interlude' => [
                'vi' => ['top' => 'Lá Oregano · Tiêu Pimento · Cam Bergamot', 'heart' => 'Hương trầm · Nhựa Opoponax · Hổ phách · Labdanum', 'base' => 'Trầm hương Oud · Khói · Da thuộc · Gỗ đàn hương · Hoắc hương'],
                'en' => ['top' => 'Oregano · Pimento · Bergamot', 'heart' => 'Incense · Opoponax · Amber · Labdanum', 'base' => 'Agarwood (Oud) · Smoke · Leather · Sandalwood · Patchouli'],
            ],
            'gucci bloom' => [
                'vi' => ['top' => 'Nụ hoa nhài · Hương xanh tự nhiên', 'heart' => 'Hoa huệ trắng · Hoa sử quân tử Rangoon', 'base' => 'Rễ diên vĩ · Gỗ đàn hương · Xạ hương dịu'],
                'en' => ['top' => 'Jasmine Bud · Natural Green Notes', 'heart' => 'Tuberose · Rangoon Creeper', 'base' => 'Orris Root · Sandalwood · Soft Musk'],
            ],
            'black orchid' => [
                'vi' => ['top' => 'Nấm cục Truffle · Hoa sơn chi · Lý chua đen · Ngọc lan tây · Cam Bergamot', 'heart' => 'Hoa phong lan đen · Gia vị · Hoa sen · Trái cây chín', 'base' => 'Sô-cô-la Mexico · Hoắc hương · Vani · Hương trầm · Hổ phách'],
                'en' => ['top' => 'Black Truffle · Gardenia · Blackcurrant · Ylang-Ylang · Bergamot', 'heart' => 'Black Orchid · Spices · Lotus · Fruity Notes', 'base' => 'Mexican Chocolate · Patchouli · Vanilla · Incense · Amber'],
            ],
            'english pear' => [
                'vi' => ['top' => 'Quả lê chín King William · Dưa lưới', 'heart' => 'Hoa lan Nam Phi trắng · Hoa hồng', 'base' => 'Xạ hương · Hoắc hương · Đại hoàng · Hổ phách'],
                'en' => ['top' => 'King William Pear · Melon', 'heart' => 'White Freesia · Rose', 'base' => 'Musk · Patchouli · Rhubarb · Amber'],
            ],
            'baccarat rouge' => [
                'vi' => ['top' => 'Nghệ tây Saffron · Hoa nhài Ai Cập', 'heart' => 'Gỗ hổ phách · Long diên hương', 'base' => 'Nhựa cây linh sam · Gỗ tuyết tùng'],
                'en' => ['top' => 'Saffron · Jasmine', 'heart' => 'Amberwood · Ambergris', 'base' => 'Fir Resin · Cedarwood'],
            ],
            'good girl' => [
                'vi' => ['top' => 'Hạnh nhân · Cà phê · Cam Bergamot · Chanh vàng', 'heart' => 'Hoa huệ trắng · Hoa nhài Sambac · Hoa cam · Hoa hồng Bulgari', 'base' => 'Đậu Tonka · Cacao · Vani · Kẹo Praline · Gỗ đàn hương'],
                'en' => ['top' => 'Almond · Coffee · Bergamot · Lemon', 'heart' => 'Tuberose · Jasmine Sambac · Orange Blossom · Bulgarian Rose', 'base' => 'Tonka Bean · Cacao · Vanilla · Praline · Sandalwood'],
            ],
            'bright crystal' => [
                'vi' => ['top' => 'Quả lựu · Cam Yuzu · Hương băng tươi', 'heart' => 'Quả mâm xôi · Hoa mẫu đơn · Hoa sen · Hoa mộc lan', 'base' => 'Gỗ gụ · Hổ phách thực vật · Xạ hương'],
                'en' => ['top' => 'Pomegranate · Yuzu · Iced Accord', 'heart' => 'Raspberry · Peony · Lotus · Magnolia', 'base' => 'Mahogany · Vegetal Amber · Musk'],
            ],
            'goddess' => [
                'vi' => ['top' => 'Vani truyền thống · Hoa oải hương · Cacao · Gừng', 'heart' => 'Trứng cá Vani (Vanilla Caviar)', 'base' => 'Tinh chất Vani nguyên bản'],
                'en' => ['top' => 'Vanilla Infusion · Lavender · Cacao · Ginger', 'heart' => 'Vanilla Caviar', 'base' => 'Vanilla Absolute'],
            ],
            'daisy' => [
                'vi' => ['top' => 'Lá violet · Bưởi đỏ · Dâu tây rừng', 'heart' => 'Hoa violet · Hoa sơn chi · Hoa nhài', 'base' => 'Xạ hương · Gỗ trắng · Vani dịu'],
                'en' => ['top' => 'Violet Leaf · Blood Grapefruit · Wild Strawberry', 'heart' => 'Violet · Gardenia · Jasmine', 'base' => 'Musk · White Woods · Soft Vanilla'],
            ],
            'nomade' => [
                'vi' => ['top' => 'Mận Mirabelle · Cam Bergamot · Chanh vàng · Cam', 'heart' => 'Hoa lan Nam Phi · Đào · Hoa nhài · Hoa hồng', 'base' => 'Rêu sồi · Gỗ hổ phách · Hoắc hương · Gỗ đàn hương · Xạ hương trắng'],
                'en' => ['top' => 'Mirabelle Plum · Bergamot · Lemon · Orange', 'heart' => 'Freesia · Peach · Jasmine · Rose', 'base' => 'Oakmoss · Amberwood · Patchouli · Sandalwood · White Musk'],
            ],
            'fleur de peau' => [
                'vi' => ['top' => 'Aldehydes · Tiêu hồng · Rễ bạch chỉ · Cam Bergamot', 'heart' => 'Hoa diên vĩ · Hoa hồng Thổ Nhĩ Kỳ', 'base' => 'Xạ hương trắng · Hạt vông vang · Hạt cà rốt · Long diên hương · Gỗ đàn hương'],
                'en' => ['top' => 'Aldehydes · Pink Pepper · Angelica · Bergamot', 'heart' => 'Iris · Turkish Rose', 'base' => 'White Musk · Ambrette · Carrot · Ambergris · Sandalwood'],
            ],
            'delina' => [
                'vi' => ['top' => 'Quả vải · Đại hoàng · Cam Bergamot · Nhục đậu khấu', 'heart' => 'Hoa hồng Thổ Nhĩ Kỳ · Hoa mẫu đơn · Xạ hương · Vani', 'base' => 'Gỗ Cashmeran · Tuyết tùng · Cỏ hương bài Haiti · Hương trầm'],
                'en' => ['top' => 'Lychee · Rhubarb · Bergamot · Nutmeg', 'heart' => 'Turkish Rose · Peony · Musk · Vanilla', 'base' => 'Cashmeran · Cedar · Haitian Vetiver · Incense'],
            ],
            'gypsy water' => [
                'vi' => ['top' => 'Quả bách xù · Chanh vàng · Cam Bergamot · Tiêu', 'heart' => 'Lá thông · Hương trầm · Rễ diên vĩ', 'base' => 'Vani · Gỗ đàn hương · Hổ phách'],
                'en' => ['top' => 'Juniper Berries · Lemon · Bergamot · Pepper', 'heart' => 'Pine Needles · Incense · Orris Root', 'base' => 'Vanilla · Sandalwood · Amber'],
            ],
            'chance eau tendre' => [
                'vi' => ['top' => 'Quả mộc qua · Bưởi hồng', 'heart' => 'Hoa hồng · Hoa nhài', 'base' => 'Xạ hương trắng · Gỗ tuyết tùng · Hoa diên vĩ'],
                'en' => ['top' => 'Quince · Grapefruit', 'heart' => 'Rose · Jasmine', 'base' => 'White Musk · Cedar · Iris'],
            ],
            'si passione' => [
                'vi' => ['top' => 'Quả lê · Lý chua đen · Tiêu hồng · Bưởi', 'heart' => 'Dứa · Hoa hồng · Hoa nhài · Hoa vòi voi', 'base' => 'Vani · Gỗ tuyết tùng · Gỗ hổ phách · Hoắc hương'],
                'en' => ['top' => 'Pear · Blackcurrant · Pink Pepper · Grapefruit', 'heart' => 'Pineapple · Rose · Jasmine · Heliotrope', 'base' => 'Vanilla · Cedar · Amberwood · Patchouli'],
            ],
            'mon guerlain' => [
                'vi' => ['top' => 'Hoa oải hương Carla · Cam Bergamot', 'heart' => 'Hoa nhài Sambac · Hoa diên vĩ · Hoa hồng', 'base' => 'Vani Tahiti · Gỗ đàn hương Úc · Coumarin · Nhựa Benzoin'],
                'en' => ['top' => 'Carla Lavender · Bergamot', 'heart' => 'Jasmine Sambac · Iris · Rose', 'base' => 'Tahitian Vanilla · Australian Sandalwood · Coumarin · Benzoin'],
            ],
            'rose 31' => [
                'vi' => ['top' => 'Hoa hồng Centifolia · Thì là Ai Cập', 'heart' => 'Hoa hồng · Cỏ hương bài · Gỗ tuyết tùng', 'base' => 'Xạ hương · Gỗ Guaiac · Nhũ hương · Labdanum · Trầm hương'],
                'en' => ['top' => 'Centifolia Rose · Cumin', 'heart' => 'Rose · Vetiver · Cedarwood', 'base' => 'Musk · Guaiac Wood · Olibanum · Labdanum · Oud'],
            ],
            'twilly' => [
                'vi' => ['top' => 'Gừng tươi · Cam đắng · Cam Bergamot', 'heart' => 'Hoa huệ trắng · Hoa cam · Hoa nhài', 'base' => 'Gỗ đàn hương · Vani'],
                'en' => ['top' => 'Fresh Ginger · Bitter Orange · Bergamot', 'heart' => 'Tuberose · Orange Blossom · Jasmine', 'base' => 'Sandalwood · Vanilla'],
            ],
            'mon paris' => [
                'vi' => ['top' => 'Dâu tây · Mâm xôi · Quả lê · Cam Bergamot', 'heart' => 'Hoa cà độc dược · Hoa mẫu đơn · Hoa cam · Hoa nhài', 'base' => 'Hoắc hương · Xạ hương trắng · Ambroxan · Gỗ tuyết tùng · Vani'],
                'en' => ['top' => 'Strawberry · Raspberry · Pear · Bergamot', 'heart' => 'Datura · Peony · Orange Blossom · Jasmine', 'base' => 'Patchouli · White Musk · Ambroxan · Cedar · Vanilla'],
            ],
            'flowerbomb' => [
                'vi' => ['top' => 'Trà xanh · Cam Bergamot · Hoa mộc tê', 'heart' => 'Hoa phong lan · Hoa nhài · Hoa hồng · Hoa lan Nam Phi · Hoa cam', 'base' => 'Hoắc hương · Xạ hương · Vani'],
                'en' => ['top' => 'Tea · Bergamot · Osmanthus', 'heart' => 'Orchid · Jasmine · Rose · Freesia · Orange Blossom', 'base' => 'Patchouli · Musk · Vanilla'],
            ],
            'scandal' => [
                'vi' => ['top' => 'Cam đỏ · Quýt hồng', 'heart' => 'Mật ong · Hoa sơn chi · Hoa cam · Hoa nhài · Quả đào', 'base' => 'Sáp ong · Caramel · Hoắc hương · Cam thảo'],
                'en' => ['top' => 'Blood Orange · Mandarin', 'heart' => 'Honey · Gardenia · Orange Blossom · Jasmine · Peach', 'base' => 'Beeswax · Caramel · Patchouli · Licorice'],
            ],
            'tam dao' => [
                'vi' => ['top' => 'Cây bách Ý · Hoa hồng · Hoa sim', 'heart' => 'Gỗ đàn hương Goa · Gỗ tuyết tùng', 'base' => 'Hổ phách · Gia vị cay · Xạ hương trắng · Gỗ hồng Brazil'],
                'en' => ['top' => 'Italian Cypress · Rose · Myrtle', 'heart' => 'Goa Sandalwood · Cedarwood', 'base' => 'Amber · Spices · White Musk · Brazilian Rosewood'],
            ],
            'grand soir' => [
                'vi' => ['top' => 'Nhựa Labdanum Tây Ban Nha · Cam đắng', 'heart' => 'Hoa oải hương · Nhựa Benzoin Xiêm', 'base' => 'Hổ phách · Vani · Đậu Tonka'],
                'en' => ['top' => 'Spanish Labdanum · Bitter Orange', 'heart' => 'Lavender · Siam Benzoin', 'base' => 'Amber · Vanilla · Tonka Bean'],
            ],
            'silver mountain' => [
                'vi' => ['top' => 'Cam Bergamot · Quýt hồng', 'heart' => 'Trà xanh · Lý chua đen', 'base' => 'Xạ hương · Tinh dầu lá cam · Gỗ đàn hương · Nhựa Galbanum'],
                'en' => ['top' => 'Bergamot · Mandarin', 'heart' => 'Green Tea · Blackcurrant', 'base' => 'Musk · Petitgrain · Sandalwood · Galbanum'],
            ],
            "bal d'afrique" => [
                'vi' => ['top' => 'Chanh Amalfi · Cúc vạn thọ · Lý chua đen · Cam Bergamot · Hoa cam châu Phi', 'heart' => 'Hoa violet · Hoa anh thảo · Hoa nhài', 'base' => 'Cỏ hương bài · Xạ hương · Hổ phách · Gỗ tuyết tùng Virginia'],
                'en' => ['top' => 'Amalfi Lemon · African Marigold · Blackcurrant · Bergamot', 'heart' => 'Violet · Cyclamen · Jasmine', 'base' => 'Vetiver · Musk · Amber · Virginia Cedar'],
            ],
            'vodka on the rocks' => [
                'vi' => ['top' => 'Rau mùi · Bạch đậu khấu · Aldehydes lạnh', 'heart' => 'Đại hoàng · Hoa linh lan · Hoa hồng hồng', 'base' => 'Ambroxan · Rêu sồi · Gỗ đàn hương'],
                'en' => ['top' => 'Coriander · Cardamom · Cool Aldehydes', 'heart' => 'Rhubarb · Lily-of-the-Valley · Pink Rose', 'base' => 'Ambroxan · Oakmoss · Sandalwood'],
            ],
            'musc ravageur' => [
                'vi' => ['top' => 'Hoa oải hương · Cam Bergamot · Quýt hồng', 'heart' => 'Quế · Đinh hương', 'base' => 'Xạ hương · Vani · Đậu Tonka · Hổ phách · Gỗ đàn hương · Gỗ Guaiac'],
                'en' => ['top' => 'Lavender · Bergamot · Tangerine', 'heart' => 'Cinnamon · Cloves', 'base' => 'Musk · Vanilla · Tonka Bean · Amber · Sandalwood · Guaiac Wood'],
            ],
            'colonia' => [
                'vi' => ['top' => 'Chanh vàng Sicily · Cam ngọt · Cam Bergamot Calabria', 'heart' => 'Hoa oải hương · Hương thảo · Cỏ roi ngựa · Hoa hồng Bulgaria', 'base' => 'Cỏ hương bài · Gỗ đàn hương · Hoắc hương'],
                'en' => ['top' => 'Sicilian Citrus · Sweet Orange · Calabrian Bergamot', 'heart' => 'Lavender · Rosemary · Verbena · Bulgarian Rose', 'base' => 'Vetiver · Sandalwood · Patchouli'],
            ],
            'coffee break' => [
                'vi' => ['top' => 'Tiêu hồng · Hoa cam · Hoắc hương', 'heart' => 'Hoa oải hương · Cà phê rang · Sữa ấm · Đậu Tonka · Nhựa Benzoin', 'base' => 'Vani · Gỗ tuyết tùng · Cỏ hương bài'],
                'en' => ['top' => 'Pepper · Orange Blossom · Patchouli', 'heart' => 'Lavender · Roasted Coffee · Milk · Tonka Bean · Benzoin', 'base' => 'Vanilla · Cedar · Vetiver'],
            ],
            'chergui' => [
                'vi' => ['top' => 'Lá thuốc lá · Mật ong · Hoa diên vĩ', 'heart' => 'Cỏ khô · Hương trầm · Hoa hồng', 'base' => 'Hổ phách · Gỗ đàn hương · Xạ hương'],
                'en' => ['top' => 'Tobacco Leaf · Honey · Iris', 'heart' => 'Hay · Incense · Rose', 'base' => 'Amber · Sandalwood · Musk'],
            ],
            'philosykos' => [
                'vi' => ['top' => 'Lá sung xanh · Quả sung', 'heart' => 'Hương xanh tươi · Dừa thanh nhẹ', 'base' => 'Gỗ cây sung · Gỗ tuyết tùng trắng'],
                'en' => ['top' => 'Fig Leaf · Fig', 'heart' => 'Green Notes · Soft Coconut', 'base' => 'Fig Tree · White Cedar'],
            ],
            'nishane ani' => [
                'vi' => ['top' => 'Gừng · Cam Bergamot · Tiêu hồng · Hương xanh', 'heart' => 'Bạch đậu khấu · Lý chua đen · Hoa hồng Thổ Nhĩ Kỳ', 'base' => 'Vani · Nhựa Benzoin · Gỗ đàn hương · Tuyết tùng · Long diên hương'],
                'en' => ['top' => 'Ginger · Bergamot · Pink Pepper · Green Notes', 'heart' => 'Cardamom · Blackcurrant · Turkish Rose', 'base' => 'Vanilla · Benzoin · Sandalwood · Cedar · Ambergris'],
            ],
            'erba pura' => [
                'vi' => ['top' => 'Cam Sicily · Cam Bergamot Calabria · Chanh Sicily', 'heart' => 'Trái cây Địa Trung Hải chín mọng', 'base' => 'Xạ hương trắng · Vani Madagascar · Hổ phách'],
                'en' => ['top' => 'Sicilian Orange · Calabrian Bergamot · Sicilian Lemon', 'heart' => 'Mediterranean Fruity Basket', 'base' => 'White Musk · Madagascar Vanilla · Amber'],
            ],
            'dear polly' => [
                'vi' => ['top' => 'Cam Bergamot · Táo xanh', 'heart' => 'Trà đen Ceylon', 'base' => 'Rêu sồi · Xạ hương · Hổ phách đen'],
                'en' => ['top' => 'Bergamot · Green Apple', 'heart' => 'Ceylon Black Tea', 'base' => 'Oakmoss · Musk · Black Amber'],
            ],
            'montabaco' => [
                'vi' => ['top' => 'Hương không khí núi · Cam · Cam Bergamot · Bách xù · Xô thơm · Bạch đậu khấu', 'heart' => 'Trà · Hoa tím · Hoa hồng · Hoa mộc lan · Hedione', 'base' => 'Lá thuốc lá · Da lộn · Iso E Super · Gỗ đàn hương · Đậu Tonka · Long diên hương'],
                'en' => ['top' => 'Mountain Air · Orange · Bergamot · Juniper · Clary Sage · Cardamom', 'heart' => 'Tea · Violet · Rose · Magnolia · Hedione', 'base' => 'Tobacco Leaf · Suede · Iso E Super · Sandalwood · Tonka · Ambergris'],
            ],
            'lord george' => [
                'vi' => ['top' => 'Rượu Brandy cổ điển', 'heart' => 'Xà phòng cạo râu quý tộc · Hương gỗ', 'base' => 'Đậu Tonka · Hổ phách ấm'],
                'en' => ['top' => 'Vintage Brandy', 'heart' => 'Shaving Soap · Woody Notes', 'base' => 'Tonka Bean · Warm Amber'],
            ],
            'hibiscus mahajad' => [
                'vi' => ['top' => 'Hoa dâm bụt đỏ · Bạc hà · Lý chua đen', 'heart' => 'Hoa hồng Damask · Quế ấm', 'base' => 'Da thuộc · Vani · Hạt vông vang'],
                'en' => ['top' => 'Red Hibiscus · Spearmint · Blackcurrant', 'heart' => 'Damask Rose · Warm Cinnamon', 'base' => 'Leather · Vanilla · Ambrette'],
            ],
            'reflection man' => [
                'vi' => ['top' => 'Hương thảo · Tiêu hồng · Lá cam đắng', 'heart' => 'Hoa nhài · Hoa cam Neroli · Rễ diên vĩ · Ngọc lan tây', 'base' => 'Gỗ đàn hương · Cỏ hương bài · Gỗ tuyết tùng · Hoắc hương'],
                'en' => ['top' => 'Rosemary · Pink Pepper · Bitter Orange Leaf', 'heart' => 'Jasmine · Neroli · Orris Root · Ylang-Ylang', 'base' => 'Sandalwood · Vetiver · Cedar · Patchouli'],
            ],
            'parisian musc' => [
                'vi' => ['top' => 'Hạt vông vang Peru · Lá sung', 'heart' => 'Gỗ tuyết tùng Virginia · Xạ hương thực vật', 'base' => 'Ambroxan · Ambrettolide · Xạ hương trắng'],
                'en' => ['top' => 'Peruvian Ambrette · Fig Leaf', 'heart' => 'Virginia Cedar · Botanical Musk', 'base' => 'Ambroxan · Ambrettolide · White Musk'],
            ],
            'gris charnel' => [
                'vi' => ['top' => 'Quả sung · Trà đen · Bạch đậu khấu', 'heart' => 'Hoa diên vĩ · Cỏ hương bài Bourbon', 'base' => 'Gỗ đàn hương · Đậu Tonka'],
                'en' => ['top' => 'Fig · Black Tea · Cardamom', 'heart' => 'Iris · Bourbon Vetiver', 'base' => 'Sandalwood · Tonka Bean'],
            ],
            'oud for greatness' => [
                'vi' => ['top' => 'Nghệ tây Saffron · Nhục đậu khấu · Hoa oải hương', 'heart' => 'Trầm hương tự nhiên Oud', 'base' => 'Hoắc hương · Xạ hương'],
                'en' => ['top' => 'Saffron · Nutmeg · Lavender', 'heart' => 'Natural Agarwood (Oud)', 'base' => 'Patchouli · Musk'],
            ],
            'wood sage' => [
                'vi' => ['top' => 'Hạt vông vang · Muối biển', 'heart' => 'Xô thơm · Tảo biển khoáng', 'base' => 'Gỗ lũa · Bưởi thanh · Xạ hương biển'],
                'en' => ['top' => 'Ambrette Seeds · Sea Salt', 'heart' => 'Sage · Mineral Seaweed', 'base' => 'Driftwood · Grapefruit · Marine Musk'],
            ],
        ];
    }

    /**
     * Build the localized frontend dictionary shared by shop-shell, cabinet, and product detail scripts.
     */
    public function getFrontendI18n(): array
    {
        return [
            'categories' => [
                'curated' => trans('shop::maison.categories.curated'),
            ],
            'catalog' => [
                'resultAll' => trans('shop::maison.cabinet.catalog.result-all'),
                'resultFiltered' => trans('shop::maison.cabinet.catalog.result-filtered'),
            ],
            'spotlight' => [
                'authentic' => trans('shop::maison.cabinet.spotlight.authentic'),
                'topNotes' => trans('shop::maison.cabinet.spotlight.top-notes'),
                'heartNotes' => trans('shop::maison.cabinet.spotlight.heart-notes'),
                'baseNotes' => trans('shop::maison.cabinet.spotlight.base-notes'),
                'fragranceFamily' => trans('shop::maison.cabinet.spotlight.fragrance-family'),
                'concentration' => trans('shop::maison.cabinet.spotlight.concentration'),
                'volume' => trans('shop::maison.cabinet.spotlight.volume'),
                'standard' => trans('shop::maison.cabinet.spotlight.standard'),
                'addToBag' => trans('shop::maison.cabinet.spotlight.add-to-bag'),
                'unavailable' => trans('shop::maison.cabinet.spotlight.unavailable'),
                'viewDetails' => trans('shop::maison.cabinet.spotlight.view-details'),
            ],
            'pdp' => [
                'noteTopShort' => trans('shop::maison.pdp.note-top-short'),
                'noteHeartShort' => trans('shop::maison.pdp.note-heart-short'),
                'noteBaseShort' => trans('shop::maison.pdp.note-base-short'),
                'specFamily' => trans('shop::maison.pdp.spec-family'),
                'specConcentration' => trans('shop::maison.pdp.spec-concentration'),
                'specVolume' => trans('shop::maison.pdp.spec-volume'),
                'decantTitle' => trans('shop::maison.pdp.decant-title'),
                'decantSub' => trans('shop::maison.pdp.decant-sub'),
                'chapter1Moment' => trans('shop::maison.pdp.chapter-1-moment'),
                'chapter1Title' => trans('shop::maison.pdp.chapter-1-title'),
                'chapter1Text' => trans('shop::maison.pdp.chapter-1-text'),
                'chapter2Moment' => trans('shop::maison.pdp.chapter-2-moment'),
                'chapter2Title' => trans('shop::maison.pdp.chapter-2-title'),
                'chapter2Text' => trans('shop::maison.pdp.chapter-2-text'),
                'chapter3Moment' => trans('shop::maison.pdp.chapter-3-moment'),
                'chapter3Title' => trans('shop::maison.pdp.chapter-3-title'),
                'chapter3Text' => trans('shop::maison.pdp.chapter-3-text'),
                'dossierEyebrow' => trans('shop::maison.pdp.dossier-eyebrow'),
                'dossierTitlePrefix' => trans('shop::maison.pdp.dossier-title-prefix'),
                'dossierStoryLabel' => trans('shop::maison.pdp.dossier-story-label'),
                'dossierRitualLabel' => trans('shop::maison.pdp.dossier-ritual-label'),
                'dossierPyramidLabel' => trans('shop::maison.pdp.dossier-pyramid-label'),
                'dossierSpecsLabel' => trans('shop::maison.pdp.dossier-specs-label'),
            ],
            'search' => [
                'empty' => trans('shop::maison.cabinet.search.empty'),
            ],
            'cart' => [
                'emptyTitle' => trans('shop::maison.cabinet.cart.empty-title'),
                'emptySubtitle' => trans('shop::maison.cabinet.cart.empty-subtitle'),
                'decreaseAria' => trans('shop::maison.cabinet.cart.decrease-aria'),
                'increaseAria' => trans('shop::maison.cabinet.cart.increase-aria'),
                'remove' => trans('shop::maison.cabinet.cart.remove'),
            ],
            'shipping' => [
                'standardTitle' => trans('shop::maison.shipping.standard-title'),
                'perUnit' => trans('shop::maison.shipping.per-unit'),
                'perOrder' => trans('shop::maison.shipping.per-order'),
                'calculatedAtCheckout' => trans('shop::maison.shipping.calculated-at-checkout'),
                'unlockedPrefix' => trans('shop::maison.shipping.unlocked-prefix'),
                'unlockedStrong' => trans('shop::maison.shipping.unlocked-strong'),
                'freeThreshold' => trans('shop::maison.shipping.free-threshold'),
                'remainPrefix' => trans('shop::maison.shipping.remain-prefix'),
                'remainSuffix' => trans('shop::maison.shipping.remain-suffix'),
            ],
            'gifts' => [
                'unlocked' => trans('shop::maison.gifts.unlocked'),
                'defaultHeading' => trans('shop::maison.gifts.default-heading'),
                'upgradeHint' => trans('shop::maison.gifts.upgrade-hint'),
            ],
            'shell' => [
                'defaultHoverNote' => trans('shop::maison.shell.default-hover-note'),
                'toastUnavailable' => trans('shop::maison.shell.toast-unavailable'),
                'toastAddedCart' => trans('shop::maison.shell.toast-added-cart'),
                'toastAddFailed' => trans('shop::maison.shell.toast-add-failed'),
                'toastCartNetworkError' => trans('shop::maison.shell.toast-cart-network-error'),
                'toastAddedBagVariant' => trans('shop::maison.shell.toast-added-bag-variant'),
                'toastRemoveFailed' => trans('shop::maison.shell.toast-remove-failed'),
                'toastQtyExceeded' => trans('shop::maison.shell.toast-qty-exceeded'),
                'toastCheckoutEmpty' => trans('shop::maison.shell.toast-checkout-empty'),
                'toastCheckoutDemo' => trans('shop::maison.shell.toast-checkout-demo'),
                'toastNewsletterSubscribed' => trans('shop::maison.shell.toast-newsletter-subscribed'),
                'toastNewsletterInvalid' => trans('shop::maison.shell.toast-newsletter-invalid'),
                'toastConnectionError' => trans('shop::maison.shell.toast-connection-error'),
                'toastNewsletterDemo' => trans('shop::maison.shell.toast-newsletter-demo'),
            ],
        ];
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
