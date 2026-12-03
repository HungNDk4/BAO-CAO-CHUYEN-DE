<?php

namespace Webkul\Shop\Tests;

use Tests\TestCase;
use Webkul\Core\Tests\Concerns\CoreAssertions;
use Webkul\Shop\Tests\Concerns\ShopTestBench;

class ShopTestCase extends TestCase
{
    use CoreAssertions, ShopTestBench;

    /**
     * Align the test session locale with the configured application locale.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withSession(['locale' => app()->getLocale()]);
    }
}
