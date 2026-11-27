<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Unit\Model;

use Hryvinskyi\FreeGift\Model\GiftItemIdentifier;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\Option;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A cart line is a gift of the rule its gift option names, and only when that option holds a positive whole number;
 * a line without the option, or with any other value in it, is a line the shopper bought
 */
class GiftItemIdentifierTest extends TestCase
{
    /**
     * Rows of the gift option's value and the rule id the line is a gift of
     *
     * @return array<string, array{0: string|null, 1: int|null}>
     */
    public static function optionValues(): array
    {
        return [
            'a positive whole number names the rule' => ['189', 189],
            'a line without the option was bought' => [null, null],
            'zero names no rule' => ['0', null],
            'a value that is not a number names no rule' => ['abc', null],
            'a negative number names no rule' => ['-3', null],
        ];
    }

    /**
     * @param string|null $optionValue Value of the gift option, or null for a line without it
     * @param int|null $expectedRuleId Rule id the line is a gift of, or null for a bought line
     * @return void
     */
    #[DataProvider('optionValues')]
    public function testTheGiftOptionNamesTheRuleOnlyWithAPositiveWholeNumber(
        ?string $optionValue,
        ?int $expectedRuleId
    ): void {
        $item = $this->lineWithGiftOption($optionValue);
        $identifier = new GiftItemIdentifier();

        self::assertSame($expectedRuleId, $identifier->ruleIdOf($item));
        self::assertSame($expectedRuleId !== null, $identifier->isGift($item));
    }

    /**
     * Build a cart line that carries the gift option with the given value, or no gift option at all
     *
     * @param string|null $optionValue Value of the gift option, or null for a line without it
     * @return Item
     */
    private function lineWithGiftOption(?string $optionValue): Item
    {
        $option = null;
        if ($optionValue !== null) {
            $option = $this->createMock(Option::class);
            $option->method('getValue')->willReturn($optionValue);
        }

        $item = $this->createMock(Item::class);
        $item->method('getOptionByCode')->willReturnCallback(
            static fn (string $code): ?Option => $code === 'free_gift_rule_id' ? $option : null
        );

        return $item;
    }
}
