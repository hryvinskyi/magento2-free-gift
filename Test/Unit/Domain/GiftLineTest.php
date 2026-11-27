<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Unit\Domain;

use Hryvinskyi\FreeGift\Domain\GiftLine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A gift line in the cart belongs to a gift rule, names a product and holds no negative quantity; an unsaved line has
 * a negative line id
 */
class GiftLineTest extends TestCase
{
    /**
     * Rows of values a gift line refuses
     *
     * @return array<string, array{0: int, 1: string, 2: int}>
     */
    public static function refusedValues(): array
    {
        return [
            'a line of no gift rule' => [0, 'G', 1],
            'a line without a SKU' => [7, '', 1],
            'a negative quantity' => [7, 'G', -1],
        ];
    }

    /**
     * @param int $ruleId Gift rule id
     * @param string $sku Gift SKU
     * @param int $qty Line quantity
     * @return void
     */
    #[DataProvider('refusedValues')]
    public function testALineThatBreaksItsRulesIsRefused(int $ruleId, string $sku, int $qty): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new GiftLine(5, $ruleId, $sku, $qty);
    }

    /**
     * @return void
     */
    public function testAnUnsavedLineWithZeroQuantityIsAccepted(): void
    {
        $line = new GiftLine(-1, 7, 'G', 0);

        self::assertSame([-1, 7, 'G', 0], [$line->lineId(), $line->ruleId(), $line->sku(), $line->qty()]);
    }
}
