<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Unit\Model;

use Hryvinskyi\FreeGift\Model\GiftSkuList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The gift SKUs an admin enters for a rule are read from a text with one SKU per comma or per line, or from a list,
 * in the order they were entered; an empty text, or a value that is neither text nor a list, holds no SKU
 */
class GiftSkuListTest extends TestCase
{
    /**
     * Rows of an entered value and the SKUs read from it
     *
     * @return array<string, array{0: mixed, 1: list<string>}>
     */
    public static function enteredValues(): array
    {
        return [
            'SKUs separated by commas, with spaces around them' => ['9830, ABC', ['9830', 'ABC']],
            'one SKU per line, with a line break after the last' => ["9830\nABC\n", ['9830', 'ABC']],
            'an empty text holds no SKU' => ['', []],
            'a list keeps its SKUs in their order' => [['9830', 'ABC'], ['9830', 'ABC']],
            'a value that is neither text nor a list holds no SKU' => [null, []],
        ];
    }

    /**
     * @param mixed $entered Value entered for the rule's gift SKUs
     * @param list<string> $expectedSkus SKUs read from it, in their order
     * @return void
     */
    #[DataProvider('enteredValues')]
    public function testTheEnteredGiftSkusAreReadInTheirOrder(mixed $entered, array $expectedSkus): void
    {
        self::assertSame($expectedSkus, (new GiftSkuList())->parse($entered));
    }
}
