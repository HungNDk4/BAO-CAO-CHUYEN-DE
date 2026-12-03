<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Webkul\Attribute\Repositories\AttributeFamilyRepository;
use Webkul\Attribute\Repositories\AttributeOptionRepository;
use Webkul\Attribute\Repositories\AttributeRepository;

abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions;

    /**
     * Set up the test environment and ensure default configurable product fixture attributes exist.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureConfigurableFixtureAttributes();
    }

    /**
     * Ensure color and size select attributes with options exist in the isolated test database for ProductFaker.
     */
    protected function ensureConfigurableFixtureAttributes(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        $attributeRepository = app(AttributeRepository::class);
        $optionRepository = app(AttributeOptionRepository::class);
        $familyRepository = app(AttributeFamilyRepository::class);

        $existing = $attributeRepository->with('options')->findWhereIn('code', ['color', 'size'])->keyBy('code');

        if (
            $existing->has('color')
            && $existing->has('size')
            && $existing->get('color')->options->count() >= 2
            && $existing->get('size')->options->count() >= 2
        ) {
            return;
        }

        $defaultFamily = $familyRepository->findOneByField('code', 'default');
        $generalGroup = $defaultFamily?->attribute_groups()->where('code', 'general')->first();

        $fixtures = [
            'color' => [
                'admin_name' => 'Color',
                'position' => 26,
                'options' => ['Red', 'Green', 'Yellow', 'Black', 'White'],
            ],
            'size' => [
                'admin_name' => 'Size',
                'position' => 27,
                'options' => ['S', 'M', 'L', 'XL'],
            ],
        ];

        foreach ($fixtures as $code => $fixture) {
            $attribute = $existing->get($code);

            if (! $attribute) {
                $attribute = $attributeRepository->create([
                    'code' => $code,
                    'admin_name' => $fixture['admin_name'],
                    'type' => 'select',
                    'position' => $fixture['position'],
                    'is_required' => 0,
                    'is_unique' => 0,
                    'value_per_locale' => 0,
                    'value_per_channel' => 0,
                    'is_filterable' => 1,
                    'is_configurable' => 1,
                    'is_user_defined' => 1,
                    'is_visible_on_front' => 0,
                    'is_comparable' => 0,
                    'enable_wysiwyg' => 0,
                    'en' => ['name' => $fixture['admin_name']],
                    'vi' => ['name' => $fixture['admin_name']],
                ]);
            }

            if ($attribute->options()->count() < 2) {
                foreach ($fixture['options'] as $index => $label) {
                    $optionRepository->create([
                        'attribute_id' => $attribute->id,
                        'admin_name' => $label,
                        'sort_order' => $index + 1,
                        'en' => ['label' => $label],
                        'vi' => ['label' => $label],
                    ]);
                }
            }

            if ($generalGroup) {
                $generalGroup->custom_attributes()->syncWithoutDetaching([
                    $attribute->id => ['position' => $fixture['position']],
                ]);
            }
        }
    }
}
