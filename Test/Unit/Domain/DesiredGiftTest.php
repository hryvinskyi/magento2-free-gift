<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Unit\Domain;

use Hryvinskyi\FreeGift\Domain\DesiredGift;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A gift the cart earns comes from a gift rule, names a product and is at least one piece
 */
class DesiredGiftTest extends TestCase
{
    /**
     * Rows of values an earned gift refuses
     *
     * @return array<string, array{0: int, 1: string, 2: int}>
     */
    public static function refusedValues(): array
    {
        return [
            'a gift of no gift rule' => [0, 'G', 1],
            'a gift without a SKU' => [7, '', 1],
            'a gift of no piece' => [7, 'G', 0],
        ];
    }

    /**
     * @param int $ruleId Gift rule id
     * @param string $sku Gift SKU
     * @param int $qty Quantity earned
     * @return void
     */
    #[DataProvider('refusedValues')]
    public function testAGiftThatBreaksItsRulesIsRefused(int $ruleId, string $sku, int $qty): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new DesiredGift($ruleId, $sku, $qty);
    }
}
