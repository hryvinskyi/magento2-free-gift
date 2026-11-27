<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Unit\Model;

use Hryvinskyi\FreeGift\Model\QuoteGiftState;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\TestCase;

/**
 * The gift state a cart carries in its own column: the spent amount per gift rule and the declined gift rules read back
 * as written, a column that cannot be read is an empty state, an empty state leaves the column empty, and a gift rule
 * declined twice is declined once
 */
class QuoteGiftStateTest extends TestCase
{
    private const COLUMN = 'free_gift_state';

    /**
     * @return void
     */
    public function testTheStateWrittenOnACartIsTheStateReadFromIt(): void
    {
        $quote = $this->quote();
        $state = $this->state();

        $state->write($quote, [189 => 7000, 190 => 0], [191]);

        self::assertSame([189 => 7000, 190 => 0], $state->spentOf($quote));
        self::assertSame([191], $state->declinedRuleIds($quote));
    }

    /**
     * @return void
     */
    public function testAColumnThatIsNotValidJsonReadsAsAnEmptyState(): void
    {
        $quote = $this->quote();
        $quote->setData(self::COLUMN, '{"spent": {"189": 7000}, "declined": [191');
        $state = $this->state();

        self::assertSame([], $state->spentOf($quote));
        self::assertSame([], $state->declinedRuleIds($quote));
    }

    /**
     * @return void
     */
    public function testAnEmptyStateLeavesTheColumnEmpty(): void
    {
        $quote = $this->quote();
        $state = $this->state();
        $state->write($quote, [189 => 7000], [191]);

        $state->write($quote, [], []);

        self::assertNull($quote->getData(self::COLUMN));
    }

    /**
     * @return void
     */
    public function testAGiftRuleDeclinedTwiceIsDeclinedOnceAndTheSpentAmountsStay(): void
    {
        $quote = $this->quote();
        $state = $this->state();
        $state->write($quote, [189 => 7000], []);

        $state->decline($quote, 190);
        $state->decline($quote, 190);

        self::assertSame([190], $state->declinedRuleIds($quote));
        self::assertSame([189 => 7000], $state->spentOf($quote));
    }

    /**
     * Build the gift state over the platform's JSON serializer
     *
     * @return QuoteGiftState
     */
    private function state(): QuoteGiftState
    {
        return new QuoteGiftState(new Json());
    }

    /**
     * Build a cart with no stored data, whose data methods are the real ones
     *
     * @return Quote
     */
    private function quote(): Quote
    {
        return $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
    }
}
