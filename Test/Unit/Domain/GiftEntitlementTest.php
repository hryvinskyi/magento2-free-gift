<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGift\Test\Unit\Domain;

use Hryvinskyi\FreeGift\Domain\GiftEntitlement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A cart earns the rule's gifts for every whole step of spending, never more than the rule's maximum, and money is
 * compared in whole minor units so a sum of floats never misses a step
 */
class GiftEntitlementTest extends TestCase
{
    /**
     * Rows of spent amount, step, gifts per step and maximum, with the gifts earned
     *
     * @return array<string, array{0: int, 1: int, 2: float, 3: float|null, 4: int}>
     */
    public static function entitlements(): array
    {
        return [
            'one penny below the step earns nothing' => [6999, 7000, 1.0, null, 0],
            'exactly the step earns one step of gifts' => [7000, 7000, 1.0, null, 1],
            'two whole steps earn two steps of gifts' => [14000, 7000, 1.0, null, 2],
            'the maximum caps the gifts earned' => [14000, 7000, 1.0, 1.0, 1],
            'every step earns the rule\'s gifts per step' => [14000, 7000, 2.0, null, 4],
            'a rule without a step gives nothing' => [7000, 0, 1.0, null, 0],
            'a negative spent amount earns nothing' => [-7000, 7000, 1.0, null, 0],
            'less than one gift per step gives nothing' => [7000, 7000, 0.5, null, 0],
            'a maximum of zero is no cap' => [14000, 7000, 1.0, 0.0, 2],
        ];
    }

    /**
     * @param int $spentMinor Spent amount in minor units
     * @param int $stepMinor Spend per step in minor units
     * @param float $giftsPerStep Gifts given for every step
     * @param float|null $maxGifts Most gifts the rule gives, or null for no cap
     * @param int $expected Gifts earned
     * @return void
     */
    #[DataProvider('entitlements')]
    public function testGiftsAreEarnedForEveryWholeStepUpToTheMaximum(
        int $spentMinor,
        int $stepMinor,
        float $giftsPerStep,
        ?float $maxGifts,
        int $expected
    ): void {
        self::assertSame(
            $expected,
            (new GiftEntitlement())->giftsEarned($spentMinor, $stepMinor, $giftsPerStep, $maxGifts)
        );
    }

    /**
     * Rows of an amount and its value in minor units
     *
     * @return array<string, array{0: float, 1: int}>
     */
    public static function amounts(): array
    {
        return [
            'an amount whose float lies just below its pennies is rounded up to them' => [69.99, 6999],
            'a float sum that lies just above its pennies is rounded down to them' => [0.1 + 0.2, 30],
        ];
    }

    /**
     * @param float $amount Amount in major units
     * @param int $expected Amount in minor units
     * @return void
     */
    #[DataProvider('amounts')]
    public function testAmountsBecomeTheNearestWholeMinorUnit(float $amount, int $expected): void
    {
        self::assertSame($expected, (new GiftEntitlement())->toMinor($amount));
    }

    /**
     * Rows of a spend per step and whether a gift rule may carry it
     *
     * @return array<string, array{0: float, 1: bool}>
     */
    public static function steps(): array
    {
        return [
            'a whole amount is accepted' => [50.0, true],
            'an amount with pence is refused' => [49.99, false],
            'a step of zero or less gives nothing and is left alone, pence or not' => [-0.5, true],
        ];
    }

    /**
     * @param float $step Spend per step in major units
     * @param bool $expected Whether a gift rule may carry it
     * @return void
     */
    #[DataProvider('steps')]
    public function testAGiftRuleSpendsAWholeAmountPerStep(float $step, bool $expected): void
    {
        self::assertSame($expected, (new GiftEntitlement())->isWholeStep($step));
    }
}
